<?php

namespace App\Http\Controllers;

use App\Models\Location;
use App\Models\QueueEntry;
use App\Models\Service;
use App\Services\BarberAvailabilityService;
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
        private BarberAvailabilityService $availabilityService,
    ) {
    }

    // Create a new queue entry (walk-in)
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'location_id' => ['required','exists:locations,id'],
            'customer_name' => ['required','string','max:255'],
            'customer_phone' => ['required','string','max:50'],
            'customer_id' => ['nullable','exists:customers,id'],
            'barber_id' => ['nullable','exists:barbers,id'],
            'estimated_start_time' => ['nullable','date'],
            'total_duration' => ['nullable','integer','min:5','max:480'],
            'service_id' => ['nullable','exists:services,id'],
            'services' => ['nullable','array'],
            'status' => ['nullable', Rule::in(['waiting','notified','confirmed','in_progress'])],
        ]);

        // Build services payload
        $servicesPayload = $validated['services'] ?? [];
        $serviceId = $validated['service_id'] ?? null;
        if ($serviceId) {
            $svc = Service::find($serviceId);
            if ($svc) {
                $servicesPayload = [[
                    'id' => $svc->id,
                    'name' => $svc->name,
                    'duration_minutes' => $svc->duration_minutes,
                    'price' => $svc->price,
                    'category_id' => $svc->category_id,
                ]];
            }
        }
        // Fallback to Buzz Cut if still empty
        if (empty($servicesPayload)) {
            $default = Service::where('name', 'Buzz Cut')->first();
            if ($default) {
                $servicesPayload = [[
                    'id' => $default->id,
                    'name' => $default->name,
                    'duration_minutes' => $default->duration_minutes,
                    'price' => $default->price,
                    'category_id' => $default->category_id,
                ]];
                $serviceId = $default->id;
            }
        }

        $payload = [
            'location_id' => (int) $validated['location_id'],
            'customer_id' => $validated['customer_id'] ?? null,
            'barber_id' => $validated['barber_id'] ?? null,
            'customer_name' => $validated['customer_name'],
            'customer_phone' => $validated['customer_phone'] ?? 'Not provided',
            'customer_email' => null,
            'type' => 'walk_in',
            'services' => $servicesPayload,
            'scheduled_time' => null,
            'customer_notes' => null,
        ];

        // Use QueueService to compute estimated times and persist
        $queueEntry = $this->queueService->addQueueEntry($payload);

        // Prepare response with handy fields
        $response = [
            'id' => $queueEntry->id,
            'location_id' => $queueEntry->location_id,
            'barber_id' => $queueEntry->barber_id,
            'customer_id' => $queueEntry->customer_id,
            'customer_name' => $queueEntry->customer_name,
            'customer_phone' => $queueEntry->customer_phone,
            'position' => $queueEntry->position,
            'status' => $queueEntry->status,
            'estimated_start_time' => optional($queueEntry->estimated_start_time)->toDateTimeString(),
            'estimated_end_time' => optional($queueEntry->estimated_end_time)->toDateTimeString(),
            'estimated_wait_time' => $queueEntry->estimated_start_time
                ? now()->diffInMinutes($queueEntry->estimated_start_time, false)
                : 0,
            'services' => $queueEntry->services,
            'service_names' => $queueEntry->service_names,
            'service_names_string' => $queueEntry->service_names_string,
            'total_duration' => $queueEntry->total_duration,
        ];

        return response()->json([
            'success' => true,
            'entry' => $response,
        ]);
    }

    // Update status of a queue entry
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

    // Remove from queue
    public function destroy(QueueEntry $queueEntry): JsonResponse
    {
        $location = Location::findOrFail($queueEntry->location_id);
        $this->queueMqttService->handleCustomerLeft($queueEntry, 'removed');
        $queueEntry->delete();
        $this->queueMqttService->handleQueueStatusUpdated($location);

        return response()->json(['success' => true]);
    }

    // Recalculate queue (optional admin)
    public function recalculate(Request $request): JsonResponse
    {
        $request->validate([
            'location_id' => ['required','exists:locations,id'],
        ]);

        $location = Location::findOrFail($request->integer('location_id'));
        // If you have advanced logic in QueueService, call it here.
        $this->queueMqttService->handleQueueStatusUpdated($location, ['recalculated' => true]);

        return response()->json(['success' => true]);
    }

    // Clean up end of day queue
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

    // Get available barbers and queue statistics
    public function availableBarbers(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'location_id' => ['required', 'exists:locations,id'],
            'service_id' => ['nullable', 'exists:services,id'],
        ]);

        $locationId = $validated['location_id'];
        $serviceId = $validated['service_id'] ?? null;

        // Get current queue statistics (include in_progress in length and wait calculations)
        $currentQueueLength = \App\Models\QueueEntry::where('location_id', $locationId)
            ->whereIn('status', ['waiting', 'notified', 'confirmed', 'in_progress'])
            ->count();
        $estimatedWaitTime = $this->queueService->calculateWaitTimeForPosition($locationId, $currentQueueLength + 1);

        // Get barber snapshots with per-barber statistics
        $barberSnapshots = [];
        // Only barbers working now (shift-based availability)
        $barbers = $this->availabilityService->getAvailableBarbers($locationId);

        // Format barbers for dropdown (frontend expects this format)
        $barbersForDropdown = [];

        foreach ($barbers as $barber) {
            // Sidebar counts under each barber's name should include in_progress as well
            $barberQueueLength = QueueEntry::where('location_id', $locationId)
                ->where('barber_id', $barber->id)
                ->whereIn('status', ['waiting', 'notified', 'confirmed', 'in_progress'])
                ->count();

            $barberWaitTime = QueueEntry::where('location_id', $locationId)
                ->where('barber_id', $barber->id)
                ->whereIn('status', ['waiting', 'notified', 'confirmed', 'in_progress'])
                ->get()
                ->sum(function ($entry) {
                    return $entry->total_duration; // Use accessor method
                });

            $barberSnapshots[$barber->id] = [
                'barber_id' => $barber->id,
                'barber_name' => $barber->user->name ?? 'Barber',
                'queue_length' => $barberQueueLength,
                'estimated_wait_time' => $barberWaitTime,
            ];

            // Add to dropdown format
            $barbersForDropdown[] = [
                'id' => $barber->id,
                'name' => $barber->user->name ?? 'Barber',
            ];
        }

        // Find shortest queue barber
        $shortestQueueBarber = null;
        $shortestQueueLength = PHP_INT_MAX;
        foreach ($barberSnapshots as $barberId => $stats) {
            if ($stats['queue_length'] < $shortestQueueLength) {
                $shortestQueueLength = $stats['queue_length'];
                $shortestQueueBarber = $stats;
            }
        }

        return response()->json([
            'current_queue_length' => $currentQueueLength,
            'estimated_wait_time' => $estimatedWaitTime,
            'barber_snapshots' => $barberSnapshots,
            'shortest_queue_barber' => $shortestQueueBarber,
            'barbers' => $barbersForDropdown, // For dropdown population
        ]);
    }

    // Get no shows for a specific date and location
    public function getNoShows(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'date' => ['required', 'date'],
            'location_id' => ['required', 'exists:locations,id'],
        ]);

        $date = $validated['date'];
        $locationId = $validated['location_id'];

        // Get queue entries with no_show status for the given date and location
        $noShows = \App\Models\QueueEntry::where('location_id', $locationId)
            ->whereDate('created_at', $date)
            ->where('status', 'no_show')
            ->with(['barber.user', 'customer'])
            ->get()
            ->map(function ($entry) {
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
