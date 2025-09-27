<?php

namespace App\Models;

use App\Services\QueueService;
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
     * ✅ FIX: Enhanced fallback logic with better service data handling.
     */
    public function getEstimatedWaitTimeAttribute(): int
    {
        if ($this->status !== 'waiting') {
            return 0;
        }

        // ✅ FIX: Return total_duration if available
        if ($this->total_duration && $this->total_duration > 0) {
            return $this->total_duration;
        }

        // ✅ FIX: Enhanced fallback: Calculate duration from services with multiple format support
        $calculatedDuration = $this->calculateServiceDurationFromServicesEnhanced();
        
        if ($calculatedDuration > 0) {
            return $calculatedDuration;
        }

        // ✅ FIX: Final fallback: Use default service duration
        return $this->getDefaultServiceDuration();
    }

    /**
     * Enhanced service duration calculation with multiple format support.
     */
    private function calculateServiceDurationFromServicesEnhanced(): int
    {
        $totalDuration = 0;
        
        // Handle services field in multiple formats
        $services = $this->services;
        
        // If services is a JSON string, decode it
        if (is_string($services)) {
            $services = json_decode($services, true);
        }
        
        // If services is null or empty, try to get from service_id
        if (empty($services) && $this->service_id) {
            $service = \App\Models\Service::find($this->service_id);
            if ($service) {
                return $service->duration_minutes ?? 30;
            }
        }
        
        if (is_array($services) && !empty($services)) {
            foreach ($services as $service) {
                if (is_array($service) && isset($service['duration_minutes'])) {
                    // Service object format
                    $totalDuration += (int) $service['duration_minutes'];
                } elseif (is_numeric($service)) {
                    // Service ID format - fetch from database
                    $serviceModel = \App\Models\Service::find($service);
                    if ($serviceModel) {
                        $totalDuration += $serviceModel->duration_minutes ?? 0;
                    }
                }
            }
        }
        
        return $totalDuration;
    }

    /**
     * Get default service duration as fallback.
     */
    private function getDefaultServiceDuration(): int
    {
        // Try to get from service_names_string or service_id
        if ($this->service_id) {
            $service = \App\Models\Service::find($this->service_id);
            if ($service) {
                return $service->duration_minutes ?? 30;
            }
        }
        
        // Try to parse from service_names_string
        if ($this->service_names_string) {
            $duration = $this->extractDurationFromServiceNamesString();
            if ($duration > 0) {
                return $duration;
            }
        }
        
        // Default fallback
        return 30;
    }

    /**
     * Extract duration from service_names_string as last resort.
     */
    private function extractDurationFromServiceNamesString(): int
    {
        // This is a fallback method - in practice, we should have proper service data
        // But if all else fails, we can try to match service names to durations
        $serviceNames = explode(',', $this->service_names_string ?? '');
        
        foreach ($serviceNames as $serviceName) {
            $serviceName = trim($serviceName);
            $service = \App\Models\Service::where('name', 'like', "%{$serviceName}%")->first();
            if ($service) {
                return $service->duration_minutes ?? 30;
            }
        }
        
        return 0;
    }

    /**
     * Debug method to investigate service data structure issues.
     */
    public function debugServiceData(): array
    {
        return [
            'entry_id' => $this->id,
            'customer_name' => $this->customer_name,
            'status' => $this->status,
            'total_duration_raw' => $this->total_duration,
            'services_raw' => $this->services,
            'services_type' => gettype($this->services),
            'services_json' => is_string($this->services) ? $this->services : json_encode($this->services),
            'service_id' => $this->service_id,
            'service_names_string' => $this->service_names_string,
            'calculated_from_services' => $this->calculateServiceDurationFromServicesEnhanced(),
            'default_service_duration' => $this->getDefaultServiceDuration(),
            'final_wait_time' => $this->getEstimatedWaitTimeAttribute(),
            'created_at' => $this->created_at,
        ];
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
