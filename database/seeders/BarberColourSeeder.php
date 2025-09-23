<?php

namespace Database\Seeders;

use App\Actions\AssignBarberColour;
use App\Models\Barber;
use Illuminate\Database\Seeder;

class BarberColourSeeder extends Seeder
{
    public function run(): void
    {
        $assign = app(AssignBarberColour::class);
        Barber::with('colour')->get()->each(function ($barber) use ($assign) {
            $assign($barber);
        });
    }

}
