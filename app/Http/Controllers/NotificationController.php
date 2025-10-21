<?php

namespace App\Http\Controllers;

use App\Models\QueueEntry;
use App\Services\QueueMqttService;
use App\Services\QueueService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class NotificationController extends Controller
{
    public function __construct(
        private QueueService $queueService,
        private QueueMqttService $queueMqttService
    ) {
    }

    /**
     * Handle push notification response from mobile app
     */
    public function handleNotificationResponse(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'queue_entry_id' => 'required|exists:queue_entries,id',
            'action' => 'required|in:confirm,cancel',
            'fcm_token' => 'required|string',
        ]);

        $queueEntry = QueueEntry::findOrFail($validated['queue_entry_id']);
        
        // Verify the FCM token matches (optional security check)
        if ($queueEntry->customer && $queueEntry->customer->fcm_token !== $validated['fcm_token']) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid FCM token',
            ], 400);
        }

        try {
            switch ($validated['action']) {
                case 'confirm':
                    // Status: notified → confirmed
                    $queueEntry = $this->queueService->markAsConfirmed($queueEntry->id);
                    $message = 'Confirmed successfully!';

                    break;
                    
                case 'cancel':
                    // Status: notified → cancelled
                    $queueEntry = $this->queueService->markAsCancelled(
                        $queueEntry->id,
                        'customer',
                        'Cancelled via mobile notification'
                    );
                    $message = 'Cancelled successfully';

                    break;
            }

            // Trigger MQTT update to refresh sidebar
            $this->queueMqttService->handleQueueStatusUpdated($queueEntry->location);

            Log::info('Notification response handled', [
                'queue_entry_id' => $queueEntry->id,
                'customer_name' => $queueEntry->customer_name,
                'action' => $validated['action'],
                'new_status' => $queueEntry->status,
            ]);

            return response()->json([
                'success' => true,
                'message' => $message,
                'status' => $queueEntry->status,
            ]);

        } catch (\Exception $e) {
            Log::error('Error handling notification response', [
                'queue_entry_id' => $validated['queue_entry_id'],
                'action' => $validated['action'],
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Error processing request',
            ], 500);
        }
    }
}
