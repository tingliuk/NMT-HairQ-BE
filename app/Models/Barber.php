<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Barber extends Model
{
    /** @use HasFactory<\Database\Factories\BarberFactory> */
    use HasFactory;
    
    protected $casts = [
        'specialties' => 'array',
    ];

    protected $fillable = [
        'user_id',
        'experience_years',
        'specialties',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function locations()
    {
        return $this->belongsToMany(Location::class);
    }

    /**
     * Get the services this barber can perform.
     */
    public function services()
    {
        return $this->belongsToMany(Service::class, 'barber_service');
    }
}
