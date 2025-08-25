<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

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
    ];

    protected $casts = [
        'preferred_locations' => 'array',
        'preferred_barbers' => 'array',
        'preferred_services' => 'array',
    ];

    public function user()
    {
        return $this->hasOne(User::class);
    }
}
