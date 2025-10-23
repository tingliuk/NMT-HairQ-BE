<?php

namespace App\Services;

use \Illuminate\Database\Eloquent\Collection;
use App\Models\Barber;
use App\Models\Location;
use App\Models\QueueEntry;
use App\Models\Service;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
*--------------------------------------------------------------------------
* QUEUE SERVICE METHODS DOCUMENTATION
*--------------------------------------------------------------------------
*
* 1: QUEUE ENTRY MANAGEMENT
* ==============================
* addQueueEntry()                    - Add new queue entry to queue with auto-assignment
* getQueueEntryStatus()              - Get customer's queue status
* getQueueStatusByLocation()         - Get overall queue status for location
* getQueueEntriesByLocation()        - Get queue entries for a location with filters
* getQueueEntriesByBarber()          - Get queue entries assigned to specific barber
*
* 2: POSITION & WAIT TIME CALCULATIONS
* =============================================
* getNextAvailablePosition()         - Get next available position number for barber
* calculateWaitTimeForPosition()     - Calculate wait time for specific position
* calculateEstimatedStartTime()      - Calculate when customer will be called
* calculateBarberQueueWaitTime()     - Calculate total wait time for barber's queue
* updateQueuePositions()             - Reorder positions after changes
*
* 3: BARBER ASSIGNMENT & MANAGEMENT
* ===================================
* autoAssignBarber()                 - Auto-assign customer to barber with shortest queue
* assignBarber()                     - Manually assign barber to queue entry
* getAvailableBarbers()              - Get available barbers for location/services
* getPerBarberQueueStats()           - Get queue statistics per barber
* updateBarberAvailability()         - Update barber availability status
*
* 4: QUEUE CAPACITY & STATUS CHECKS
* ===================================
* calculateMaxCapacity()             - Calculate dynamic max capacity with base limits
* isQueueAtCapacity()                - Check if queue is full
* getCurrentQueueLength()            - Get current number of customers
* acceptsWalkIns()                   - Check if accepting walk-ins
* getNextQueueEntry()               - Get next customer to call
*
* 5: QUEUE ENTRY STATUS UPDATES
* ===============================
* callNextQueueEntry()               - Call next queue entry and assign barber
* markAsCompleted()                  - Mark queue entry as completed
* markAsCancelled()                  - Mark queue entry as cancelled
* markAsNoShow()                     - Mark queue entry as no-show
* markAsConfirmed()                  - Mark queue entry as confirmed
* markAsInProgress()                 - Mark queue entry as in progress
* markAsNotified()                   - Mark queue entry as notified/called
*
* 6: UTILITY & HELPER METHODS
* =============================
* getAverageServiceTime()            - Get average service time for location
* updateQueueEntryStatus()           - Private helper for status updates with MQTT
* calculateTotalDurationFromServices() - Calculate duration from services array
*
* 7: SERVICE & DURATION HANDLING
* ================================
* Supports both legacy single service_id and new services array format
* Auto-calculates total_duration from service data
* Handles service object creation from IDs or existing objects
* Fallback duration of 30 minutes if no service data available
*/
class QueueService
{
    protected QueueMqttService $mqttService;
    protected BarberAvailabilityService $availabilityService;

    public function __construct(QueueMqttService $mqttService, BarberAvailabilityService $availabilityService)
    {
        $this->mqttService = $mqttService;
        $this->availabilityService = $availabilityService;
    }

    /**
     * Add a queue entry to the queue.
     */
    public function addQueueEntry(array $data): QueueEntry
    {
        return DB::transaction(function () use ($data) {
            // Validate location is active and accepting entries
            $location = Location::findOrFail($data['location_id']);
            
            if ($location->status !== 'active') {
                throw new \Exception('Cannot create queue entry for inactive location.');
            }
            
            if (! $this->acceptsWalkIns($data['location_id'])) {
                throw new \Exception('This location is not currently accepting walk-ins.');
            }
            

            // Handle barber assignment for both scenarios
            $assignedBarberId = $data['barber_id'] ?? null;
        
            if (! $assignedBarberId) {
                // ANY BARBER SCENARIO: Auto-assign to barber with shortest queue
                $assignedBarberId = $this->autoAssignBarber($data['location_id']);
            }

            // Validate barber availability (considering shift schedules)
            if ($assignedBarberId && ! $this->availabilityService->isBarberAvailable($assignedBarberId, $data['location_id'])) {
                throw new \Exception('Selected barber is not available for queue assignment at this time.');
            }

            $position = $this->getNextAvailablePosition($data['location_id'], $assignedBarberId);

            // Build services array and calculate total duration
            $services = [];
            $totalDuration = 0;
            
            if (isset($data['services']) && is_array($data['services'])) {
                foreach ($data['services'] as $service) {
                    if (is_array($service) && isset($service['id'])) {
                        $services[] = $service;
                        $totalDuration += $service['duration_minutes'] ?? 0;
                    } else {
                        $serviceModel = Service::find($service);
                        if ($serviceModel) {
                            $serviceObject = [
                                'id' => $serviceModel->id,
                                'name' => $serviceModel->name,
                                'duration_minutes' => $serviceModel->duration_minutes,
                                'price' => $serviceModel->price ?? 0,
                                'category_id' => $serviceModel->category_id ?? null,
                            ];
                            $services[] = $serviceObject;
                            $totalDuration += $serviceModel->duration_minutes;
                        }
                    }
                }
            } elseif (isset($data['service_id'])) {
                $serviceModel = Service::find($data['service_id']);
                if ($serviceModel) {
                    $serviceObject = [
                        'id' => $serviceModel->id,
                        'name' => $serviceModel->name,
                        'duration_minutes' => $serviceModel->duration_minutes,
                        'price' => $serviceModel->price ?? 0,
                        'category_id' => $serviceModel->category_id ?? null,
                    ];
                    $services[] = $serviceObject;
                    $totalDuration += $serviceModel->duration_minutes;
                }
            }

            $queueEntry = QueueEntry::create([
                'location_id' => $data['location_id'],
                'customer_id' => $data['customer_id'] ?? null,
                'barber_id' => $assignedBarberId,
                'services' => $services,
                'customer_name' => $data['customer_name'],
                'customer_phone' => $data['customer_phone'],
                'customer_email' => $data['customer_email'] ?? null,
                'position' => $position,
                'type' => 'walk_in',
                'status' => 'waiting',
                'customer_notes' => $data['customer_notes'] ?? null,
            ]);

            $estimatedStartTime = $this->calculateEstimatedStartTime($data['location_id'], $position, $assignedBarberId);
            $estimatedEndTime = $estimatedStartTime->copy()->addMinutes($queueEntry->total_duration);

            $queueEntry->update([
                'estimated_start_time' => $estimatedStartTime,
                'estimated_end_time' => $estimatedEndTime,
            ]);

            $this->mqttService->handleCustomerAdded($queueEntry);

            return $queueEntry;
        });
    }

    /**
     * Get the next available position in queue for a location and barber.
     */
    public function getNextAvailablePosition(int $locationId, ?int $barberId = null): int
    {
        if ($barberId) {
            // SPECIFIC BARBER SCENARIO: Get next position in this barber's queue
            return $this->getNextPositionForBarber($locationId, $barberId);
        } else {
            // ANY BARBER SCENARIO: Use auto-assign logic
            $assignedBarberId = $this->autoAssignBarber($locationId);

            return $assignedBarberId ? $this->getNextPositionForBarber($locationId, $assignedBarberId) : 1;
        }
    }

    /**
     * Auto-assign barber to customer based on shortest queue strategy.
     * Now considers both availability enum and active shift schedules.
     */
    public function autoAssignBarber(int $locationId): ?int
    {
        // Get available barbers (considering both availability enum and shift schedules)
        $availableBarbers = $this->availabilityService->getAvailableBarbers($locationId);
        
        if ($availableBarbers->isEmpty()) {
            return null;
        }

        $barberIds = $availableBarbers->pluck('id')->toArray();
        
        // Get wait time for each available barber (including those with 0 customers)
        $barberWaitTimes = QueueEntry::where('location_id', $locationId)
            ->whereIn('status', ['waiting', 'notified', 'confirmed', 'in_progress'])
            ->whereIn('barber_id', $barberIds)
            ->get()
            ->groupBy('barber_id')
            ->map(function ($entries) {
                return $entries->sum(function ($entry) {
                    return $entry->total_duration; // Use accessor method
                });
            })
            ->toArray();

        // Find barber with shortest wait time (0 for barbers with no customers)
        $barberWithShortestQueue = null;
        $shortestWaitTime = PHP_INT_MAX;
        
        foreach ($barberIds as $barberId) {
            $waitTime = $barberWaitTimes[$barberId] ?? 0; // 0 if no queue entries
            
            if ($waitTime < $shortestWaitTime) {
                $shortestWaitTime = $waitTime;
                $barberWithShortestQueue = $barberId;
            }
        }

        return $barberWithShortestQueue;
    }

    /**
     * Calculate estimated start time for a position.
     */
    public function calculateEstimatedStartTime(int $locationId, int $position, ?int $barberId = null): Carbon
    {
        $totalWaitTime = $this->calculateWaitTimeForPosition($locationId, $position, $barberId);

        return now()->addMinutes($totalWaitTime);
    }

    /**
     * Calculate wait time in minutes for a specific position.
     * - If barber is specified: calculate queue ahead of this barber.
     * - If no barber: estimate based on the *shortest queue* among available barbers.
     */
    public function calculateWaitTimeForPosition(int $locationId, int $position, ?int $barberId = null): int
    {
        // CASE 1: Specific barber
        if ($barberId) {
            return (int) QueueEntry::where('location_id', $locationId)
                ->where('barber_id', $barberId)
                ->whereIn('status', ['waiting', 'notified', 'confirmed', 'in_progress'])
                ->where('position', '<', $position)
                ->get()
                ->sum(function ($entry) {
                    return $entry->total_duration; // Use accessor method
                });
        }

        // CASE 2: No barber assigned -> use minimum wait across all AVAILABLE barbers
        // If ANY available barber has zero customers, wait time for next joiner is 0.
        $availableBarbers = $this->availabilityService->getAvailableBarbers($locationId)->pluck('id')->all();
        if (empty($availableBarbers)) {
            return 0; // no available barbers
        }

        $entries = QueueEntry::where('location_id', $locationId)
            ->whereIn('status', ['waiting', 'notified', 'confirmed', 'in_progress'])
            ->whereIn('barber_id', $availableBarbers)
            ->get();

        // Quick check: if some available barber id is not present in grouped entries, wait is 0
        $barbersWithEntries = $entries->pluck('barber_id')->unique()->all();
        $hasEmptyBarber = count(array_diff($availableBarbers, $barbersWithEntries)) > 0;
        if ($hasEmptyBarber) {
            return 0;
        }

        $minWait = $entries->groupBy('barber_id')
            ->map(function ($entries) {
                return $entries->sum(function ($entry) {
                    return $entry->total_duration; // Use accessor method
                });
            })
            ->min() ?? 0;

        return max(0, (int) $minWait);
    }

    /**
     * Calculate total wait time for all customers in a specific barber's queue.
     */
    public function calculateBarberQueueWaitTime(int $locationId, int $barberId): int
    {
        return (int) QueueEntry::where('location_id', $locationId)
            ->where('barber_id', $barberId)
            ->whereIn('status', ['waiting', 'notified', 'confirmed', 'in_progress'])
            ->get()
            ->sum(function ($entry) {
                return $entry->total_duration; // Use accessor method
            });
    }

    /**
     * Get per-barber queue statistics for a location.
     */
    public function getPerBarberQueueStats(int $locationId): array
    {
        // Get available barbers using shift-based availability
        $availableBarbers = $this->availabilityService->getAvailableBarbers($locationId);
        $availableBarberIds = $availableBarbers->pluck('id')->toArray();
        
        // Single query to get all barber stats at once
        $barberStats = QueueEntry::where('location_id', $locationId)
            ->whereIn('status', ['waiting', 'notified', 'confirmed', 'in_progress'])
            ->whereIn('barber_id', $availableBarberIds)
            ->with(['barber.user'])
            ->get()
            ->groupBy('barber_id')
            ->map(function ($entries, $barberId) {
                return [
                    'barber_id' => $barberId,
                    'queue_length' => $entries->count(),
                    'estimated_wait_time' => $entries->sum(function ($entry) {
                        return $entry->total_duration; // Use accessor method
                    }),
                ];
            });

        // Get all available barbers to ensure we include barbers with no queue
        $allBarbers = $availableBarbers;

        $stats = [];
        foreach ($allBarbers as $barber) {
            $barberStat = $barberStats->get($barber->id);
            $stats[$barber->id] = [
                'barber_id' => $barber->id,
                'barber_name' => $barber->user->name ?? 'Barber',
                'queue_length' => $barberStat ? (int) $barberStat['queue_length'] : 0,
                'estimated_wait_time' => $barberStat ? (int) $barberStat['estimated_wait_time'] : 0,
                'availability' => $barber->availability,
            ];
        }

        return $stats;
    }

    /**
     * Calculate dynamic max capacity based on barbers, current wait time and closing time.
     *  Increased capacity to be more reasonable and allow for reasonable queue lengths.
     */
    public function calculateMaxCapacity(int $locationId): int
    {
        $location = Location::findOrFail($locationId);
        
        // Get available barbers at this location (using shift-based availability)
        $availableBarbers = $this->availabilityService->getAvailableBarbers($locationId)->count();

        if ($availableBarbers === 0) {
            return 0;
        }

        // Set a reasonable base capacity (minimum 25 per barber, max 50 total)
        $baseCapacity = min(50, max(25, $availableBarbers * 15));

        // Get current time and closing time
        $now = now();
        $closingTime = $location->getClosingTimeForToday();
        
        if (! $closingTime || $now >= $closingTime) {
            return 0;
        }

        $remainingMinutes = $now->diffInMinutes($closingTime);
        
        $avgServiceTime = $this->getAverageServiceTime($locationId);
        
        // Safety check to prevent division by zero
        if ($avgServiceTime <= 0) {
            return $baseCapacity; //  Return base capacity if no service time data
        }
        
        $calculatedCapacity = (int) floor(($remainingMinutes / $avgServiceTime) * $availableBarbers);
        
        // Return the higher of base capacity or calculated capacity, but cap at reasonable limit
        return min(100, max($baseCapacity, $calculatedCapacity));
    }

    /**
     * Get average service time for a location.
     */
    private function getAverageServiceTime(int $locationId): int
    {
        $location = Location::find($locationId);

        $avgTime = $location ? $location->getRecentAverageServiceTime(7) : 0;
        
        // Fallback to 30 minutes if no recent data available
        return $avgTime > 0 ? $avgTime : 30;
    }

    /**
     * Check if queue is at capacity.
     */
    public function isQueueAtCapacity(int $locationId): bool
    {
        $location = Location::findOrFail($locationId);
        
        if (! $location->isCurrentlyOpen() || $this->calculateMaxCapacity($locationId) === 0) {
            return false;
        }

        $currentLength = $this->getCurrentQueueLength($locationId);

        return $currentLength >= $this->calculateMaxCapacity($locationId);
    }

    /**
     * Get current queue length.
     */
    public function getCurrentQueueLength(int $locationId): int
    {
        return QueueEntry::where('location_id', $locationId)
            ->whereIn('status', ['waiting', 'notified', 'confirmed', 'in_progress'])
            ->count();
    }

    /**
     * Check if queue is accepting walk-ins.
     * Now also checks if there are available barbers with active shifts.
     * Allows walk-ins if barbers are working, even if location is technically "closed".
     */
    public function acceptsWalkIns(int $locationId): bool
    {
        $location = Location::findOrFail($locationId);

        $hasAvailableBarbers = $this->availabilityService->getAvailableBarbers($locationId)->isNotEmpty();

        // Allow walk-ins if:
        // 1. Location is active
        // 2. Queue is not at capacity
        // 3. Either location is open OR there are active barber shifts
        return $location->status === 'active' &&
               ! $this->isQueueAtCapacity($locationId) &&
               ($location->isCurrentlyOpen() || $hasAvailableBarbers) &&
               $hasAvailableBarbers;
    }

    /**
     * Get the next queue entry.
     */
    public function getNextQueueEntry(int $locationId): ?QueueEntry
    {
        return QueueEntry::where('location_id', $locationId)
            ->whereIn('status', ['waiting', 'notified'])
            ->orderBy('position')
            ->first();
    }

    /**
     * Clean up queue entries at end of day.
     * Marks unfinished entries as no-show or cancelled for rescheduling.
     */
    public function cleanupEndOfDayQueue(int $locationId): array
    {
        $location = Location::findOrFail($locationId);
        
        // Get active queue entries
        $activeEntries = QueueEntry::where('location_id', $locationId)
            ->whereIn('status', ['waiting', 'notified', 'confirmed', 'in_progress'])
            ->with(['customer', 'barber.user'])
            ->get();

        $results = [
            'no_show' => 0,
            'rescheduled' => 0,
            'completed' => 0,
            'total' => $activeEntries->count(),
        ];

        foreach ($activeEntries as $entry) {
            $action = $this->determineEndOfDayAction($entry);
            
            switch ($action) {
                case 'no_show':
                    $entry->updateAsNoShow();
                    $this->mqttService->handleCustomerLeft($entry, 'no_show');
                    $results['no_show']++;

                    break;
                    
                case 'reschedule':
                    $entry->updateAsCancelled('system', 'End of day - customer will be contacted for rescheduling');
                    $this->mqttService->handleCustomerLeft($entry, 'reschedule');
                    $results['rescheduled']++;

                    break;
                    
                case 'completed':
                    $entry->updateAsCompleted();
                    $this->mqttService->handleCustomerStatusChanged($entry, 'completed');
                    $results['completed']++;

                    break;
            }
        }

        // Trigger queue status update
        $this->mqttService->handleQueueStatusUpdated($location);

        return $results;
    }

    /**
     * Determine what action to take for an entry at end of day.
     */
    private function determineEndOfDayAction(QueueEntry $entry): string
    {
        $now = now();
        $createdAt = $entry->created_at;
        $hoursSinceCreated = $createdAt->diffInHours($now);

        // If customer was notified but didn't confirm within 30 minutes
        if ($entry->status === 'notified' && $entry->notified_at) {
            $minutesSinceNotified = $entry->notified_at->diffInMinutes($now);
            if ($minutesSinceNotified > 30) {
                return 'no_show';
            }
        }

        // If customer was confirmed but didn't start within 15 minutes
        if ($entry->status === 'confirmed' && $entry->confirmed_at) {
            $minutesSinceConfirmed = $entry->confirmed_at->diffInMinutes($now);
            if ($minutesSinceConfirmed > 15) {
                return 'no_show';
            }
        }

        // If customer has been waiting for more than 3 hours
        if ($hoursSinceCreated > 3) {
            return 'no_show';
        }

        // If it's an appointment and past scheduled time + 30 minutes
        if ($entry->isAppointment() && $entry->scheduled_time) {
            $minutesPastScheduled = $entry->scheduled_time->diffInMinutes($now, false);
            if ($minutesPastScheduled > 30) {
                return 'no_show';
            }
        }

        // Default: reschedule for next day
        return 'reschedule';
    }

    /**
     * Update positions after a queue entry is updated.
     */
    public function updateQueuePositions(int $locationId): void
    {
        // Recalculate positions per barber (including unassigned null barber_id) to keep queues isolated
        $barberIds = QueueEntry::where('location_id', $locationId)
            ->whereIn('status', ['waiting', 'notified', 'confirmed', 'in_progress'])
            ->distinct()
            ->pluck('barber_id');

        foreach ($barberIds as $bId) {
            $entries = QueueEntry::where('location_id', $locationId)
                ->whereIn('status', ['waiting', 'notified', 'confirmed', 'in_progress'])
                ->when(is_null($bId), fn ($q) => $q->whereNull('barber_id'), fn ($q) => $q->where('barber_id', $bId))
                ->orderBy('position')
                ->get();

            foreach ($entries as $index => $entry) {
                $newPosition = $index + 1;
                if ($entry->position !== $newPosition) {
                    $entry->update(['position' => $newPosition]);

                    // Recalculate estimated times
                    $estimatedStartTime = $this->calculateEstimatedStartTime($locationId, $newPosition, $entry->barber_id);
                    $estimatedEndTime = $estimatedStartTime->copy()->addMinutes($entry->total_duration);

                    $entry->update([
                        'estimated_start_time' => $estimatedStartTime,
                        'estimated_end_time' => $estimatedEndTime,
                    ]);
                }
            }
        }
    }

    /**
     * Call next queue entry in queue and assign barber if provided.
     */
    public function callNextQueueEntry(int $locationId, ?int $barberId = null): QueueEntry
    {
        $queueEntry = QueueEntry::where('location_id', $locationId)
            ->where('status', 'waiting')
            ->orderBy('position')
            ->first();

        if (! $queueEntry) {
            return null;
        }

        $queueEntry->markAsCalled();

        // Assign barber if provided.
        if ($barberId) {
            $this->assignBarber($queueEntry->id, $barberId);
        }

        return $queueEntry;
    }

    /**
     * Mark a service as completed.
     */
    public function markAsCompleted(int $queueEntryId): QueueEntry
    {
        $queueEntry = QueueEntry::findOrFail($queueEntryId);
        $queueEntry->update([
            'status' => 'completed',
            'actual_end_time' => now(),
        ]);
        
        // Update queue positions after completion
        $this->updateQueuePositions($queueEntry->location_id);
        
        // Update schedule grid (time card color change)
        $this->mqttService->handleCustomerStatusChanged($queueEntry, 'completed');
        
        // Update sidebar (remove from active queue list)
        $this->mqttService->handleQueueStatusUpdated($queueEntry->location);

        return $queueEntry;
    }

    /**
     * Mark a queue entry as cancelled.
     */
    public function markAsCancelled(int $queueEntryId, string $cancelledBy, ?string $reason = null): QueueEntry
    {
        $queueEntry = QueueEntry::findOrFail($queueEntryId);
        $queueEntry->update([
            'status' => 'cancelled',
            'cancelled_by' => $cancelledBy,
            'cancellation_reason' => $reason,
            'cancelled_at' => now(),
        ]);
        $this->updateQueuePositions($queueEntry->location_id);
        $this->mqttService->handleCustomerLeft($queueEntry, 'cancelled');
        
        // Notify next customer in queue
        $this->notifyNextCustomerInQueue($queueEntry);
        
        // Update sidebar (remove from active queue list)
        $this->mqttService->handleQueueStatusUpdated($queueEntry->location);

        return $queueEntry;
    }

    /**
     * Mark customer as no-show.
     */
    public function markAsNoShow(int $queueEntryId): QueueEntry
    {
        $queueEntry = QueueEntry::findOrFail($queueEntryId);
        $queueEntry->update([
            'status' => 'no_show',
            'actual_end_time' => now(),
        ]);
        $this->mqttService->handleCustomerLeft($queueEntry, 'no_show');
        
        // Notify next customer in queue
        $this->notifyNextCustomerInQueue($queueEntry);
        
        // Update sidebar (remove from active queue list)
        $this->mqttService->handleQueueStatusUpdated($queueEntry->location);

        return $queueEntry;
    }

    /**
     * Mark customer as confirmed.
     */
    public function markAsConfirmed(int $queueEntryId): QueueEntry
    {
        $queueEntry = QueueEntry::findOrFail($queueEntryId);
        $queueEntry->update([
            'status' => 'confirmed',
            'confirmed_at' => now(),
        ]);
        $this->mqttService->handleCustomerStatusChanged($queueEntry, 'confirmed');

        return $queueEntry;
    }

    /**
     * Mark service as in progress and notify next customer in queue.
     */
    public function markAsInProgress(int $queueEntryId): QueueEntry
    {
        $queueEntry = QueueEntry::findOrFail($queueEntryId);
        
        $queueEntry->update([
            'status' => 'in_progress',
            'actual_start_time' => now(),
        ]);
        
        $this->mqttService->handleCustomerStatusChanged($queueEntry, 'in_progress');

        // Notify next customer in the same barber's queue
        $this->notifyNextCustomerInQueue($queueEntry);

        return $queueEntry;
    }

    /**
     * Mark customer as called (without calling next).
     */
    public function markAsNotified(int $queueEntryId): QueueEntry
    {
        $queueEntry = QueueEntry::findOrFail($queueEntryId);
        $queueEntry->update([
            'status' => 'notified',
            'notified_at' => now(),
        ]);
        $this->mqttService->handleCustomerStatusChanged($queueEntry, 'notified');

        return $queueEntry;
    }

    /**
     * Notify the next customer in the same barber's queue.
     */
    private function notifyNextCustomerInQueue(QueueEntry $currentQueueEntry): void
    {
        // Find the next customer in the same barber's queue
        $nextCustomer = QueueEntry::where('location_id', $currentQueueEntry->location_id)
            ->where('barber_id', $currentQueueEntry->barber_id)
            ->where('status', 'waiting')
            ->where('position', '>', $currentQueueEntry->position)
            ->orderBy('position')
            ->first();

        if ($nextCustomer) {
            // Change status from 'waiting' to 'notified' and send notification
            $nextCustomer->update([
                'status' => 'notified',
                'notified_at' => now(),
            ]);
            
            $this->mqttService->handleCustomerStatusChanged($nextCustomer, 'notified');
            
            // Send push notification to customer's mobile app
            $fcmService = app(\App\Services\FcmService::class);
            $serviceName = $nextCustomer->service_names_string ?? 'Service';
            $fcmService->sendQueueNotification(
                $nextCustomer->id,
                $nextCustomer->customer_name,
                $serviceName
            );
            
            // Log the notification
            \Log::info("Notified next customer in queue", [
                'next_customer_id' => $nextCustomer->id,
                'next_customer_name' => $nextCustomer->customer_name,
                'barber_id' => $currentQueueEntry->barber_id,
                'current_customer_id' => $currentQueueEntry->id,
                'current_customer_name' => $currentQueueEntry->customer_name,
                'notification_sent' => true,
            ]);
        }
    }

    /**
     * Update queue entry status with optional position update and parameters.
     */
    private function updateQueueEntryStatus(int $queueEntryId, string $method, bool $updatePositions = true, array $parameters = []): QueueEntry
    {
        $queueEntry = QueueEntry::findOrFail($queueEntryId);
        
        if (empty($parameters)) {
            $queueEntry->$method();
        } else {
            $queueEntry->$method(...$parameters);
        }
        
        if ($updatePositions) {
            $this->updateQueuePositions($queueEntry->location_id);
        }
        
        return $queueEntry;
    }

    /**
     * Assign barber to a queue entry.
     */
    public function assignBarber(int $queueEntryId, int $barberId): QueueEntry
    {
        $queueEntry = QueueEntry::findOrFail($queueEntryId);
        $queueEntry->update(['barber_id' => $barberId]);
        
        // Emit a queue status update for this location so UIs refresh
        try {
            $location = Location::find($queueEntry->location_id);
            if ($location) {
                $this->mqttService->handleQueueStatusUpdated($location);
            }
        } catch (\Throwable $e) {
            // fail-safe: avoid breaking main flow on MQTT issues
        }
        
        return $queueEntry;
    }

    /**
     * Update barber availability and trigger event.
     */
    public function updateBarberAvailability(int $barberId, string $newAvailability): Barber
    {
        $barber = Barber::findOrFail($barberId);
        $oldAvailability = $barber->availability;
        
        $barber->update(['availability' => $newAvailability]);
        
        return $barber;
    }

    /**
     * Get queue status for a location.
     */
    public function getQueueStatusByLocation(int $locationId): array
    {
        $location = Location::findOrFail($locationId);
        
        $estimatedWaitTime = $location->getCurrentEstimatedWaitTime();

        return [
            'location_id' => $locationId,
            'current_length' => $location->activeQueueEntries()->count(),
            'estimated_wait_time' => $estimatedWaitTime,
            'max_capacity' => $this->calculateMaxCapacity($locationId),
            'is_accepting_walk_ins' => $this->acceptsWalkIns($locationId),
            'is_operating' => $location->isCurrentlyOpen(),
        ];
    }

    /**
     * Get queue entry status.
     */
    public function getQueueEntryStatus(int $queueEntryId): array
    {
        $queueEntry = QueueEntry::with(['location', 'service', 'barber.user', 'customer'])
            ->findOrFail($queueEntryId);

        $location = $queueEntry->location;
        $waitingEntriesCount = QueueEntry::where('location_id', $queueEntry->location_id)
            ->whereIn('status', ['waiting', 'notified', 'confirmed', 'in_progress'])
            ->where('position', '<', $queueEntry->position)
            ->count();

        $estimatedWaitTime = $location->getCurrentEstimatedWaitTime();

        return [
            'id' => $queueEntry->id,
            'position' => $queueEntry->position,
            'status' => $queueEntry->status,
            'estimated_wait_time' => $estimatedWaitTime,
            'estimated_start_time' => $queueEntry->estimated_start_time,
            'estimated_end_time' => $queueEntry->estimated_end_time,
            'services' => $queueEntry->services,
            'service_names' => $queueEntry->service_names,
            'service_names_string' => $queueEntry->service_names_string,
            'total_duration' => $queueEntry->total_duration,
            'total_price' => $queueEntry->total_price,
            'barber' => $queueEntry->barber,
            'location' => $queueEntry->location,
            'waiting_entries_ahead' => $waitingEntriesCount,
        ];
    }

    /**
     * Get queue entries for a location.
     */
    public function getQueueEntriesByLocation(int $locationId, array $filters = []): Collection
    {
        $query = QueueEntry::where('location_id', $locationId)
            ->with(['service', 'barber.user', 'customer']);

        if (isset($filters['status'])) {
            $query->whereIn('status', (array) $filters['status']);
        }

        if (isset($filters['type'])) {
            $query->where('type', $filters['type']);
        }

        if (isset($filters['date'])) {
            $query->whereDate('created_at', $filters['date']);
        }

        return $query->orderBy('position')->get();
    }

    /**
     * Get queue entries by barber.
     */
    public function getQueueEntriesByBarber(int $barberId): Collection
    {
        return QueueEntry::where('barber_id', $barberId)
            ->whereIn('status', ['waiting', 'notified', 'confirmed', 'in_progress'])
            ->with(['service', 'customer', 'location'])
            ->orderBy('position')
            ->get();
    }

    /**
     * Get available barbers for a location, optionally filtered by services.
     * Now considers both availability enum and active shift schedules.
     */
    public function getAvailableBarbers(int $locationId, array $serviceIds = []): Collection
    {
        // Get available barbers (considering both availability enum and shift schedules)
        $availableBarbers = $this->availabilityService->getAvailableBarbers($locationId);
        
        // If service filtering is needed, filter by services
        if (! empty($serviceIds)) {
            $availableBarbers = $availableBarbers->filter(function ($barber) use ($serviceIds) {
                // Add service filtering logic here if needed
                // For now, return all available barbers
                return true;
            });
        }
        
        return $availableBarbers;
    }

    /**
     * Get next position for a specific barber.
     */
    private function getNextPositionForBarber(int $locationId, int $barberId): int
    {
        $lastEntry = QueueEntry::where('location_id', $locationId)
            ->where('barber_id', $barberId)
            ->whereIn('status', ['waiting', 'notified', 'confirmed', 'in_progress'])
            ->orderBy('position', 'desc')
            ->first();

        return $lastEntry ? $lastEntry->position + 1 : 1;
    }
}
