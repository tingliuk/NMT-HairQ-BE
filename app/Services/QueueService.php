<?php

namespace App\Services;

use App\Models\QueueEntry;
use App\Models\Location;
use App\Models\Service;
use App\Models\Barber;
use App\Events\PositionChanged;
use App\Orchestrators\QueueEventOrchestrator;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use \Illuminate\Database\Eloquent\Collection;
use App\Enums\BarberAvailability;

/** 
*--------------------------------------------------------------------------
* QUEUE SERVICE METHODS DOCUMENTATION
*--------------------------------------------------------------------------
*
* 1: Queue Entry MANAGEMENT
* ==============================
* addQueueEntry()              - Add new queue entry to queue
* getQueueEntryStatus()      - Get customer's queue status
* getQueueStatusByLocation() - Get overall queue status for location
*
* 2: POSITION & WAIT TIME CALCULATIONS
* =============================================
* getNextAvailablePosition() - Get next available position number
* calculateWaitTimeForPosition() - Calculate wait time for specific position
* calculateEstimatedStartTime()  - Calculate when customer will be called
* updateQueuePositions()     - Reorder positions after changes
*
* 3: QUEUE CAPACITY & STATUS
* ==================================
* calculateMaxCapacity()     - Calculate dynamic max capacity
* isQueueAtCapacity()        - Check if queue is full
* getCurrentQueueLength()    - Get current number of customers
* acceptsWalkIns()           - Check if accepting walk-ins
* acceptsAppointments()      - Check if accepting appointments
* getNextQueueEntry()        - Get next customer to call
*
* 4: Queue Entry STATUS UPDATES
* ==================================
* callNextQueueEntry()       - Call next queue entry in queue
* markAsCompleted()          - Mark queue entry as completed
* markAsCancelled()          - Mark queue entry as cancelled
* markAsNoShow()             - Mark queue entry as no-show
* markAsConfirmed()          - Mark queue entry as confirmed
* markAsInProgress()         - Mark queue entry as in progress
* markAsCalled()             - Mark queue entry as called
*
* 5: BARBER MANAGEMENT
* ============================
* assignBarber()             - Assign barber to queue entry
*
* 6: UTILITY METHODS
* ==========================
* getAverageServiceTime()    - Get average service time for location
* updateQueueEntryStatus()   - Private helper for status updates
*
*/
class QueueService
{
    protected QueueEventOrchestrator $orchestrator;

    public function __construct(QueueEventOrchestrator $orchestrator)
    {
        $this->orchestrator = $orchestrator;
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
            
            if (!$this->acceptsWalkIns($data['location_id']) && ($data['type'] ?? 'walk_in') === 'walk_in') {
                throw new \Exception('This location is not currently accepting walk-ins.');
            }
            
            if (!$this->acceptsAppointments($data['location_id']) && ($data['type'] ?? 'walk_in') === 'appointment') {
                throw new \Exception('This location is not currently accepting appointments.');
            }

            $position = $this->getNextAvailablePosition($data['location_id']);

            $queueEntry = QueueEntry::create([
                'location_id' => $data['location_id'],
                'customer_id' => $data['customer_id'] ?? null,
                'barber_id' => $data['barber_id'] ?? null,
                'services' => $data['services'],
                'customer_name' => $data['customer_name'],
                'customer_phone' => $data['customer_phone'],
                'customer_email' => $data['customer_email'] ?? null,
                'position' => $position,
                'type' => $data['type'] ?? 'walk_in',
                'status' => 'waiting',
                'scheduled_time' => $data['scheduled_time'] ?? null,
                'customer_notes' => $data['customer_notes'] ?? null,
            ]);

            $estimatedStartTime = $this->calculateEstimatedStartTime($data['location_id'], $position);
            $estimatedEndTime = $estimatedStartTime->copy()->addMinutes($queueEntry->total_duration);

            $queueEntry->update([
                'estimated_start_time' => $estimatedStartTime,
                'estimated_end_time' => $estimatedEndTime,
            ]);

            // Trigger customer added event
            $this->orchestrator->handleCustomerAdded($queueEntry);

            return $queueEntry;
        });
    }

    /**
     * Get the next available position in queue for a location.
     */
    public function getNextAvailablePosition(int $locationId): int
    {
        $lastEntry = QueueEntry::where('location_id', $locationId)
            ->whereIn('status', ['waiting', 'notified', 'confirmed', 'in_progress'])
            ->orderBy('position', 'desc')
            ->first();

        return $lastEntry ? $lastEntry->position + 1 : 1;
    }

    /**
     * Calculate estimated start time for a position.
     */
    public function calculateEstimatedStartTime(int $locationId, int $position): Carbon
    {
        $totalWaitTime = $this->calculateWaitTimeForPosition($locationId, $position);
        return now()->addMinutes($totalWaitTime);
    }

    /**
     * Calculate wait time in minutes for a specific position.
     */
    private function calculateWaitTimeForPosition(int $locationId, int $position): int
    {
        $entriesAhead = QueueEntry::where('location_id', $locationId)
            ->whereIn('status', ['waiting', 'notified', 'confirmed', 'in_progress'])
            ->where('position', '<', $position)
            ->orderBy('position')
            ->get();

        $totalWaitTime = 0;
        foreach ($entriesAhead as $entry) {
            $totalWaitTime += $entry->total_duration;
        }

        return $totalWaitTime;
    }

    /**
     * Calculate dynamic max capacity based on barbers, current wait time and closing time.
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

        // Get current time and closing time
        $now = now();
        $closingTime = $location->getClosingTimeForToday();
        
        if (!$closingTime || $now >= $closingTime) {
            return 0; 
        }

        $remainingMinutes = $now->diffInMinutes($closingTime);
        
        $avgServiceTime = $this->getAverageServiceTime($locationId);
        
        return (int) floor(($remainingMinutes / $avgServiceTime) * $availableBarbers);
    }

    /**
     * Get average service time for a location.
     */
    private function getAverageServiceTime(int $locationId): int
    {
        $location = Location::find($locationId);
        return $location ? $location->getRecentAverageServiceTime(7) : 0;
    }

    /**
     * Check if queue is at capacity.
     */
    public function isQueueAtCapacity(int $locationId): bool
    {
        $location = Location::findOrFail($locationId);
        
        if (!$location->isCurrentlyOpen() || $this->calculateMaxCapacity($locationId) === 0) {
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
        return $location->status === 'active' && !$this->isQueueAtCapacity($locationId) && $location->isCurrentlyOpen();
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
        $entries = QueueEntry::where('location_id', $locationId)
            ->whereIn('status', ['waiting', 'notified', 'confirmed', 'in_progress'])
            ->orderBy('position')
            ->get();

        foreach ($entries as $index => $entry) {
            $newPosition = $index + 1;
            if ($entry->position !== $newPosition) {
                $oldPosition = $entry->position;
                $entry->update(['position' => $newPosition]);
                
                // Recalculate estimated times
                $estimatedStartTime = $this->calculateEstimatedStartTime($locationId, $newPosition);
                $estimatedEndTime = $estimatedStartTime->copy()->addMinutes($entry->total_duration);
                
                $entry->update([
                    'estimated_start_time' => $estimatedStartTime,
                    'estimated_end_time' => $estimatedEndTime,
                ]);

                // Trigger position changed event
                $this->orchestrator->handlePositionChanged($entry, $oldPosition, $newPosition);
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

        if (!$queueEntry) {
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
        $queueEntry = $this->updateQueueEntryStatus($queueEntryId, 'markAsCompleted');
        $this->orchestrator->handleCustomerCompleted($queueEntry);
        return $queueEntry;
    }

    /**
     * Mark a queue entry as cancelled.
     */
    public function markAsCancelled(int $queueEntryId, string $cancelledBy, ?string $reason = null): QueueEntry
    {
        $queueEntry = $this->updateQueueEntryStatus($queueEntryId, 'cancel', true, [$cancelledBy, $reason]);
        $this->orchestrator->handleCustomerCancelled($queueEntry, $cancelledBy, $reason);
        return $queueEntry;
    }

    /**
     * Mark customer as no-show.
     */
    public function markAsNoShow(int $queueEntryId): QueueEntry
    {
        $queueEntry = $this->updateQueueEntryStatus($queueEntryId, 'markAsNoShow');
        $this->orchestrator->handleCustomerNoShow($queueEntry);
        return $queueEntry;
    }

    /**
     * Mark customer as confirmed.
     */
    public function markAsConfirmed(int $queueEntryId): QueueEntry
    {
        $queueEntry = $this->updateQueueEntryStatus($queueEntryId, 'markAsConfirmed', false);
        $this->orchestrator->handleCustomerConfirmed($queueEntry);
        return $queueEntry;
    }

    /**
     * Mark service as in progress.
     */
    public function markAsInProgress(int $queueEntryId): QueueEntry
    {
        $queueEntry = $this->updateQueueEntryStatus($queueEntryId, 'markAsInProgress', false);
        $this->orchestrator->handleCustomerInProgress($queueEntry);
        return $queueEntry;
    }

    /**
     * Mark customer as called (without calling next).
     */
    public function markAsNotified(int $queueEntryId): QueueEntry
    {
        $queueEntry = $this->updateQueueEntryStatus($queueEntryId, 'markAsNotified', false);
        $this->orchestrator->handleCustomerNotified($queueEntry);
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
        
        // Trigger barber availability changed event
        $this->orchestrator->handleBarberAvailabilityChanged($barber, $oldAvailability, $newAvailability);
        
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
            'is_operating' => $location->isCurrentlyOpen()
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
            ->whereIn('status', ['notified', 'confirmed', 'in_progress'])
            ->with(['service', 'customer', 'location'])
            ->orderBy('position')
            ->get();
    }
}
