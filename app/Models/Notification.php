<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Notification extends Model
{
    use HasFactory;

    protected $keyType = 'string';
    public $incrementing = false;

    protected $fillable = [
        'user_id',
        'queue_entry_id',
        'phone',
        'email',
        'device_token',
        'type',
        'title',
        'message',
        'data',
        'sent_at',
        'read_at',
        'failed_at',
        'failure_reason',
        'status',
        'channel',
    ];

    protected $casts = [
        'data' => 'array',
        'sent_at' => 'datetime',
        'read_at' => 'datetime',
        'failed_at' => 'datetime',
    ];

    protected static function boot()
    {
        parent::boot();
        
        static::creating(function ($model) {
            if (empty($model->id)) {
                $model->id = (string) Str::uuid();
            }
        });
    }

    /**
     * Get the user that owns the notification.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the queue entry that owns the notification.
     */
    public function queueEntry(): BelongsTo
    {
        return $this->belongsTo(QueueEntry::class);
    }

    /**
     * Update notification as sent.
     */
    public function updateAsSent(): bool
    {
        return $this->update([
            'status' => 'sent',
            'sent_at' => now(),
        ]);
    }

    /**
     * Update notification as delivered.
     */
    public function updateAsDelivered(): bool
    {
        return $this->update([
            'status' => 'delivered',
        ]);
    }

    /**
     * Update notification as failed.
     */
    public function updateAsFailed(string $reason): bool
    {
        return $this->update([
            'status' => 'failed',
            'failed_at' => now(),
            'failure_reason' => $reason,
        ]);
    }

    /**
     * Update notification as read.
     */
    public function updateAsRead(): bool
    {
        return $this->update([
            'read_at' => now(),
        ]);
    }

    /**
     * Check if notification is read.
     */
    public function isRead(): bool
    {
        return ! is_null($this->read_at);
    }

    /**
     * Check if notification is sent.
     */
    public function isSent(): bool
    {
        return in_array($this->status, ['sent', 'delivered']);
    }

    /**
     * Check if notification failed.
     */
    public function isFailed(): bool
    {
        return $this->status === 'failed';
    }

    /**
     * Get the recipient's contact information.
     */
    public function getRecipientContactAttribute(): array
    {
        $contact = [];

        if ($this->user) {
            $contact['phone'] = $this->user->phone;
            $contact['email'] = $this->user->email;
        } else {
            $contact['phone'] = $this->phone;
            $contact['email'] = $this->email ?? null;
        }

        return $contact;
    }

    /**
     * Scope for unread notifications.
     */
    public function scopeUnread($query)
    {
        return $query->whereNull('read_at');
    }

    /**
     * Scope for sent notifications.
     */
    public function scopeSent($query)
    {
        return $query->whereIn('status', ['sent', 'delivered']);
    }

    /**
     * Scope for failed notifications.
     */
    public function scopeFailed($query)
    {
        return $query->where('status', 'failed');
    }

    /**
     * Scope for pending notifications.
     */
    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }
}
