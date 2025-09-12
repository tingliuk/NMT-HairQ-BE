<?php

namespace Database\Factories;

use App\Models\Barber;
use App\Models\Booking;
use App\Models\Location;
use App\Models\Service;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class BookingFactory extends Factory
{
    protected $model = Booking::class;

    public function definition(): array
    {
        // pick random start time within business hours 8:00–18:00
        $date = $this->faker->dateTimeBetween('now', '+1 week');
        $start = \Carbon\Carbon::instance($date)->setTime(rand(8, 17), [0, 15, 30, 45][rand(0, 3)]);
        $end = (clone $start)->addMinutes([15, 30, 45, 60][rand(0, 3)]);

        return [
            'location_id' => Location::inRandomOrder()->first()->id ?? Location::factory(),
            'customer_id' => User::inRandomOrder()->first()->id ?? User::factory(),
            'barber_id' => Barber::inRandomOrder()->first()->id ?? Barber::factory(),
            'service_id' => Service::inRandomOrder()->first()->id ?? null,

            'customer_name' => $this->faker->name,
            'customer_phone' => $this->faker->phoneNumber,
            'customer_email' => $this->faker->safeEmail,

            // Always seed for "today" between 9am and 5pm
            'scheduled_start_time' => now()->setTime(9, 0)->addMinutes(rand(0, 480)),
            'scheduled_end_time' => fn (array $attrs) =>
                \Carbon\Carbon::parse($attrs['scheduled_start_time'])->addMinutes(45),

            'status' => 'confirmed', // make sure they show up
            'customer_notes' => $this->faker->optional()->sentence(),
            'barber_notes' => $this->faker->optional()->sentence(),
        ];
    }
}
