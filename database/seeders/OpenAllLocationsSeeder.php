<?php

namespace Database\Seeders;

use App\Enums\BarberAvailability;
use App\Models\Barber;
use App\Models\Location;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class OpenAllLocationsSeeder extends Seeder
{
    public function run(): void
    {
        $openingHours = [
            'Monday' => ['open' => '08:00', 'close' => '20:00'],
            'Tuesday' => ['open' => '08:00', 'close' => '20:00'],
            'Wednesday' => ['open' => '08:00', 'close' => '20:00'],
            'Thursday' => ['open' => '08:00', 'close' => '20:00'],
            'Friday' => ['open' => '08:00', 'close' => '20:00'],
            'Saturday' => ['open' => '08:00', 'close' => '20:00'],
            'Sunday' => ['open' => '08:00', 'close' => '20:00'],
        ];

        $locations = Location::all();

        foreach ($locations as $location) {
            // Ensure status and opening hours
            $location->status = 'active';
            $location->opening_hours = $openingHours;
            $location->save();

            // Ensure at least 3 available barbers linked to this location
            $linkedBarberUsers = $location->users()
                ->whereHas('roles', fn ($q) => $q->where('name', 'barber'))
                ->get();

            $currentCount = $linkedBarberUsers->count();
            $targetCount = 3;

            // Create missing barbers (via factories where possible)
            for ($i = $currentCount; $i < $targetCount; $i++) {
                $index = $i + 1; // 1-based for display
                $user = User::firstOrCreate(
                    ['email' => 'auto.barber.' . $location->id . '.' . $index . '@example.com'],
                    \Database\Factories\UserFactory::new()->make([
                        'email' => 'auto.barber.' . $location->id . '.' . $index . '@example.com',
                    ])->toArray()
                );

                // If legacy placeholder name exists, replace with a realistic one once
                if (str_starts_with($user->name, 'Auto Barber')) {
                    $faker = \Faker\Factory::create();
                    $user->name = $faker->name();
                    $user->save();
                }

                if (method_exists($user, 'assignRole')) {
                    try {
                        $user->assignRole('barber');
                    } catch (\Throwable $e) {
                        // ignore role assignment failures
                    }
                }

                $barber = Barber::firstOrCreate(
                    ['user_id' => $user->id],
                    \Database\Factories\BarberFactory::new()->make([
                        'user_id' => $user->id,
                        'availability' => BarberAvailability::AVAILABLE,
                        'title' => \App\Enums\BarberTitles::BARBER,
                        'barber_since' => now()->subYears(1),
                    ])->toArray()
                );

                $location->users()->syncWithoutDetaching([$user->id]);
            }

            // Make sure all linked barbers are at least Available and fix legacy auto names
            Barber::whereHas('user.locations', fn ($q) => $q->where('location_id', $location->id))
                ->get()
                ->each(function (Barber $b) {
                    if ($b->availability !== BarberAvailability::AVAILABLE) {
                        $b->availability = BarberAvailability::AVAILABLE;
                        $b->save();
                    }
                    if ($b->user && str_starts_with($b->user->name, 'Auto Barber')) {
                        $faker = \Faker\Factory::create();
                        $b->user->name = $faker->name();
                        $b->user->save();
                    }
                });
        }

        // Attach services to all barbers after ensuring presence
        (new \Database\Seeders\BarberServiceSeeder())->run();
    }
}


