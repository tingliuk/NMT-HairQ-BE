<?php

namespace Database\Factories;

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
        $specialties = [
            'Classic Cut',
            'Skin Fade',
            'Taper Fade',
            'Scissor Cut',
            'Crew Cut',
            'Buzz Cut',
            'Undercut',
            'Pompadour',
            'Crop Cut',
            'Mullet',
        ];

        return [
            'user_id' => User::inRandomOrder()->first()?->id,
            'experience_years' => fake()->numberBetween(1, 20),
            'specialties' => Arr::random($specialties, 3),
        ];
    }
}
