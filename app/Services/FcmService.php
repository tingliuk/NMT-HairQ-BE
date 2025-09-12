<?php

namespace App\Services;

use App\Models\FcmDeviceToken;
use App\Models\User;
use App\Config\NotificationConfig;
use Illuminate\Support\Facades\Log;
use Kreait\Firebase\Factory;
use Kreait\Firebase\Messaging\CloudMessage;
use Kreait\Firebase\Messaging\Notification;
use Kreait\Firebase\Exception\MessagingException;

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
                'trace' => $e->getTraceAsString()
            ]);
        }
    }

    /**
     * Send notification to a specific user.
     */
    public function sendToUser(User $user, string $title, string $body, array $data = []): bool
    {
        $tokens = FcmDeviceToken::getActiveTokensForUser($user->id);
        
        if ($tokens->isEmpty()) {
            return false;
        }

        return $this->sendToTokens($tokens->pluck('device_token')->toArray(), $title, $body, $data);
    }

    /**
     * Send notification to specific device tokens (for anonymous users).
     */
    public function sendToTokens(array $tokens, string $title, string $body, array $data = []): bool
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
                        'icon' => '/favicon.ico',
                        'badge' => '/favicon.ico',
                        'click_action' => '/queue/status',
                    ],
                ]);

            $result = $this->messaging->sendMulticast($message, $tokens);

            // Handle failed tokens
            foreach ($result->failures() as $failure) {
                // Deactivate failed tokens
                FcmDeviceToken::where('device_token', $failure->target()->value())
                    ->update(['is_active' => false]);
            }

            return $result->successes()->count() > 0;

        } catch (MessagingException $e) {
            Log::error('FCM: Failed to send notification', [
                'error' => $e->getMessage(),
                'tokens_count' => count($tokens),
                'title' => $title
            ]);
            return false;
        } catch (\Exception $e) {
            Log::error('FCM: Unexpected error sending notification', [
                'error' => $e->getMessage(),
                'tokens_count' => count($tokens),
                'title' => $title
            ]);
            return false;
        }
    }

    /**
     * Register a new device token for a user.
     */
    public function registerToken(User $user, string $deviceToken, string $deviceType = 'web', string $deviceId = null, string $appVersion = null): FcmDeviceToken
    {
        return FcmDeviceToken::updateOrCreate(
            [
                'user_id' => $user->id,
                'device_token' => $deviceToken,
            ],
            [
                'device_type' => $deviceType,
                'device_id' => $deviceId,
                'app_version' => $appVersion,
                'is_active' => true,
                'last_used_at' => now(),
            ]
        );
    }

    /**
     * Register a device token for anonymous users.
     */
    public function registerAnonymousToken(string $deviceToken, int $locationId, string $deviceType = 'web', string $deviceId = null, string $appVersion = null): FcmDeviceToken
    {
        return FcmDeviceToken::updateOrCreate(
            [
                'user_id' => null,
                'device_token' => $deviceToken,
                'device_id' => $deviceId,
            ],
            [
                'device_type' => $deviceType,
                'app_version' => $appVersion,
                'is_active' => true,
                'last_used_at' => now(),
                'location_id' => $locationId, 
            ]
        );
    }

    /**
     * Unregister a device token.
     */
    public function unregisterToken(string $deviceToken): bool
    {
        return FcmDeviceToken::where('device_token', $deviceToken)
            ->update(['is_active' => false]) > 0;
    }

    /**
     * Send queue-specific notifications.
     */
    public function sendQueueNotification(User $user, string $type, array $data = []): bool
    {
        if (!NotificationConfig::isSupported($type)) {
            return false;
        }

        $title = NotificationConfig::getTitle($type);
        $body = NotificationConfig::getBody($type, $data);
        
        return $this->sendToUser($user, $title, $body, $data);
    }
}
