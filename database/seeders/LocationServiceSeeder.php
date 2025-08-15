<?php

namespace Database\Seeders;

use App\Models\Location;
use App\Models\Service;
use Illuminate\Database\Seeder;

class LocationServiceSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $locations = Location::all();
        $services = Service::all();
        $servicesCount = $services->count();

        foreach ($locations as $location) {
            // Each location offers between 3 less than the total services available to all services.
            $location->services()->sync($services->random(rand($servicesCount - 3, $servicesCount))->pluck('id'));
        }
    }
}
