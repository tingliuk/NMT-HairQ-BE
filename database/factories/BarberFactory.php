<?php

namespace Database\Factories;

use App\Models\Title;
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

        $availability = [
            'Available',
            'Busy',
            'Sick Leave',
            'Off Day',
        ];

        $titles = Title::all();

        return [
            'user_id' => User::inRandomOrder()->first()?->id,
            'title_id' => $titles->random()->id,
            'date_started' => '2010-01-01',
            'availability' => Arr::random($availability),
        ];
    }
}
