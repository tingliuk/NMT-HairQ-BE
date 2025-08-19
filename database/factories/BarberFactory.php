<?php

namespace Database\Factories;

use App\Enums\BarberAvailability;
use App\Enums\BarberTitles;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use illuminate\Support\Arr;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Barber>
 */
class BarberFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::inRandomOrder()->first()?->id,
            'title' => Arr::random(BarberTitles::cases()),
            'availability' => Arr::random(BarberAvailability::cases()),
            'barber_since' => '2010-01-01',
        ];
    }
}
