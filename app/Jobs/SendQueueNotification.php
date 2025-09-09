<?php

namespace App\Jobs;

use App\Models\QueueEntry;
use App\Services\FcmService;
use App\Config\NotificationConfig;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

/**
 * SendQueueNotification Job
 * 
 * Sends FCM push notifications for queue events.
 * - Registered users: Individual notifications
 * - Anonymous users: Individual notifications by location
 * 
 * 3 methods:
 * - getNotificationData(): Custom app data 
 * - getNotificationTitle(): Notification header 
 * - getNotificationBody(): Notification message 
 */
class SendQueueNotification implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected QueueEntry $queueEntry;
    protected string $type;

    /**
     * Create a new job instance.
     */
    public function __construct(QueueEntry $queueEntry, string $type)
    {
        $this->queueEntry = $queueEntry;
        $this->type = $type;
    }

    /**
     * Execute the job.
     */
    public function handle(FcmService $fcmService): void
    {
        
        $notificationData = $this->getNotificationData();
        
        if ($this->queueEntry->customer_id) {
            // Send to registered customer
            $fcmService->sendQueueNotification(
                $this->queueEntry->customer,
                $this->type,
                $notificationData
            );
        } else {
            // Send to anonymous customers in the same location
            $anonymousTokens = \App\Models\FcmDeviceToken::active()
                ->whereNull('user_id')
                ->where('location_id', $this->queueEntry->location_id)
                ->pluck('device_token')
                ->toArray();
            
            if (!empty($anonymousTokens)) {
                if (NotificationConfig::isSupported($this->type)) {
                    $title = NotificationConfig::getTitle($this->type);
                    $body = NotificationConfig::getBody($this->type, $notificationData);
                    
                    $fcmService->sendToTokens(
                        $anonymousTokens,
                        $title,
                        $body,
                        $notificationData
                    );
                }
            } 
        }
    }

    /**
     * Get notification data based on type.
     */
    private function getNotificationData(): array
    {
        $baseData = [
            'queue_entry_id' => $this->queueEntry->id,
            'service_names' => $this->queueEntry->service_names,
            'service_names_string' => $this->queueEntry->service_names_string,
            'location_name' => $this->queueEntry->location->name,
        ];

        return match ($this->type) {
            'customer_called' => array_merge($baseData, [
                'barber_name' => $this->queueEntry->barber ? $this->queueEntry->barber->user->name : 'Available Barber',
                'position' => $this->queueEntry->position,
            ]),
            'position_changed' => array_merge($baseData, [
                'estimated_wait_time' => $this->queueEntry->estimated_wait_time,
            ]),
            'customer_added' => $baseData,
            'customer_cancelled' => $baseData,
            'customer_completed' => $baseData,
            default => $baseData,
        };
    }

    /**
     * Handle a job failure.
     */
    public function failed(\Throwable $exception): void
    {
        Log::error("Queue notification job failed", [
            'queue_entry_id' => $this->queueEntry->id,
            'type' => $this->type,
            'error' => $exception->getMessage(),
            'trace' => $exception->getTraceAsString()
        ]);
    }
}
