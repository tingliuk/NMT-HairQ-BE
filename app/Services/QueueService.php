<?php

namespace App\Services;

use \Illuminate\Database\Eloquent\Collection;
use App\Enums\BarberAvailability;
use App\Models\Barber;
use App\Models\Location;
use App\Models\QueueEntry;
use App\Models\Service;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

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
* acceptsAppointments()              - Check if accepting appointments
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

    public function __construct(QueueMqttService $mqttService)
    {
        $this->mqttService = $mqttService;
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

            // Validate walk-in and appointment acceptance
            if (! $this->acceptsWalkIns($data['location_id']) && ($data['type'] ?? 'walk_in') === 'walk_in') {
                throw new \Exception('This location is not currently accepting walk-ins.');
            }

            if (! $this->acceptsAppointments($data['location_id']) && ($data['type'] ?? 'walk_in') === 'appointment') {
                throw new \Exception('This location is not currently accepting appointments.');
            }

            // Extract service IDs for barber assignment
            $serviceIds = [];
            if (isset($data['services']) && is_array($data['services'])) {
                foreach ($data['services'] as $service) {
                    if (is_array($service) && isset($service['id'])) {
                        $serviceIds[] = $service['id'];
                    } elseif (is_numeric($service)) {
                        $serviceIds[] = $service;
                    }
                }
            } elseif (isset($data['service_id'])) {
                $serviceIds[] = $data['service_id'];
            }

            // Handle barber assignment for both scenarios
            $assignedBarberId = $data['barber_id'] ?? null;

            if (! $assignedBarberId) {
                // ANY BARBER SCENARIO: Auto-assign to barber with shortest queue who can perform services
                $assignedBarberId = $this->autoAssignBarber($data['location_id'], ! empty($serviceIds) ? $serviceIds : null);
                
                if (! $assignedBarberId) {
                    throw new \Exception('No available barber found who can perform the selected services.');
                }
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
                        $serviceModel = Service::where('id', $service)->first();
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
                $serviceModel = Service::where('id', $data['service_id'])->first();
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

            // For authenticated users, get customer info from user profile if not provided
            $customerId = $data['customer_id'] ?? null;
            $customerName = $data['customer_name'] ?? null;
            $customerPhone = $data['customer_phone'] ?? null;
            $customerEmail = $data['customer_email'] ?? null;
            
            // If user is authenticated but customer details not provided, use user profile
            if ($customerId && (! $customerName || ! $customerPhone)) {
                $user = User::find($customerId);
                if ($user) {
                    $customerName = $customerName ?? $user->name;
                    $customerPhone = $customerPhone ?? $user->phone;
                    $customerEmail = $customerEmail ?? $user->email;
                }
            }
            
            $queueEntry = QueueEntry::create([
                'location_id' => $data['location_id'],
                'customer_id' => $customerId,
                'barber_id' => $assignedBarberId,
                'services' => $services,
                'customer_name' => $customerName,
                'customer_phone' => $customerPhone,
                'customer_email' => $customerEmail,
                'position' => $position,
                'type' => $data['type'] ?? 'walk_in',
                'status' => 'waiting',
                'scheduled_time' => $data['scheduled_time'] ?? null,
                'customer_notes' => $data['customer_notes'] ?? null,
            ]);

            $estimatedStartTime = $this->calculateEstimatedStartTime($data['location_id'], $position, $assignedBarberId);
            $estimatedEndTime = $estimatedStartTime->copy()->addMinutes($queueEntry->total_duration);

            $queueEntry->update([
                'estimated_start_time' => $estimatedStartTime,
                'estimated_end_time' => $estimatedEndTime,
            ]);

            // Register FCM token if provided
            if (! empty($data['device_token'])) {
                try {
                    $fcmService = app(FcmService::class);
                    $deviceType = $data['device_type'] ?? 'android'; // Default to android if not provided
                    
                    if ($customerId) {
                        // Authenticated user
                        $user = User::find($customerId);
                        if ($user) {
                            $fcmService->registerTokenForRegisteredUser(
                                $user,
                                $data['device_token'],
                                $deviceType,
                                $data['device_id'] ?? null,
                                $data['app_version'] ?? null,
                                $customerPhone
                            );
                        }
                    } else {
                        // Anonymous user
                        $fcmService->registerTokenForAnonymousUser(
                            $data['device_token'],
                            $data['location_id'],
                            $deviceType,
                            $data['device_id'] ?? null,
                            $data['app_version'] ?? null,
                            $customerPhone
                        );
                    }
                } catch (\Exception $e) {
                    // Don't fail queue creation if FCM registration fails
                    Log::warning('Failed to register FCM token during queue entry creation', [
                        'queue_entry_id' => $queueEntry->id,
                        'error' => $e->getMessage(),
                    ]);
                }
            }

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
            // ANY BARBER SCENARIO: Use auto-assign logic (no service filtering needed here as position calculation is independent)
            $assignedBarberId = $this->autoAssignBarber($locationId);

            return $assignedBarberId ? $this->getNextPositionForBarber($locationId, $assignedBarberId) : 1;
        }
    }

    /**
     * Auto-assign barber to customer based on shortest queue strategy.
     * Optionally filters by barbers who can perform the specified services.
     *
     * @param int $locationId
     * @param array|null $serviceIds Optional array of service IDs to filter barbers by
     * @return int|null
     */
    public function autoAssignBarber(int $locationId, ?array $serviceIds = null): ?int
    {
        // Get all barbers at the location
        $eligibleBarbers = Barber::whereHas('user.locations', function ($q) use ($locationId) {
            $q->where('location_id', $locationId);
        })
        ->where('availability', BarberAvailability::AVAILABLE)
        ->with('services:id')
        ->get();

        // Filter barbers by services if service IDs provided
        // Ensure barber has all requested services
        if ($serviceIds && ! empty($serviceIds)) {
            $eligibleBarbers = $eligibleBarbers->filter(function ($barber) use ($serviceIds) {
                $barberServiceIds = $barber->services->pluck('id')->toArray();

                // Check if barber has all requested services
                return count(array_intersect($serviceIds, $barberServiceIds)) === count($serviceIds);
            });
        }

        if ($eligibleBarbers->isEmpty()) {
            return null;
        }

        $eligibleBarberIds = $eligibleBarbers->pluck('id')->toArray();

        // Get barbers with their queue lengths, from eligible barbers only
        $barbersWithQueues = QueueEntry::where('location_id', $locationId)
            ->whereIn('status', ['waiting', 'notified', 'confirmed', 'in_progress'])
            ->whereIn('barber_id', $eligibleBarberIds)
            ->selectRaw('barber_id, COUNT(*) as queue_length')
            ->groupBy('barber_id')
            ->orderBy('queue_length')
            ->get();

        // If barbers with queues exist, return the one with shortest queue
        if ($barbersWithQueues->isNotEmpty()) {
            return $barbersWithQueues->first()->barber_id;
        }

        // If no barbers have queues, get any eligible barber (first one)
        return $eligibleBarbers->first()->id;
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

        // CASE 2: No barber assigned -> use minimum wait across all available barbers
        $entries = QueueEntry::where('location_id', $locationId)
            ->whereIn('status', ['waiting', 'notified', 'confirmed', 'in_progress'])
            ->whereHas('barber', function ($query) use ($locationId) {
                $query->whereHas('user.locations', function ($q) use ($locationId) {
                    $q->where('location_id', $locationId);
                })->where('availability', BarberAvailability::AVAILABLE);
            })
            ->get();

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
        // Single query to get all barber stats at once
        $barberStats = QueueEntry::where('location_id', $locationId)
            ->whereIn('status', ['waiting', 'notified', 'confirmed', 'in_progress'])
            ->whereHas('barber', function ($query) use ($locationId) {
                $query->whereHas('user.locations', function ($q) use ($locationId) {
                    $q->where('location_id', $locationId);
                })->where('availability', BarberAvailability::AVAILABLE);
            })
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

        // Get only barbers with shifts today to ensure we include barbers with no queue
        $today = now()->format('Y-m-d');
        $barberIdsWithShifts = \App\Models\Shift::where('location_id', $locationId)
            ->whereDate('starts_at', $today)
            ->pluck('barber_id')
            ->unique();
            
        $allBarbers = Barber::whereIn('id', $barberIdsWithShifts)
            ->where('availability', BarberAvailability::AVAILABLE)
            ->with('user')
            ->orderBy('id')
            ->get();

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

        // Get available barbers at this location
        $availableBarbers = Barber::whereHas('user', function ($query) use ($location) {
            $query->whereHas('locations', function ($locationQuery) use ($location) {
                $locationQuery->where('location_id', $location->id);
            });
        })
        ->where('availability', BarberAvailability::AVAILABLE)
        ->count();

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
     */
    public function acceptsWalkIns(int $locationId): bool
    {
        $location = Location::findOrFail($locationId);

        return true;

        // return $location->status === 'active' && ! $this->isQueueAtCapacity($locationId) && $location->isCurrentlyOpen();
    }

    /**
     * Check if queue is accepting appointments.
     */
    public function acceptsAppointments(int $locationId): bool
    {
        $location = Location::findOrFail($locationId);

        return $location->status === 'active' && $location->isCurrentlyOpen();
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
    public function callNextQueueEntry(int $locationId, ?int $barberId = null): ?QueueEntry
    {
        $queueEntry = QueueEntry::where('location_id', $locationId)
            ->where('status', 'waiting')
            ->orderBy('position')
            ->first();

        if (! $queueEntry) {
            return null;
        }

        $queueEntry->updateAsNotified();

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
        Log::info("Im in markasCompleted #{$queueEntryId}");
        
        // Notify next customer BEFORE updating positions
        $queueEntryForNotification = QueueEntry::findOrFail($queueEntryId);
        $this->notifyNextCustomerInQueue($queueEntryForNotification);
        
        // Now update the status and positions
        $queueEntry = $this->updateQueueEntryStatus($queueEntryId, 'updateAsCompleted');
        $this->mqttService->handleCustomerLeft($queueEntry, 'completed');
        Log::info("markasCompleted is done #{$queueEntryId}");

        return $queueEntry;
    }

    /**
     * Mark a queue entry as cancelled.
     */
    public function markAsCancelled(int $queueEntryId, string $cancelledBy, ?string $reason = null): QueueEntry
    {
        // Notify next customer BEFORE updating positions
        $queueEntryForNotification = QueueEntry::findOrFail($queueEntryId);
        $this->notifyNextCustomerInQueue($queueEntryForNotification);
        
        // Now update the status and positions
        $queueEntry = $this->updateQueueEntryStatus($queueEntryId, 'updateAsCancelled', true, [$cancelledBy, $reason]);
        $this->mqttService->handleCustomerLeft($queueEntry, 'cancelled');

        return $queueEntry;
    }

    /**
     * Mark customer as no-show.
     */
    public function markAsNoShow(int $queueEntryId): QueueEntry
    {
        // Notify next customer BEFORE updating positions
        $queueEntryForNotification = QueueEntry::findOrFail($queueEntryId);
        $this->notifyNextCustomerInQueue($queueEntryForNotification);
        
        // Now update the status and positions
        $queueEntry = $this->updateQueueEntryStatus($queueEntryId, 'updateAsNoShow');
        $this->mqttService->handleCustomerLeft($queueEntry, 'no_show');

        return $queueEntry;
    }

    /**
     * Mark customer as confirmed.
     */
    public function markAsConfirmed(int $queueEntryId): QueueEntry
    {
        $queueEntry = $this->updateQueueEntryStatus($queueEntryId, 'updateAsConfirmed', false);
        $this->mqttService->handleCustomerStatusChanged($queueEntry, 'confirmed');

        return $queueEntry;
    }

    /**
     * Mark service as in progress.
     */
    public function markAsInProgress(int $queueEntryId): QueueEntry
    {
        // Notify next customer BEFORE updating positions
        $queueEntryForNotification = QueueEntry::findOrFail($queueEntryId);
        $this->notifyNextCustomerInQueue($queueEntryForNotification);
        
        // Now update the status and positions
        $queueEntry = $this->updateQueueEntryStatus($queueEntryId, 'updateAsInProgress', false);
        $this->mqttService->handleCustomerStatusChanged($queueEntry, 'in_progress');

        return $queueEntry;
    }

    /**
     * Mark customer as notified.
     */
    public function markAsNotified(int $queueEntryId): QueueEntry
    {
        $queueEntry = $this->updateQueueEntryStatus($queueEntryId, 'updateAsNotified', false);
        $this->mqttService->handleCustomerStatusChanged($queueEntry, 'notified');

        return $queueEntry;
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
            'is_accepting_appointments' => $this->acceptsAppointments($locationId),
            'is_operating' => $location->isCurrentlyOpen(),
        ];
    }

    /**
     * Get queue entry status.
     */
    public function getQueueEntryStatus(int $queueEntryId): array
    {
        $queueEntry = QueueEntry::with(['location', 'barber.user', 'customer'])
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
            ->with(['barber.user', 'customer']);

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
            ->whereIn('status', ['notified', 'confirmed', 'in_progress'])
            ->with(['customer', 'location'])
            ->orderBy('position')
            ->get();
    }

    /**
     * Get available barbers for a location, optionally filtered by services.
     */
    public function getAvailableBarbers(int $locationId, array $serviceIds = []): Collection
    {
        // Base: barbers linked to location and currently AVAILABLE
        $query = Barber::whereHas('user', function ($query) use ($locationId) {
            $query->whereHas('locations', function ($locationQuery) use ($locationId) {
                $locationQuery->where('location_id', $locationId);
            });
        })
            ->where('availability', BarberAvailability::AVAILABLE);


        return $query->get();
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

    /**
     * Clean up queue entries at the end of the day
     */
    public function cleanupEndOfDayQueue(int $locationId): array
    {
        $results = [
            'total' => 0,
            'completed' => 0,
            'cancelled' => 0,
            'no_show' => 0,
        ];

        // Get all active queue entries for the location
        $activeEntries = QueueEntry::where('location_id', $locationId)
            ->whereIn('status', ['waiting', 'notified', 'confirmed', 'in_progress'])
            ->get();

        foreach ($activeEntries as $entry) {
            // Mark as no-show if they haven't been called yet
            if (in_array($entry->status, ['waiting', 'notified'])) {
                $entry->update([
                    'status' => 'no_show',
                    'actual_end_time' => now(),
                ]);
                $results['no_show']++;
            } else {
                // Mark as cancelled if they were confirmed/in_progress
                $entry->update([
                    'status' => 'cancelled',
                    'cancelled_by' => 'system',
                    'cancellation_reason' => 'End of day cleanup',
                    'cancelled_at' => now(),
                ]);
                $results['cancelled']++;
            }
            
            $results['total']++;
        }

        return $results;
    }

    /**
     * Notify the next customer in queue when someone completes/cancels/no-shows.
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
        }
    }
}
