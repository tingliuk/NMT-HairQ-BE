<?php

namespace App\Listeners;

use App\Events\PositionChanged;
use App\Models\QueueEntry;
use App\Services\FcmService;
use Illuminate\Support\Facades\Log;

class SendPositionChangedFCMNotification
{
    protected $fcmService;

    public function __construct(FcmService $fcmService)
    {
        $this->fcmService = $fcmService;
    }

    /**
     * Handle the event.
     */
    public function handle(PositionChanged $event): void
    {
        $queueEntry = $event->queueEntry;

        try {
            $deviceTokens = $queueEntry->getActiveFcmTokens();

            if ($deviceTokens->isEmpty()) {
                return;
            }

            // Only send notification when customer is next in queue
            if ($event->newPosition != 1) {
                return;
            }

            // Prepare notification message when customer is next in queue
            $title = 'Queue Position Updated';
            $body = $this->buildNotificationBody($queueEntry);
            $data = $this->buildNotificationData($queueEntry, $event);

            // Send notification using FCM service
            $this->fcmService->sendNotifications(
                $deviceTokens->pluck('device_token')->toArray(),
                $title,
                $body,
                $data
            );
        } catch (\Exception $e) {
            Log::error("Failed to send FCM notification for position change", [
                'queue_entry_id' => $queueEntry->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
        }
    }

    /**
     * Build notification body based on queue entry data.
     */
    private function buildNotificationBody(QueueEntry $queueEntry): string
    {
        $customerName = $queueEntry->customer ? $queueEntry->customer->name : $queueEntry->customer_name;
        
       return "Hello {$customerName}, you are now next in line and will be called soon.";
    }

    /**
     * Build notification data for queue entry position change.
     */
    private function buildNotificationData(QueueEntry $queueEntry, PositionChanged $event): array
    {
        return [
            'queue_entry_id' => $queueEntry->id,
            'customer_name' => $queueEntry->customer ? $queueEntry->customer->name : $queueEntry->customer_name,
            'old_position' => $event->oldPosition,
            'new_position' => $event->newPosition,
            'estimated_wait_time' => $queueEntry->estimated_wait_time,
            'location_id' => $queueEntry->location_id,
            'type' => 'position_changed'
        ];
    }
}
