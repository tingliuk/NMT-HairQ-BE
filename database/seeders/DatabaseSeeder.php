<?php

namespace Database\Seeders;

use App\Models\Barber;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use App\Models\Customer;
use App\Models\Location;
use App\Models\Shift;
use App\Models\User;
use Carbon\Carbon;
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
        $locations = collect($locationNames)->map(function ($name) {
            // Victoria Park is inactive, all others are active
            $status = $name === 'Victoria Park' ? 'inactive' : 'active';

            return Location::factory()->create([
                'name' => $name,
                'status' => $status,
            ]);
        });

        // Create Super Admin
        $superAdmin = User::factory()->create([
            'name' => 'Super Admin',
            'email' => 'super_admin@example.com',
            'password' => Hash::make('superadmin123'),
            'status' => true,
        ]);
        $superAdmin->assignRole('super admin');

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
        $burswoodLocation = $locations->firstWhere('name', 'Burswood');
        $burswoodBarbers = collect();
        
        User::factory(20)->create(['status' => true])->each(function ($barber) use ($locations, $burswoodLocation, &$burswoodBarbers) {
            $barber->assignRole('barber');
            $randomLocation = $locations->random();
            $barberRecord = Barber::factory()->create([
                'user_id' => $barber->id,
            ]);
            $randomLocation->users()->attach($barber->id);
            
            // Track barbers assigned to Burswood
            if ($burswoodLocation && $randomLocation->id === $burswoodLocation->id) {
                $burswoodBarbers->push($barberRecord);
            }
        });
        
        // Create shifts for Burswood barbers (at least 3 barbers with shifts for today)
        if ($burswoodLocation && $burswoodBarbers->isNotEmpty()) {
            $today = Carbon::today();
            $todayStart = $today->copy()->setTime(9, 0); // 9:00 AM
            $todayEnd = $today->copy()->setTime(18, 0); // 6:00 PM
            
            // Create shifts for at least 3 Burswood barbers (or all if less than 3)
            $barbersToShift = $burswoodBarbers->take(max(3, $burswoodBarbers->count()));
            
            foreach ($barbersToShift as $barber) {
                Shift::create([
                    'barber_id' => $barber->id,
                    'location_id' => $burswoodLocation->id,
                    'starts_at' => $todayStart->copy(),
                    'ends_at' => $todayEnd->copy(),
                    'status' => 'scheduled',
                    'note' => 'Seeded shift for testing',
                ]);
            }
        }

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
