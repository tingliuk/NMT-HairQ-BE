<?php

namespace App\Http\Controllers;

use App\Models\Location;
use App\Models\QueueEntry;
use App\Services\QueueMqttService;
use App\Services\QueueService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class BarberQueueController extends Controller
{
    public function __construct(
        private QueueService $queueService,
        private QueueMqttService $queueMqttService,
    ) {
    }

    /**
     * Update the status of a queue entry (for barber queue management)
     */
    public function updateStatus(Request $request, QueueEntry $queueEntry): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(['waiting','notified','confirmed','in_progress','completed','cancelled','no_show'])],
        ]);

        // Use QueueService methods for status changes that have special logic
        if ($validated['status'] === 'in_progress') {
            $queueEntry = $this->queueService->markAsInProgress($queueEntry->id);
        } elseif ($validated['status'] === 'completed') {
            $queueEntry = $this->queueService->markAsCompleted($queueEntry->id);
        } elseif ($validated['status'] === 'cancelled') {
            $queueEntry = $this->queueService->markAsCancelled($queueEntry->id, 'admin', 'Status changed via admin panel');
        } elseif ($validated['status'] === 'no_show') {
            $queueEntry = $this->queueService->markAsNoShow($queueEntry->id);
        } else {
            $queueEntry->update(['status' => $validated['status']]);
            $this->queueMqttService->handleCustomerStatusChanged($queueEntry, $validated['status']);
        }

        $this->queueMqttService->handleQueueStatusUpdated(Location::findOrFail($queueEntry->location_id));

        return response()->json([
            'success' => true,
            'entry' => $queueEntry->fresh(['barber','customer']),
        ]);
    }

    /**
     * Clean up queue entries at the end of the day
     */
    public function cleanupEndOfDay(Request $request): JsonResponse
    {
        $request->validate([
            'location_id' => ['required','exists:locations,id'],
        ]);

        $locationId = $request->integer('location_id');
        $results = $this->queueService->cleanupEndOfDayQueue($locationId);

        return response()->json([
            'success' => true,
            'message' => "Cleaned up {$results['total']} queue entries",
            'results' => $results,
        ]);
    }

    /**
     * Get queue statistics for the queue-and-schedule page
     */
    public function availableBarbers(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'location_id' => ['required', 'exists:locations,id'],
        ]);

        $locationId = $validated['location_id'];

        // Get current queue statistics
        $currentQueueLength = $this->queueService->getCurrentQueueLength($locationId);
        $estimatedWaitTime = $this->queueService->calculateWaitTimeForPosition($locationId, $currentQueueLength + 1);

        // Get barber statistics using QueueService
        $barberSnapshots = $this->queueService->getPerBarberQueueStats($locationId);

        return response()->json([
            'current_queue_length' => $currentQueueLength,
            'estimated_wait_time' => $estimatedWaitTime,
            'barber_snapshots' => $barberSnapshots,
        ]);
    }

    /**
     * Get no-show customers for a specific date and location
     */
    public function getNoShows(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'date' => ['required', 'date'],
            'location_id' => ['required', 'exists:locations,id'],
        ]);

        $date = $validated['date'];
        $locationId = $validated['location_id'];

        // Get no-show entries using QueueService
        $noShows = $this->queueService->getQueueEntriesByLocation($locationId, [
            'status' => ['no_show'],
            'date' => $date,
        ])->map(function ($entry) {
            return [
                'id' => $entry->id,
                'customer_name' => $entry->customer_name,
                'customer_phone' => $entry->customer_phone,
                'service_names_string' => $entry->service_names_string,
                'barber_name' => $entry->barber?->user?->name ?? 'Unknown',
                'scheduled_start_time' => $entry->scheduled_time?->toDateTimeString(),
                'created_at' => $entry->created_at->toDateTimeString(),
            ];
        });

        return response()->json([
            'no_shows' => $noShows,
            'count' => $noShows->count(),
        ]);
    }
}
