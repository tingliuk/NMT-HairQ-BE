<?php

namespace App\Models;

use App\Enums\BarberAvailability;
use App\Enums\BarberTitles;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Barber extends Model
{
    /** @use HasFactory<\Database\Factories\BarberFactory> */
    use HasFactory;

    protected $casts = [
        'barber_since' => 'date',
        'title' => BarberTitles::class,
        'availability' => BarberAvailability::class,
    ];

    protected $fillable = [
        'user_id',
        'title',
        'availability',
        'barber_since',
    ];

    /**
     * Get the queue entries for this barber.
     */
    public function queueEntries()
    {
        return $this->hasMany(QueueEntry::class);
    }

    // Compute years of experience for barbers.
    protected function experienceYears(): Attribute
    {
        return Attribute::make(
            get: fn ($value, array $attributes) => now()->diff($attributes['barber_since'])->y
        );
    }

    // Map availability status colors.
    protected function availabilityColor(): Attribute
    {
        return Attribute::make(
            get: function ($value, array $attributes) {
                $availability = $attributes['availability'];
                $availability_color = 'text-green-600';

                if ($availability == BarberAvailability::SICK_LEAVE->value) {
                    $availability_color = 'text-lemon';
                } elseif ($availability == BarberAvailability::OFF_DAY->value) {
                    $availability_color = 'text-blueberry';
                } elseif ($availability == BarberAvailability::BUSY->value) {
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

    public function colour()
    {
        return $this->hasOne(BarberColour::class);
    }
}
