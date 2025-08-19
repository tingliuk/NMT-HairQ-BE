<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;

class Customer extends User
{
    /** @use HasFactory<\Database\Factories\CustomerFactory> */
    use HasFactory;

    protected $table = 'customer_preferences';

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

    public function scopeCustomers($query)
    {
        return $query->role('customer');
    }


}
