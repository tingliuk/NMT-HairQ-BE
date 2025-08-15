<?php

namespace Database\Seeders;

use App\Models\Barber;
use App\Models\Service;
use Illuminate\Database\Seeder;

class BarberServiceSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $barbers = Barber::all();
        $services = Service::all();
        
        foreach ($barbers as $barber) {
            // Each barber can perform 3-8 services
            $numberOfServices = rand(3, min(8, $services->count()));
            
            $randomServices = $services->random($numberOfServices);
            
            $barber->services()->sync($randomServices->pluck('id'));
        }
    }
}
