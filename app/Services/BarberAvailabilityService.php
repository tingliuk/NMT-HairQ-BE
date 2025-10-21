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
 * This service determines barber availability dynamically from:
 * - Active shift schedules (schedules table with start/end times)
 * - Barber status (sick leave, off day from availability enum)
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
        if (! $barber) {
            return false;
        }
        
        // Check if they have an active shift at this location and time
        if (! $this->hasActiveShift($barberId, $locationId, $time)) {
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
                BarberAvailability::OFF_DAY->value,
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
        if (! $currentShift) {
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
        if (! $this->isBarberAvailable($barberId, $locationId, $fromTime)) {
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
}
