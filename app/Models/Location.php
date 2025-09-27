<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Location extends Model
{
    /** @use HasFactory<\Database\Factories\LocationFactory> */
    use HasFactory;

    protected $fillable = [
        'name',
        'address',
        'phone',
        'email',
        'opening_hours',
        'status',
    ];

    protected $casts = [
        'opening_hours' => 'array',
    ];

    public function getBarbersCountAttribute()
    {
        return $this->barbers()->count();
    }

    public function users()
    {
        return $this->belongsToMany(User::class);
    }

    public function barbers()
    {
        return $this->users()->whereHas('roles', function ($query) {
            $query->where('name', 'barber');
        });
    }

    public function customers()
    {
        return $this->users()->whereHas('roles', function ($query) {
            $query->where('name', 'customer');
        });
    }

    public function admins()
    {
        return $this->users()->whereHas('roles', function ($query) {
            $query->whereIn('name', ['admin', 'super admin']);
        });
    }

    /**
     * Get the services this location offers.
     */
    public function services(): BelongsToMany
    {
        return $this->belongsToMany(Service::class, 'location_service');
    }

    /**
     * Get the queue entries for this location.
     */
    public function queueEntries()
    {
        return $this->hasMany(QueueEntry::class);
    }

    /**
     * Get active queue entries (waiting, notified, confirmed, in_progress).
     */
    public function activeQueueEntries()
    {
        return $this->queueEntries()->whereIn('status', ['waiting', 'notified', 'confirmed', 'in_progress']);
    }

    /**
     * Get waiting queue entries.
     */
    public function waitingQueueEntries()
    {
        return $this->queueEntries()->where('status', 'waiting')->orderBy('position');
    }

    /**
     * Get current estimated wait time with a given position or all entries.
     */
    public function getCurrentEstimatedWaitTime(?int $position = null): int
    {
        $query = QueueEntry::where('location_id', $this->id)
            ->whereNotIn('status', ['completed', 'cancelled', 'no_show'])
            ->whereDate('created_at', '=', now()->toDateString());
        
        // If position is given, get entries ahead of that position
        if ($position !== null) {
            $query->where('position', '<', $position);
        }
        
        $queueEntries = $query->get();
        
        $totalEstimatedWaitTime = 0;

        if (! $queueEntries->isEmpty()) {
            foreach ($queueEntries as $entry) {
                $totalEstimatedWaitTime += $entry->total_duration;
            }
        }

        return $totalEstimatedWaitTime;
    }

    /**
     * Get past average service time in a given number of days.
     */
    public function getRecentAverageServiceTime(int $days): int
    {
        $recentServices = QueueEntry::where('location_id', $this->id)
            ->where('status', 'completed')
            ->where('updated_at', '>=', now()->subDays($days))
            ->get()
            ->pluck('total_duration')
            ->toArray();

        if (empty($recentServices)) {
            return 0;
        }

        return (int) round(array_sum($recentServices) / count($recentServices));
    }

    /**
     * Get closing time for today as Carbon instance
     */
    public function getClosingTimeForToday(): ?Carbon
    {
        $dayOfWeek = Carbon::now()->format('l');
        
        // Ensure opening_hours is an array, not an Optional object
        $openingHours = $this->opening_hours;
        if (! is_array($openingHours)) {
            return null;
        }
        
        $hours = $openingHours[$dayOfWeek] ?? null;
        $closeTime = $hours['close'] ?? null;

        if (! $closeTime) {
            return null;
        }

        try {
            return Carbon::createFromFormat('H:i', $closeTime);
        } catch (\Exception $e) {
            return null;
        }
    }

    /**
     * Get opening hours for a specific day
     */
    public function getDayHours($day)
    {
        // Ensure opening_hours is an array, not an Optional object
        $openingHours = $this->opening_hours;
        if (! is_array($openingHours)) {
            return 'Not set';
        }
        
        $hours = $openingHours[$day] ?? null;
        $openTime = $hours['open'] ?? null;
        $closeTime = $hours['close'] ?? null;

        if (! $hours || ! $closeTime) {
            return 'Closed';
        }

        if ($openTime && $closeTime) {
            return $openTime . ' - ' . $closeTime;
        }

        return 'Not set';
    }

    /**
     * Get all opening hours as an array
     */
    public function getAllOpeningHours()
    {
        return collect(['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'])
            ->mapWithKeys(fn ($day) => [$day => $this->getDayHours($day)])
            ->toArray();
    }

    /**
     * Check if location is currently open based on opening hours
     */
    public function isCurrentlyOpen()
    {
        // First check if location is active
        if ($this->status !== 'active') {
            return false;
        }

        $dayOfWeek = Carbon::now()->format('l');
        
        // Ensure opening_hours is an array, not an Optional object
        $openingHours = $this->opening_hours;
        if (! is_array($openingHours)) {
            return false;
        }
        
        $hours = $openingHours[$dayOfWeek] ?? null;

        $openTime = $hours['open'] ?? null;
        $closeTime = $hours['close'] ?? null;

        if (! $hours || ! $closeTime) {
            return false;
        }

        if ($openTime && $closeTime) {
            try {
                return now()->between($openTime, $closeTime);
            } catch (\Exception $e) {
                return false;
            }
        }

        return false;
    }

    /**
     * Get business status description
     */
    public function getStatusDescription()
    {
        return match($this->status) {
            'active' => 'Business is operational',
            'inactive' => 'Business is temporarily closed',
            'maintenance' => 'Business is under maintenance',
            default => 'Unknown'
        };
    }

    /**
     * Get default opening hours
     */
    public static function getDefaultOpeningHours()
    {
        return [
            'Monday' => ['open' => '09:00', 'close' => '18:00', 'closed' => false],
            'Tuesday' => ['open' => '09:00', 'close' => '18:00', 'closed' => false],
            'Wednesday' => ['open' => '09:00', 'close' => '18:00', 'closed' => false],
            'Thursday' => ['open' => '09:00', 'close' => '18:00', 'closed' => false],
            'Friday' => ['open' => '09:00', 'close' => '18:00', 'closed' => false],
            'Saturday' => ['open' => '10:00', 'close' => '16:00', 'closed' => false],
            'Sunday' => ['open' => null, 'close' => null, 'closed' => true],
        ];
    }

    /**
     * Get business status class
     */
    public function getStatusClass()
    {
        return match($this->status) {
            'active' => 'bg-green-100 text-green-800',
            'maintenance' => 'bg-yellow-100 text-yellow-800',
            'inactive' => 'bg-red-100 text-red-800',
            default => 'bg-gray-100 text-gray-800'
        };
    }

    /**
     * Get business open status class
     */
    public function getOpenClass()
    {
        return match($this->isCurrentlyOpen()) {
            true => 'bg-blue-100 text-blue-800',
            false => 'bg-gray-100 text-gray-800',
        };
    }

    /**
     * Get current wait time (for future implementation)
     */
    public function getCurrentWaitTime()
    {
        return $this->getCurrentEstimatedWaitTime();
    }

    /**
     * Get today's customer count (for future implementation)
     */
    public function getTodayCustomerCount()
    {
        return $this->queueEntries()->whereDate('created_at', now()->toDateString())->count();
    }
}
