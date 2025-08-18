<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Barber extends Model
{
    /** @use HasFactory<\Database\Factories\BarberFactory> */
    use HasFactory;

    protected $casts = [
        'specialties' => 'array',
        'date_started' => 'date',
    ];

    protected $fillable = [
        'user_id',
        'title_id',
        'availability',
    ];

    // Compute years of experience for barbers.
    protected function experienceYears(): Attribute
    {
        return Attribute::make(
            get: fn ($value, array $attributes) => now()->diff($attributes['date_started'])->y
        );
    }

    // Map availability status colors.
    protected function availabilityColor(): Attribute
    {
        return Attribute::make(
            get: function ($value, array $attributes) {
                $availability = $attributes['availability'];
                $availability_color = 'text-green-600';

                if ($availability == 'Sick Leave') {
                    $availability_color = 'text-lemon';
                } elseif ($availability == 'Off Day') {
                    $availability_color = 'text-blueberry';
                } elseif ($availability == 'Busy') {
                    $availability_color = 'text-red-500';
                }

                return $availability_color;
            }
        );
    }

    // Append to model.
    protected $appends = ['experience_years', 'availability_color'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the services this barber can perform.
     */
    public function services()
    {
        return $this->belongsToMany(Service::class, 'barber_service');
    }

    public function title()
    {
        return $this->belongsTo(Title::class);
    }

    /**
     * Get the services this barber can perform.
     */
    public function services()
    {
        return $this->belongsToMany(Service::class, 'barber_service');
    }
}
