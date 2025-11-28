<?php

namespace Database\Factories;

use App\Models\Barber;
use App\Models\Location;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Shift>
 */
class ShiftFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $start = Carbon::today()->setTime(9, 0);
        $end = Carbon::today()->setTime(18, 0);

        return [
            'barber_id' => Barber::factory(),
            'location_id' => Location::factory(),
            'starts_at' => $start,
            'ends_at' => $end,
            'status' => 'scheduled',
            'note' => null,
        ];
    }
}
