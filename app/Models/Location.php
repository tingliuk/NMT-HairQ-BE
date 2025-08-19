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
     * Get formatted opening hours for a specific day
     */
    public function getDayHours($day)
    {
        $day = strtolower($day);
        $hours = $this->opening_hours[$day] ?? null;

        if (! $hours || ($hours['closed'] ?? false)) {
            return 'Closed';
        }

        if (isset($hours['open']) && isset($hours['close'])) {
            return $this->formatTime($hours['open']) . ' - ' . $this->formatTime($hours['close']);
        }

        return 'Not set';
    }

    /**
     * Get all opening hours as an array
     */
    public function getAllOpeningHours()
    {
        return collect(['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'])
            ->mapWithKeys(fn ($day) => [ucfirst($day) => $this->getDayHours($day)])
            ->toArray();
    }

    /**
     * Format time for display
     */
    private function formatTime($time)
    {
        if (! $time) {
            return '';
        }
        
        return Carbon::createFromFormat('H:i', $time)->format('H:i');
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

        $now = Carbon::now();
        $dayOfWeek = strtolower($now->format('l'));
        
        $hours = $this->opening_hours[$dayOfWeek] ?? null;

        if (! $hours || ($hours['closed'] ?? false)) {
            return false;
        }

        if (isset($hours['open']) && isset($hours['close'])) {
            $openTime = Carbon::createFromFormat('H:i', $hours['open']);
            $closeTime = Carbon::createFromFormat('H:i', $hours['close']);
            
            return $now->between($openTime, $closeTime);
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
            'monday' => ['open' => '09:00', 'close' => '18:00', 'closed' => false],
            'tuesday' => ['open' => '09:00', 'close' => '18:00', 'closed' => false],
            'wednesday' => ['open' => '09:00', 'close' => '18:00', 'closed' => false],
            'thursday' => ['open' => '09:00', 'close' => '18:00', 'closed' => false],
            'friday' => ['open' => '09:00', 'close' => '18:00', 'closed' => false],
            'saturday' => ['open' => '10:00', 'close' => '16:00', 'closed' => false],
            'sunday' => ['open' => null, 'close' => null, 'closed' => true],
        ];
    }

    /**
     * Get current wait time (for future implementation)
     */
    public function getCurrentWaitTime()
    {
        return 0;
    }

    /**
     * Get today's customer count (for future implementation)
     */
    public function getTodayCustomerCount()
    {
        return 0;
    }
}
