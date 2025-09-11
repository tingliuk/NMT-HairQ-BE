<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FcmDeviceToken extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'location_id',
        'device_token',
        'device_type',
        'app_version',
        'device_id',
        'phone',
        'is_active',
        'last_used_at',
        'expires_at',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'last_used_at' => 'datetime',
        'expires_at' => 'datetime',
    ];

    /**
     * Get the user that owns the device token (for registered users only).
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Scope to get tokens by phone number (for anonymous users).
     */
    public function scopeByPhone($query, $phone)
    {
        return $query->whereNull('user_id')->where('phone', $phone);
    }

    /**
     * Scope to get tokens by device token (for anonymous users).
     */
    public function scopeByDeviceTokenAndId($query, $deviceToken, $deviceId)
    {
        return $query->whereNull('user_id')->where('device_token', $deviceToken)->where('device_id', $deviceId);
    }

    /**
     * Update token as used.
     */
    public function updateAsUsed(): void
    {
        $this->update(['last_used_at' => now()]);
    }

    /**
     * Update token as deactivated.
     */
    public function updateAsDeactivated(): void
    {
        $this->update(['is_active' => false]);
    }

    /**
     * Get active tokens for a specific user (registered users).
     */
    public static function getActiveTokensForUser(int $userId)
    {
        return static::where('user_id', $userId)
            ->where('is_active', true)
            ->get();
    }

    /**
     * Get active tokens by phone number (anonymous users).
     */
    public static function getActiveTokensByPhone(string $phone)
    {
        return static::byPhone($phone)
            ->where('is_active', true)
            ->get();
    }
}
