<?php

namespace App\Services;

use App\Models\FcmDeviceToken;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Kreait\Firebase\Exception\MessagingException;
use Kreait\Firebase\Factory;
use Kreait\Firebase\Messaging\CloudMessage;
use Kreait\Firebase\Messaging\Notification;

class FcmService
{
    private $messaging;

    public function __construct()
    {
        try {
            // Validate required Firebase configuration
            $requiredConfig = [
                'project_id' => config('firebase.project_id'),
                'private_key' => config('firebase.private_key'),
                'client_email' => config('firebase.client_email'),
            ];

            foreach ($requiredConfig as $key => $value) {
                if (empty($value)) {
                    Log::error("FCM: Missing required configuration: {$key}");
                }
            }

            $this->messaging = (new Factory())
                ->withServiceAccount([
                    'type' => 'service_account',
                    'project_id' => config('firebase.project_id'),
                    'private_key_id' => config('firebase.private_key_id'),
                    'private_key' => config('firebase.private_key'),
                    'client_email' => config('firebase.client_email'),
                    'client_id' => config('firebase.client_id'),
                    'auth_uri' => config('firebase.auth_uri'),
                    'token_uri' => config('firebase.token_uri'),
                    'auth_provider_x509_cert_url' => config('firebase.auth_provider_x509_cert_url'),
                    'client_x509_cert_url' => config('firebase.client_x509_cert_url'),
                ])
                ->createMessaging();
        } catch (\Exception $e) {
            Log::error('FCM: Failed to initialize Firebase messaging', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
        }
    }

    /**
     * Register a new device token for a registered user.
     */
    public function registerTokenForRegisteredUser(User $user, string $deviceToken, string $deviceType = 'web', string $deviceId = null, string $appVersion = null, string $phone = null): FcmDeviceToken
    {
        // Use provided phone or fall back to user's phone
        // If still null, use empty string (database requires a value)
        $phone = $phone ?? $user->phone ?? '';
        
        $token = FcmDeviceToken::updateOrCreate(
            [
                'user_id' => $user->id,
                'device_token' => $deviceToken,
            ],
            [
                'device_type' => $deviceType,
                'device_id' => $deviceId,
                'app_version' => $appVersion,
                'phone' => $phone,
                'is_active' => true,
                'last_used_at' => now(),
            ]
        );
        
        // Update as used
        $token->updateAsUsed();
        
        return $token;
    }

    /**
     * Register a device token for anonymous users.
     */
    public function registerTokenForAnonymousUser(string $deviceToken, int $locationId, string $deviceType = 'web', string $deviceId = null, string $appVersion = null, string $phone = null): FcmDeviceToken
    {
        $token = FcmDeviceToken::updateOrCreate(
            [
                'user_id' => null,
                'device_token' => $deviceToken,
                'device_id' => $deviceId,
            ],
            [
                'device_type' => $deviceType,
                'app_version' => $appVersion,
                'phone' => $phone,
                'is_active' => true,
                'last_used_at' => now(),
                'location_id' => $locationId,
            ]
        );
        
        // Update as used
        $token->updateAsUsed();
        
        return $token;
    }

    /**
     * Unregister a device token.
     */
    public function unregisterToken(string $deviceToken): bool
    {
        $token = FcmDeviceToken::where('device_token', $deviceToken)->first();
        
        if ($token) {
            $token->updateAsDeactivated();

            return true;
        }
        
        return false;
    }

    /**
     * Send notification to specific device tokens (internal method).
     */
    public function sendNotifications(array $tokens, string $title, string $body, array $data = []): bool
    {
        if (empty($tokens)) {
            return false;
        }

        try {
            $message = CloudMessage::new()
                ->withNotification(Notification::create($title, $body))
                ->withData($data);

            // Web-specific configuration only
            $message = $message
                ->withWebPushConfig([
                    'notification' => [
                        'title' => $title,
                        'body' => $body,
                        'click_action' => '/queue/status',
                    ],
                ]);

            $result = $this->messaging->sendMulticast($message, $tokens);

            // Handle failed tokens
            foreach ($result->failures() as $failure) {
                // Deactivate failed tokens
                $failedToken = FcmDeviceToken::where('device_token', $failure->target()->value())->first();
                if ($failedToken) {
                    $failedToken->updateAsDeactivated();
                }
            }

            return $result->successes()->count() > 0;

        } catch (MessagingException $e) {
            Log::error('FCM: Failed to send notification', [
                'error' => $e->getMessage(),
                'tokens_count' => count($tokens),
                'title' => $title,
            ]);

            return false;
        } catch (\Exception $e) {
            Log::error('FCM: Unexpected error sending notification', [
                'error' => $e->getMessage(),
                'tokens_count' => count($tokens),
                'title' => $title,
            ]);

            return false;
        }
    }

    /**
     * Send notification to next customer in queue with action buttons
     */
    public function sendQueueNotification(int $queueEntryId, string $customerName, string $serviceName): bool
    {
        $queueEntry = \App\Models\QueueEntry::find($queueEntryId);
        
        if (! $queueEntry) {
            Log::warning('Cannot send FCM notification: missing queue entry', [
                'queue_entry_id' => $queueEntryId,
            ]);

            return false;
        }

        // Get active FCM tokens for this queue entry (handles both registered and anonymous users)
        $activeFcmTokens = $queueEntry->getActiveFcmTokens();
        $fcmTokens = $activeFcmTokens->pluck('device_token')->toArray();

        if (empty($fcmTokens)) {
            Log::warning('Cannot send FCM notification: no active FCM tokens found for queue entry', [
                'queue_entry_id' => $queueEntryId,
                'customer_id' => $queueEntry->customer_id,
                'customer_phone' => $queueEntry->customer_phone,
            ]);

            return false;
        }

        $title = "You're Next! ";
        $body = "Hi {$customerName}, you're next for {$serviceName}! Please confirm you're coming.";
        
        $data = [
            'queue_entry_id' => (string) $queueEntryId,
            'queueId' => (string) $queueEntryId,//matching Flutter app expectation
            'customer_name' => $customerName,
            'customerName' => $customerName,
            'service_name' => $serviceName,
            'action' => 'queue_notification',
            'actions' => json_encode([
                [
                    'action' => 'confirm',
                    'title' => 'Confirm Coming',
                ],
                [
                    'action' => 'cancel',
                    'title' => 'Cancel',
                ],
            ]),
        ];
        //Add FCM token to data if available (for validation)
        $firstToken = $fcmToken[0] ?? null;
        if ($firstToken) {
            $data['fcm_token'] = $firstToken;
            $data['fcmToken'] = $firstToken;
        }
            
        $success = $this->sendNotifications($fcmTokens, $title, $body, $data);

        if ($success) {
            Log::info('Queue notification sent successfully', [
                'queue_entry_id' => $queueEntryId,
                'customer_name' => $customerName,
                'service_name' => $serviceName,
                'tokens_sent' => count($fcmTokens),
            ]);
        }

        return $success;
    }

    /**
     * Send notification to a single device token
     */
    public function sendToSingleDevice(string $deviceToken, string $title, string $body, array $data = []): bool
    {
        return $this->sendNotifications([$deviceToken], $title, $body, $data);
    }
}
