<?php

namespace Database\Seeders;

use App\Models\Barber;
use App\Models\Booking;
use App\Models\Location;
use App\Models\Service;
use App\Models\User;
use Illuminate\Database\Seeder;

class BookingSeeder extends Seeder
{
    public function run(): void
    {
        $locations = Location::all();
        $barbers = Barber::all();
        $customers = User::role('customer')->get();
        $services = Service::all();

        // safety check in case services are missing
        if ($services->isEmpty() || $locations->isEmpty() || $barbers->isEmpty() || $customers->isEmpty()) {
            $this->command->warn('⚠️ Skipping BookingSeeder — missing services, barbers, locations, or customers.');

            return;
        }

        // Random bookings (keep existing behavior)
        Booking::factory()->count(20)->create([
            'location_id' => $locations->random()->id,
            'barber_id' => $barbers->random()->id,
            'customer_id' => $customers->random()->id,
            'service_id' => $services->random()->id,
            'status' => 'confirmed',
        ]);

        // Guaranteed visible data: 3 bookings today per location across 5 random barbers
        $today = now()->startOfDay();
        foreach ($locations as $location) {
            $barbersAtLocation = Barber::whereHas('user.locations', function ($q) use ($location) {
                $q->where('locations.id', $location->id);
            })->inRandomOrder()->take(5)->get();

            if ($barbersAtLocation->isEmpty()) {
                continue;
            }

            $times = ['09:00', '10:00', '11:00'];
            foreach ($times as $idx => $time) {
                $start = $today->copy()->setTimeFromTimeString($time);
                $end = $start->copy()->addMinutes([30,45,60][$idx % 3]);
                $barber = $barbersAtLocation[$idx % $barbersAtLocation->count()];
                $customer = $customers->random();
                $service = $services->random();

                Booking::create([
                    'location_id' => $location->id,
                    'barber_id' => $barber->id,
                    'customer_id' => $customer->id,
                    'service_id' => $service->id,
                    'customer_name' => $customer->name,
                    'customer_phone' => '0400 000 000',
                    'customer_email' => $customer->email,
                    'status' => 'confirmed',
                    'scheduled_start_time' => $start,
                    'scheduled_end_time' => $end,
                    'customer_notes' => null,
                    'barber_notes' => null,
                ]);
            }
        }
    }
}
