<?php

namespace App\Listeners;

use App\Events\CustomerNotified;
use App\Models\QueueEntry;
use App\Services\FcmService;
use Illuminate\Support\Facades\Log;

class SendCustomerNotifiedFCMNotification
{
    protected $fcmService;

    public function __construct(FcmService $fcmService)
    {
        $this->fcmService = $fcmService;
    }

    /**
     * Handle the event.
     */
    public function handle(CustomerNotified $event): void
    {
        $queueEntry = $event->queueEntry;

        try {
            $deviceTokens = $queueEntry->getActiveFcmTokens();

            if ($deviceTokens->isEmpty()) {
                return;
            }

            // Prepare notification message
            $title = 'Your turn is ready!';
            $body = $this->buildNotificationBody($queueEntry);
            $data = $this->buildNotificationData($queueEntry);

            // Send notification using FCM service
            $this->fcmService->sendNotifications(
                $deviceTokens->pluck('device_token')->toArray(),
                $title,
                $body,
                $data
            );
        } catch (\Exception $e) {
            Log::error("Failed to send FCM notification", [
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
        $customerName = $queueEntry->customer_name;
        $barberName = $queueEntry->barber ? $queueEntry->barber->user->name : 'Available Barber';
        $services = $queueEntry->service_names_string;

        return "{$customerName}, {$barberName} is ready for you. Services: {$services}";
    }

    /**
     * Build notification data for queue entry.
     */
    private function buildNotificationData(QueueEntry $queueEntry): array
    {
        return [
            'queue_entry_id' => $queueEntry->id,
            'customer_name' => $queueEntry->customer_name,
            'barber_name' => $queueEntry->barber ? $queueEntry->barber->user->name : null,
            'services' => $queueEntry->service_names_string,
            'location_id' => $queueEntry->location_id,
            'position' => $queueEntry->position,
            'type' => 'customer_notified'
        ];
    }
}
