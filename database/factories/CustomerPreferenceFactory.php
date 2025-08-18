<?php

namespace Database\Factories;

use App\Models\Barber;
use App\Models\Location;
use App\Models\Service;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\CustomerPreference>
 */
class CustomerPreferenceFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $customer = User::role('client')->inRandomOrder()->first();

        $locationIds = Location::pluck('id')->toArray();
        $barberIds = Barber::pluck('id')->toArray();
        $services = Service::pluck('id')->toArray();


        return [
            'customer_id' => $customer?->id,
            'preferred_locations' => $this->faker->randomElements($locationIds, rand(1, 3)),
            'preferred_barbers' => $this->faker->randomElements($barberIds, rand(1, 2)),
            'preferred_services' => $this->faker->randomElements($services, rand(1, 3)),
            'haircut_notes' => $this->faker->sentence(),
            'last_visit' => $this->faker->dateTimeBetween('-1 year', 'now'),
        ];
    }
}
