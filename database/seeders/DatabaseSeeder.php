<?php

namespace Database\Seeders;

use App\Models\Barber;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use App\Models\Customer;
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
        // Seed roles and permissions first
        $this->call(RolePermissionSeeder::class);

        // Seed categories, services, titles
        $this->call(CategorySeeder::class);
        $this->call(ServiceSeeder::class);

        // Create locations
        $locationNames = ['Mt Hawthorn', 'Leederville', 'Victoria Park', 'Claremont', 'Burswood'];
        $locations = collect($locationNames)->map(fn ($name) => Location::factory()->create(['name' => $name]));

        // Create Super Admin
        $superAdmin = User::factory()->create([
            'name' => 'Super Admin',
            'email' => 'super_admin@example.com',
            'password' => Hash::make('superadmin123'),
            'status' => true,
        ]);
        if (! $superAdmin->hasRole('super admin')) {
            $superAdmin->assignRole('super admin');
        }

        // Create 5 admin users and assign each to a different location
        foreach ($locations as $index => $location) {
            $admin = User::factory()->create([
                'name' => 'admin_' . ($index + 1),
                'email' => 'admin' . ($index + 1) . '@example.com',
                'password' => Hash::make('admin123'),
                'status' => true,
            ]);
            $admin->assignRole('admin');
            $location->users()->attach($admin->id);
        }

        // Create 20 barbers and assign them randomly to locations
        User::factory(20)->create(['status' => true])->each(function ($barber) use ($locations) {
            $barber->assignRole('barber');
            $randomLocation = $locations->random();
            Barber::factory()->create([
                'user_id' => $barber->id,
            ]);
            $randomLocation->users()->attach($barber->id);
        });

        // Create 50 clients and assign them random preferences
        User::factory(50) -> create(['status' => true]) -> each(function ($customer) use ($locations) {
            $customer->assignRole('customer');
            $customer->locations()->attach($locations->random()->id);
            Customer::factory()->create(['user_id' => $customer->id]);
        });

        // Seed pivot tables after all models are created
        $this->call(BarberServiceSeeder::class);
        $this->call(LocationServiceSeeder::class);
        
        // Seed queue entries
        $this->call(QueueEntrySeeder::class);
    }
}
