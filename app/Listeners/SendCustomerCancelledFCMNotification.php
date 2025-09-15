<?php

namespace App\Listeners;

use App\Events\CustomerCancelled;
use App\Models\QueueEntry;
use App\Services\FcmService;
use Illuminate\Support\Facades\Log;

class SendCustomerCancelledFCMNotification
{
    protected $fcmService;

    public function __construct(FcmService $fcmService)
    {
        $this->fcmService = $fcmService;
    }

    /**
     * Handle the event.
     */
    public function handle(CustomerCancelled $event): void
    {
        $queueEntry = $event->queueEntry;

        try {
            // Only send notification to the customer if they didn't cancel themselves
            if ($event->cancelledBy === 'customer') {
                return; // Don't notify if customer cancelled themselves
            }

            $deviceTokens = $queueEntry->getActiveFcmTokens();

            if ($deviceTokens->isEmpty()) {
                return;
            }

            // Prepare notification message for customer
            $title = 'Queue Entry Cancelled';
            $body = $this->buildNotificationBody($queueEntry, $event->cancelledBy, $event->reason);
            $data = $this->buildNotificationData($queueEntry, $event);

            // Send notification using FCM service
            $this->fcmService->sendNotifications(
                $deviceTokens->pluck('device_token')->toArray(),
                $title,
                $body,
                $data
            );
        } catch (\Exception $e) {
            Log::error("Failed to send FCM notification for customer cancelled", [
                'queue_entry_id' => $queueEntry->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
        }
    }

    /**
     * Build notification body based on queue entry data.
     */
    private function buildNotificationBody(QueueEntry $queueEntry, string $cancelledBy, ?string $reason): string
    {
        $customerName = $queueEntry->customer ? $queueEntry->customer->name : $queueEntry->customer_name;
        
        if ($reason) {
            return "Your queue entry has been cancelled by {$cancelledBy}. Reason: {$reason}";
        }
        
        return "Your queue entry has been cancelled by {$cancelledBy}";
    }

    /**
     * Build notification data for customer cancelled.
     */
    private function buildNotificationData(QueueEntry $queueEntry, CustomerCancelled $event): array
    {
        return [
            'queue_entry_id' => $queueEntry->id,
            'customer_name' => $queueEntry->customer ? $queueEntry->customer->name : $queueEntry->customer_name,
            'service_names' => $queueEntry->service_names,
            'cancelled_by' => $event->cancelledBy,
            'reason' => $event->reason,
            'cancelled_at' => $queueEntry->cancelled_at,
            'position' => $queueEntry->position,
            'location_id' => $queueEntry->location_id,
            'type' => 'customer_cancelled'
        ];
    }
}
