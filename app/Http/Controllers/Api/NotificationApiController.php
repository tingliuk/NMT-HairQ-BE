<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\QueueEntry;
use App\Services\QueueMqttService;
use App\Services\QueueService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class NotificationApiController extends Controller
{
    public function __construct(
        private QueueService $queueService,
        private QueueMqttService $queueMqttService
    ) {
    }

    /**
     * Handle push notification response from mobile app
     * 
     * This endpoint handles responses from the mobile app when users
     * confirm or cancel their queue entry via push notification.
     * 
     * @param Request $request
     * @return JsonResponse
     */
    public function handleResponse(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'queue_entry_id' => 'required|exists:queue_entries,id',
            'action' => 'required|in:confirm,cancel',
            'fcm_token' => 'required|string',
        ]);

        $queueEntry = QueueEntry::findOrFail($validated['queue_entry_id']);
        
        // Verify the FCM token is valid and associated with this queue entry
        // Get all active FCM tokens for this queue entry
        $activeTokens = $queueEntry->getActiveFcmTokens();
        
        // Check if the provided token exists in the active tokens for this queue entry
        $isValidToken = $activeTokens->contains('device_token', $validated['fcm_token']);
        
        if (! $isValidToken) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid FCM token or token not associated with this queue entry',
            ], 403);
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

