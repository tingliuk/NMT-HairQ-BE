<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory;
    use Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'phone',
        'role',
        'status',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'status' => 'boolean',
        ];
    }

    public function locations()
    {
        return $this->belongsToMany(Location::class);
    }

    public function barber()
    {
        return $this->hasOne(Barber::class);
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === 'super admin';
    }

    public function isAdmin(): bool
    {
        return in_array($this->role, ['admin', 'super admin']);
    }

    public function isBarber(): bool
    {
        return $this->role === 'barber';
    }

    public function isClient(): bool
    {
        return $this->role === 'client';
    }


    public function isActive(): bool
    {
        return $this->status;
    }
}
