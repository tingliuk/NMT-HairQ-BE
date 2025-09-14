<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Booking extends Model
{
    use HasFactory;

    protected $fillable = [
        'location_id',
        'customer_id',
        'barber_id',
        'service_id',
        'services',
        'customer_name',
        'customer_phone',
        'customer_email',
        'status',
        'scheduled_start_time',
        'scheduled_end_time',
        'estimated_start_time',
        'estimated_end_time',
        'actual_start_time',
        'actual_end_time',
        'customer_notes',
        'barber_notes',
        'cancelled_by',
        'cancellation_reason',
        'confirmation_sent_at',
        'reminder_sent_at',
        'reminder_status',
    ];

    protected $casts = [
        'services' => 'array',
        'scheduled_start_time' => 'datetime',
        'scheduled_end_time' => 'datetime',
        'estimated_start_time' => 'datetime',
        'estimated_end_time' => 'datetime',
        'actual_start_time' => 'datetime',
        'actual_end_time' => 'datetime',
        'confirmation_sent_at' => 'datetime',
        'reminder_sent_at' => 'datetime',
    ];

    /** Relationships **/
    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function barber(): BelongsTo
    {
        return $this->belongsTo(Barber::class);
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class);
    }

    /** Accessors **/
    public function getTotalDurationAttribute(): int
    {
        if (! $this->services) {
            return 0;
        }

        $total = 0;
        foreach ($this->services as $service) {
            $total += $service['duration_minutes'] ?? 0;
        }

        return $total;
    }

    public function getTotalPriceAttribute(): float
    {
        if (! $this->services) {
            return 0;
        }

        $total = 0;
        foreach ($this->services as $service) {
            $total += $service['price'] ?? 0;
        }

        return $total;
    }

    public function getServiceNamesAttribute(): array
    {
        if (! $this->services) {
            return [];
        }

        return array_map(fn ($service) => $service['name'] ?? 'Unknown Service', $this->services);
    }

    public function getServiceNamesStringAttribute(): string
    {
        return implode(', ', $this->service_names);
    }

    public function getFormattedDurationAttribute(): string
    {
        $hours = floor($this->total_duration / 60);
        $minutes = $this->total_duration % 60;

        if ($hours > 0) {
            return $hours . 'h ' . $minutes . 'm';
        }

        return $minutes . 'm';
    }

    public function getFormattedPriceAttribute(): string
    {
        return '$' . number_format($this->total_price, 2);
    }

    /** Status Helpers **/
    public function isActive(): bool
    {
        return in_array($this->status, ['waiting', 'confirmed', 'in_progress']);
    }

    public function isConfirmed(): bool
    {
        return $this->status === 'confirmed';
    }

    public function isInProgress(): bool
    {
        return $this->status === 'in_progress';
    }

    public function isCompleted(): bool
    {
        return $this->status === 'completed';
    }

    public function isCancelled(): bool
    {
        return $this->status === 'cancelled';
    }

    public function isNoShow(): bool
    {
        return $this->status === 'no_show';
    }

    /** State Changes **/
    public function markAsConfirmed(): bool
    {
        return $this->update([
            'status' => 'confirmed',
        ]);
    }

    public function markAsInProgress(): bool
    {
        return $this->update([
            'status' => 'in_progress',
            'actual_start_time' => now(),
        ]);
    }

    public function markAsCompleted(): bool
    {
        return $this->update([
            'status' => 'completed',
            'actual_end_time' => now(),
        ]);
    }

    public function cancel(string $cancelledBy, ?string $reason = null): bool
    {
        return $this->update([
            'status' => 'cancelled',
            'cancelled_by' => $cancelledBy,
            'cancellation_reason' => $reason,
        ]);
    }

    public function markAsNoShow(): bool
    {
        return $this->update([
            'status' => 'no_show',
            'cancelled_by' => 'system',
            'cancellation_reason' => 'No show',
        ]);
    }
}
