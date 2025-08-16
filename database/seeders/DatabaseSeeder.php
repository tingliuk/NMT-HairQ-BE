<?php

namespace Database\Seeders;

use App\Models\Barber;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use App\Models\CustomerPreference;
use App\Models\Location;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Create locations
        $locationNames = ['Mt Hawthorn', 'Leederville', 'Victoria Park', 'Claremont', 'Burswood'];
        $locations = collect($locationNames)->map(fn ($name) => Location::factory()->create(['name' => $name]));

        // Create Super Admin
        User::factory()->create([
            'name' => 'Super Admin',
            'email' => 'super_admin@example.com',
            'role' => 'super admin',
            'password' => Hash::make('superadmin123'),
            'status' => true,
        ]);

        // Create 5 admin users and assign each to a different location
        foreach ($locations as $index => $location) {
            $admin = User::factory()->create([
                'name' => 'admin_' . ($index + 1),
                'email' => 'admin' . ($index + 1) . '@example.com',
                'role' => 'admin',
                'password' => Hash::make('admin123'),
                'status' => true,
            ]);

            $location->users()->attach($admin->id);
        }

        // Create 20 barbers and assign them randomly to locations
        User::factory(20)->create(['role' => 'barber', 'status' => true])->each(function ($barber) use ($locations) {
            $randomLocation = $locations->random();
            Barber::factory()->create([
                'user_id' => $barber->id,
            ]);
            $randomLocation->users()->attach($barber->id);
        });

        // Create 50 customers and their preferences
        User::factory(50)->create(['role' => 'client', 'status' => true])->each(function ($customer) use ($locations) {
            $locations->random()->users()->attach($customer->id);

            CustomerPreference::factory()->create([
                'customer_id' => $customer->id,
            ]);
        });
    }
}
