<?php

namespace Database\Seeders;

use App\Models\Barber;
use App\Models\Location;
use App\Models\QueueEntry;
use App\Models\Service;
use App\Models\User;
use Illuminate\Database\Seeder;

class QueueEntrySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $locations = Location::all();
        $services = Service::all();
        $barbers = Barber::with('user')->get();
        $customers = User::whereHas('roles', function ($q) {
            $q->where('name', 'customer');
        })->get();

        if ($locations->isEmpty() || $services->isEmpty()) {
            $this->command->warn('Please run other seeders first (DatabaseSeeder) to create locations and services.');

            return;
        }

        $this->command->info('Creating queue entries...');

        foreach ($locations as $location) {
            $this->createLocationQueueData($location, $services, $barbers, $customers);
        }

        $this->command->info('Queue entries created successfully!');
    }

    /**
     * Create realistic queue data for a specific location
     */
    private function createLocationQueueData(Location $location, $services, $barbers, $customers): void
    {
        $locationBarbers = $barbers->filter(function ($barber) use ($location) {
            return $barber->user->locations->contains($location);
        });

        if ($locationBarbers->isEmpty()) {
            $this->command->warn("No barbers found for location: {$location->name}");

            return;
        }

        // Create exactly 5 queue entries per location with mixed statuses
        $this->createMixedQueueEntries($location, $services, $locationBarbers, $customers);
    }

    /**
     * Create exactly 5 queue entries per location with mixed statuses
     */
    private function createMixedQueueEntries(Location $location, $services, $barbers, $customers): void
    {
        $barber = $barbers->random();
        
        $statuses = ['waiting', 'notified', 'in_progress', 'confirmed'];
        
        for ($i = 0; $i < 5; $i++) {
            $selectedServices = $this->selectRandomServices($services, rand(1, 3));
            $isRegistered = fake()->boolean(60); // 60% registered customers
            $position = $i + 1;
            $status = $statuses[rand(0, count($statuses) - 1)];
            
            $baseData = [
                'location_id' => $location->id,
                'services' => $selectedServices,
                'position' => $position,
                'type' => 'walk_in',
                'status' => $status,
                'created_at' => now()->subMinutes(rand(5, 120)),
            ];
            
            if ($isRegistered) {
                $customer = $customers->random();
                $baseData = array_merge($baseData, [
                    'customer_id' => $customer->id,
                    'customer_name' => $customer->name,
                    'customer_phone' => $customer->phone,
                    'customer_email' => $customer->email,
                ]);
            } else {
                $baseData = array_merge($baseData, [
                    'customer_id' => null,
                    'customer_name' => fake()->name(),
                    'customer_phone' => fake()->phoneNumber(),
                    'customer_email' => fake()->email(),
                ]);
            }
            
            // Add status-specific data
            switch ($status) {
                case 'waiting':
                    $baseData['estimated_start_time'] = now()->addMinutes(rand(5, 60));
                    $baseData['estimated_end_time'] = now()->addMinutes(rand(35, 120));

                    break;
                    
                case 'notified':
                    $baseData['barber_id'] = $barber->id;
                    $baseData['notified_at'] = now()->subMinutes(rand(5, 15));
                    $baseData['estimated_start_time'] = now()->subMinutes(rand(5, 15));
                    $baseData['estimated_end_time'] = now()->addMinutes(rand(15, 45));

                    break;
                    
                case 'in_progress':
                    $baseData['barber_id'] = $barber->id;
                    $baseData['notified_at'] = now()->subMinutes(rand(10, 20));
                    $baseData['confirmed_at'] = now()->subMinutes(rand(5, 10));
                    $baseData['actual_start_time'] = now()->subMinutes(rand(2, 15));
                    $baseData['estimated_end_time'] = now()->addMinutes(rand(10, 30));

                    break;

                case 'confirmed':
                    $baseData['barber_id'] = $barber->id;
                    $baseData['notified_at'] = now()->subMinutes(rand(5, 15));
                    $baseData['confirmed_at'] = now()->subMinutes(rand(5, 10));

                    break;
            }
            
            QueueEntry::factory()->create($baseData);
        }
    }
   
    /**
     * Select random services for a queue entry
     */
    private function selectRandomServices($services, int $count): array
    {
        $selectedServices = $services->random($count);
        
        return $selectedServices->map(function ($service) {
            return [
                'id' => $service->id,
                'name' => $service->name,
                'duration_minutes' => $service->duration_minutes,
                'price' => $service->price,
                'category_id' => $service->category_id,
            ];
        })->toArray();
    }
}
