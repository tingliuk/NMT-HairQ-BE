<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CustomerPreference extends Model
{
    /** @use HasFactory<\Database\Factories\CustomerPreferenceFactory> */
    use HasFactory;
    protected $fillable = [
        'customer_id',
        'preferred_locations',
        'preferred_barbers',
        'preferred_services',
        'haircut_notes',
        'last_visit',
    ];

    protected $casts = [
        'preferred_locations' => 'array',
        'preferred_barbers' => 'array',
        'preferred_services' => 'array',
        'last_visit' => 'datetime',
    ];

    public function customer()
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }
}
