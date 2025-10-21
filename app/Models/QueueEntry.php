<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class QueueEntry extends Model
{
    use HasFactory;

    protected $fillable = [
        'location_id',
        'customer_id',
        'barber_id',
        'services',
        'customer_name',
        'customer_phone',
        'customer_email',
        'device_token',
        'device_id',
        'position',
        'type',
        'status',
        'scheduled_time',
        'estimated_start_time',
        'estimated_end_time',
        'actual_start_time',
        'actual_end_time',
        'notified_at',
        'confirmed_at',
        'cancelled_at',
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
        'scheduled_time' => 'datetime',
        'estimated_start_time' => 'datetime',
        'estimated_end_time' => 'datetime',
        'actual_start_time' => 'datetime',
        'actual_end_time' => 'datetime',
        'notified_at' => 'datetime',
        'confirmed_at' => 'datetime',
        'cancelled_at' => 'datetime',
        'confirmation_sent_at' => 'datetime',
        'reminder_sent_at' => 'datetime',
    ];

    /**
     * Get the location that owns the entry.
     */
    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    /**
     * Get the customer (if registered).
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    /**
     * Get the service.
     */
    public function service()
    {
        return $this->belongsTo(Service::class);
    }

    /**
     * Calculate total duration from services.
     */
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

    /**
     * Calculate total price from services.
     */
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

    /**
     * Get service names.
     */
    public function getServiceNamesAttribute(): array
    {
        if (! $this->services) {
            return [];
        }

        return array_map(function ($service) {
            return $service['name'] ?? 'Unknown Service';
        }, $this->services);
    }

    /**
     * Get service names as string.
     */
    public function getServiceNamesStringAttribute(): string
    {
        return implode(', ', $this->service_names);
    }

    /**
     * Get the assigned barber.
     */
    public function barber(): BelongsTo
    {
        return $this->belongsTo(Barber::class);
    }

    /**
     * Get notifications for this queue entry.
     */
    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class);
    }

    /**
     * Get the customer's name (from user or stored name).
     */
    public function getCustomerNameAttribute(): string
    {
        return $this->customer ? $this->customer->name : $this->attributes['customer_name'];
    }

    /**
     * Get the customer's phone (from user or stored phone).
     */
    public function getCustomerPhoneAttribute(): string
    {
        return $this->customer ? $this->customer->phone : $this->attributes['customer_phone'];
    }

    /**
     * Get the customer's email (from user or stored email).
     */
    public function getCustomerEmailAttribute(): ?string
    {
        return $this->customer ? $this->customer->email : $this->attributes['customer_email'];
    }

    /**
     * Get estimated wait time in minutes.
     * This is the cumulative wait time based on customers ahead in the same barber's queue.
     */
    public function getEstimatedWaitTimeAttribute(): int
    {
        // Only show wait time for customers who are actually waiting
        if (! in_array($this->status, ['waiting', 'notified', 'confirmed', 'in_progress'])) {
            return 0;
        }

        // Calculate wait time by summing durations of customers ahead in the same barber's queue
        $entriesAhead = QueueEntry::where('location_id', $this->location_id)
            ->where('barber_id', $this->barber_id)
            ->whereIn('status', ['waiting', 'notified', 'confirmed', 'in_progress'])
            ->where('position', '<', $this->position)
            ->get();

        $totalWaitTime = 0;
        foreach ($entriesAhead as $entry) {
            $totalWaitTime += $entry->total_duration; // This will use the accessor method
        }

        return $totalWaitTime;
    }

    /**
     * Get estimated start time.
     */
    public function getEstimatedStartTimeAttribute(): ?Carbon
    {
        if ($this->status === 'waiting') {
            $waitTime = $this->estimated_wait_time;

            return now()->addMinutes($waitTime);
        }

        return null;
    }

    /**
     * Get estimated end time.
     */
    public function getEstimatedEndTimeAttribute(): ?Carbon
    {
        $startTime = $this->estimated_start_time;
        if ($startTime) {
            return $startTime->copy()->addMinutes($this->total_duration);
        }

        return null;
    }

    /**
     * Check if this is a walk-in entry.
     */
    public function isWalkIn(): bool
    {
        return $this->type === 'walk_in';
    }

    /**
     * Check if this is an appointment.
     */
    public function isAppointment(): bool
    {
        return $this->type === 'appointment';
    }

    /**
     * Check if entry is active (waiting, notified, confirmed, in_progress).
     */
    public function isActive(): bool
    {
        return in_array($this->status, ['waiting', 'notified', 'confirmed', 'in_progress']);
    }

    /**
     * Check if entry is completed.
     */
    public function isCompleted(): bool
    {
        return $this->status === 'completed';
    }

    /**
     * Check if entry is cancelled.
     */
    public function isCancelled(): bool
    {
        return $this->status === 'cancelled';
    }

    /**
     * Check if entry is a no-show.
     */
    public function isNoShow(): bool
    {
        return $this->status === 'no_show';
    }

    /**
     * Update as called by barber.
     */
    public function updateAsNotified(): bool
    {
        return $this->update([
            'status' => 'notified',
            'notified_at' => now(),
        ]);
    }

    /**
     * Update as confirmed by customer.
     */
    public function updateAsConfirmed(): bool
    {
        return $this->update([
            'status' => 'confirmed',
            'confirmed_at' => now(),
        ]);
    }

    /**
     * Update as in progress.
     */
    public function updateAsInProgress(): bool
    {
        return $this->update([
            'status' => 'in_progress',
            'actual_start_time' => now(),
        ]);
    }

    /**
     * Update as completed.
     */
    public function updateAsCompleted(): bool
    {
        return $this->update([
            'status' => 'completed',
            'actual_end_time' => now(),
            'barber_id' => null,
        ]);
    }

    public function markAsCompleted(): bool
    {
        return $this->updateAsCompleted();
    }

    // Cancel queue entry
    public function cancel(string $cancelledBy, ?string $reason = null): bool
    {
        return $this->updateAsCancelled($cancelledBy, $reason);
    }

    // Mark as no-show
    public function markAsNoShow(): bool
    {
        return $this->updateAsNoShow();
    }

    // Mark as confirmed
    public function markAsConfirmed(): bool
    {
        return $this->updateAsConfirmed();
    }

    // Mark as in progress
    public function markAsInProgress(): bool
    {
        return $this->updateAsInProgress();
    }

    // Mark as notified
    public function markAsNotified(): bool
    {
        return $this->updateAsNotified();
    }

    /**
     * Update as cancelled.
     */
    public function updateAsCancelled(string $cancelledBy, ?string $reason = null): bool
    {
        return $this->update([
            'status' => 'cancelled',
            'cancelled_at' => now(),
            'cancelled_by' => $cancelledBy,
            'cancellation_reason' => $reason,
            'barber_id' => null,
        ]);
    }

    /**
     * Update as no-show.
     */
    public function updateAsNoShow(): bool
    {
        return $this->update([
            'status' => 'no_show',
            'cancelled_at' => now(),
            'cancelled_by' => 'system',
            'cancellation_reason' => 'No show',
            'barber_id' => null,
        ]);
    }

    /**
     * Get formatted duration.
     */
    public function getFormattedDurationAttribute(): string
    {
        $hours = floor($this->total_duration / 60);
        $minutes = $this->total_duration % 60;

        if ($hours > 0) {
            return $hours . 'h ' . $minutes . 'm';
        }

        return $minutes . 'm';
    }

    /**
     * Get formatted price.
     */
    public function getFormattedPriceAttribute(): string
    {
        return '$' . number_format($this->total_price, 2);
    }

    /**
     * Get FCM device tokens for this queue entry.
     */
    public function getFcmTokens()
    {
        if ($this->customer_id) {
            // Registered user - get tokens by user ID
            return FcmDeviceToken::where('user_id', $this->customer_id)->get();
        } else {
            // Anonymous user - get tokens by device info or phone
            if ($this->device_token) {
                return FcmDeviceToken::byDeviceTokenAndId($this->device_token, $this->device_id)->get();
            } else {
                // Fallback to phone number
                return FcmDeviceToken::byPhone($this->customer_phone)->get();
            }
        }
    }

    /**
     * Get active FCM device tokens for this queue entry.
     */
    public function getActiveFcmTokens()
    {
        return $this->getFcmTokens()->where('is_active', true);
    }
}
