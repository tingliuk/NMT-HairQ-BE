<?php

namespace App\Services;

use App\Enums\BarberAvailability;
use App\Models\Barber;
use App\Models\Shift;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;

/**
 * Service for managing barber availability based on shift schedules
 * 
 * This service bridges the gap between:
 * - The shift system (schedules table with start/end times)
 * - The queue system (barbers.availability enum)
 */
class BarberAvailabilityService
{
    /**
     * Check if a barber is available for queue assignment at a specific time
     */
    public function isBarberAvailable(int $barberId, int $locationId, ?Carbon $time = null): bool
    {
        $time = $time ?? now();
        
        // Check if barber exists
        $barber = Barber::find($barberId);
        if (!$barber) {
            return false;
        }
        
        // Check if they have an active shift at this location and time
        if (!$this->hasActiveShift($barberId, $locationId, $time)) {
            return false;
        }
        
        // Check availability enum - barber should not be on sick leave or off day
        if ($barber->availability === BarberAvailability::SICK_LEAVE || 
            $barber->availability === BarberAvailability::OFF_DAY) {
            return false;
        }
        
        return true;
    }
    
    /**
     * Get all barbers available for queue assignment at a specific time
     */
    public function getAvailableBarbers(int $locationId, ?Carbon $time = null): Collection
    {
        $time = $time ?? now();
        
        // Get barbers linked to location (excluding sick leave and off day)
        $barbers = Barber::whereNotIn('availability', [
                BarberAvailability::SICK_LEAVE->value, 
                BarberAvailability::OFF_DAY->value
            ])
            ->whereHas('user.locations', function ($q) use ($locationId) {
                $q->where('locations.id', $locationId);
            })
            ->with('user')
            ->get();
        
        // Filter by active shifts
        return $barbers->filter(function ($barber) use ($locationId, $time) {
            return $this->hasActiveShift($barber->id, $locationId, $time);
        });
    }
    
    /**
     * Check if a barber has an active shift at a specific location and time
     */
    public function hasActiveShift(int $barberId, int $locationId, Carbon $time): bool
    {
        $shift = Shift::query()
            ->where('barber_id', $barberId)
            ->where('location_id', $locationId)
            ->where('status', 'scheduled') // Only active shifts
            ->where('starts_at', '<=', $time->toDateTimeString())
            ->where('ends_at', '>', $time->toDateTimeString())
            ->first();
            
        return $shift !== null;
    }
    
    /**
     * Get barber's current shift if they have one
     */
    public function getCurrentShift(int $barberId, int $locationId, ?Carbon $time = null): ?Shift
    {
        $time = $time ?? now();
        
        return Shift::query()
            ->where('barber_id', $barberId)
            ->where('location_id', $locationId)
            ->where('status', 'scheduled')
            ->where('starts_at', '<=', $time->toDateTimeString())
            ->where('ends_at', '>', $time->toDateTimeString())
            ->with('breaks')
            ->first();
    }
    
    /**
     * Get barber's shift schedule for a specific day
     */
    public function getBarberShiftsForDay(int $barberId, int $locationId, Carbon $day): Collection
    {
        $dayStart = $day->copy()->startOfDay();
        $dayEnd = $day->copy()->endOfDay();
        
        return Shift::query()
            ->where('barber_id', $barberId)
            ->where('location_id', $locationId)
            ->where('status', 'scheduled')
            ->where('starts_at', '<=', $dayEnd->toDateTimeString())
            ->where('ends_at', '>=', $dayStart->toDateTimeString())
            ->with('breaks')
            ->orderBy('starts_at')
            ->get();
    }
    
    /**
     * Check if a barber is on break at a specific time
     */
    public function isOnBreak(int $barberId, int $locationId, ?Carbon $time = null): bool
    {
        $time = $time ?? now();
        
        $currentShift = $this->getCurrentShift($barberId, $locationId, $time);
        if (!$currentShift) {
            return false;
        }
        
        return $currentShift->breaks->contains(function ($break) use ($time) {
            return $break->starts_at <= $time && $break->ends_at > $time;
        });
    }
    
    /**
     * Get the next available time for a barber (considering breaks)
     */
    public function getNextAvailableTime(int $barberId, int $locationId, ?Carbon $fromTime = null): ?Carbon
    {
        $fromTime = $fromTime ?? now();
        
        // If barber is not available right now, check when they will be
        if (!$this->isBarberAvailable($barberId, $locationId, $fromTime)) {
            // Check if they have a shift starting later today
            $nextShift = Shift::query()
                ->where('barber_id', $barberId)
                ->where('location_id', $locationId)
                ->where('status', 'scheduled')
                ->where('starts_at', '>', $fromTime->toDateTimeString())
                ->orderBy('starts_at')
                ->first();
                
            return $nextShift ? Carbon::parse($nextShift->starts_at) : null;
        }
        
        // If available now, check for breaks
        $currentShift = $this->getCurrentShift($barberId, $locationId, $fromTime);
        if ($currentShift) {
            $nextBreak = $currentShift->breaks
                ->where('starts_at', '>', $fromTime)
                ->sortBy('starts_at')
                ->first();
                
            if ($nextBreak) {
                return Carbon::parse($nextBreak->starts_at);
            }
        }
        
        return $fromTime; // Available now
    }
    
    /**
     * Sync barber availability status based on their current shift status
     * This method can be called periodically to keep availability in sync
     */
    public function syncAvailabilityFromShifts(): int
    {
        $syncedCount = 0;
        $now = now();
        
        // Get all barbers
        $barbers = Barber::with('user.locations')->get();
        
        foreach ($barbers as $barber) {
            foreach ($barber->user->locations as $location) {
                $hasActiveShift = $this->hasActiveShift($barber->id, $location->id, $now);
                $isOnBreak = $this->isOnBreak($barber->id, $location->id, $now);
                
                // Determine availability based on shift status
                $newAvailability = match (true) {
                    $isOnBreak => BarberAvailability::BUSY,
                    $hasActiveShift => BarberAvailability::AVAILABLE,
                    default => $barber->availability // Keep current status if no shift logic applies
                };
                
                // Update if changed
                if ($barber->availability !== $newAvailability) {
                    $barber->update(['availability' => $newAvailability]);
                    $syncedCount++;
                }
            }
        }
        
        return $syncedCount;
    }
    
    /**
     * Get barber availability summary for a location and time range
     */
    public function getAvailabilitySummary(int $locationId, Carbon $from, Carbon $to): array
    {
        $barbers = Barber::whereHas('user.locations', function ($q) use ($locationId) {
            $q->where('locations.id', $locationId);
        })->with('user')->get();
        
        $summary = [];
        
        foreach ($barbers as $barber) {
            $shifts = $this->getBarberShiftsForDay($barber->id, $locationId, $from);
            
            $summary[] = [
                'barber_id' => $barber->id,
                'barber_name' => $barber->user->name,
                'availability_enum' => $barber->availability,
                'has_shift' => $shifts->isNotEmpty(),
                'shifts' => $shifts->map(function ($shift) {
                    return [
                        'starts_at' => $shift->starts_at,
                        'ends_at' => $shift->ends_at,
                        'breaks' => $shift->breaks->map(function ($break) {
                            return [
                                'starts_at' => $break->starts_at,
                                'ends_at' => $break->ends_at,
                                'type' => $break->type,
                            ];
                        }),
                    ];
                }),
                'is_available_now' => $this->isBarberAvailable($barber->id, $locationId),
            ];
        }
        
        return $summary;
    }
}
