<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Customer extends Model
{
    /** @use HasFactory<\Database\Factories\CustomerFactory> */
    use HasFactory;

    protected $fillable = [
        'user_id',
        'preferred_locations',
        'preferred_barbers',
        'preferred_services',
        'haircut_notes',
        'fcm_token',
    ];

    protected $casts = [
        'preferred_locations' => 'array',
        'preferred_barbers' => 'array',
        'preferred_services' => 'array',
    ];

    public function scopeSearch($query, $term)
    {
        if (! $term) {
            return $query;
        }

        return $query->whereHas(
            'user',
            fn ($q) =>
        $q->where('name', 'like', "%{$term}%")
            ->orWhere('email', 'like', "%{$term}%")
            ->orWhere('phone', 'like', "{$term}%")
        );
    }

    public function scopeStatus($query, $status)
    {
        if (is_null($status)) {
            return $query;
        }

        return $query->whereHas('user', fn ($q) => $q->where('status', $status));
    }

    public function scopeMemberYears($query, $years)
    {
        // Calculate the cutoff date: X years ago from today
        $cutoffDate = now()->subYears($years);

        // Return users created before or on that cutoff date
        return $query->whereHas('user', function ($q) use ($cutoffDate) {
            $q->where('created_at', '<=', $cutoffDate);
        });
    }

    public function scopePreferredLocation($query, $location)
    {
        if (! $location) {
            return $query;
        }

        return $query->whereJsonContains('preferred_locations', (int)$location);
    }

    public function preferredLocationsList()
    {
        return collect($this->preferred_locations ?? []);
    }

    public function preferredBarbersList()
    {
        return collect($this->preferred_barbers ?? []);
    }

    public function preferredServicesList()
    {
        return collect($this->preferred_services ?? []);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function queueEntries(): HasMany
    {
        return $this->hasMany(QueueEntry::class);
    }
}
