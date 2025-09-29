<?php

namespace Database\Factories;

use App\Models\Barber;
use App\Models\Location;
use App\Models\Service;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\QueueEntry>
 */
class QueueEntryFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $location = Location::inRandomOrder()->first();
        $services = Service::inRandomOrder()->take(rand(1, 3))->get();
        
        // Create services array with proper structure
        $servicesArray = $services->map(function ($service) {
            return [
                'id' => $service->id,
                'name' => $service->name,
                'duration_minutes' => $service->duration_minutes,
                'price' => $service->price,
                'category_id' => $service->category_id,
            ];
        })->toArray();

        $isRegisteredCustomer = fake()->boolean(60); // 60% chance of registered customer
        $customer = $isRegisteredCustomer ? User::whereHas('roles', function ($q) {
            $q->where('name', 'customer');
        })->inRandomOrder()->first() : null;

        $status = fake()->randomElement([
            'waiting', 'notified', 'confirmed', 'in_progress', 'completed', 'cancelled', 'no_show',
        ]);

        $barber = null;
        if (in_array($status, ['notified', 'confirmed', 'in_progress', 'completed'])) {
            $barber = Barber::whereHas('user', function ($q) use ($location) {
                $q->whereHas('locations', function ($locQuery) use ($location) {
                    $locQuery->where('location_id', $location->id);
                });
            })->inRandomOrder()->first();
        }

        // Calculate timestamps based on status
        $createdAt = fake()->dateTimeBetween('-7 days', 'now');
        $estimatedStartTime = null;
        $estimatedEndTime = null;
        $actualStartTime = null;
        $actualEndTime = null;
        $notifiedAt = null;
        $confirmedAt = null;
        $cancelledAt = null;

        if (in_array($status, ['notified', 'confirmed', 'in_progress', 'completed'])) {
            $estimatedStartTime = $createdAt->modify('+' . rand(5, 60) . ' minutes');
            $estimatedEndTime = (clone $estimatedStartTime)->modify('+' . array_sum(array_column($servicesArray, 'duration_minutes')) . ' minutes');
        }

        if (in_array($status, ['notified', 'confirmed', 'in_progress', 'completed'])) {
            $notifiedAt = $estimatedStartTime;
        }

        if (in_array($status, ['confirmed', 'in_progress', 'completed'])) {
            $confirmedAt = $notifiedAt ? (clone $notifiedAt)->modify('+' . rand(1, 5) . ' minutes') : null;
        }

        if (in_array($status, ['in_progress', 'completed'])) {
            $actualStartTime = $confirmedAt ? (clone $confirmedAt)->modify('+' . rand(1, 3) . ' minutes') : null;
        }

        if ($status === 'completed') {
            $actualEndTime = $actualStartTime ? (clone $actualStartTime)->modify('+' . array_sum(array_column($servicesArray, 'duration_minutes')) . ' minutes') : null;
        }

        if (in_array($status, ['cancelled', 'no_show'])) {
            $cancelledAt = $createdAt->modify('+' . rand(1, 120) . ' minutes');
        }

        return [
            'location_id' => $location->id,
            'customer_id' => $customer?->id,
            'barber_id' => $barber?->id,
            'services' => $servicesArray,
            'customer_name' => $customer ? $customer->name : fake()->name(),
            'customer_phone' => $customer ? $customer->phone : fake()->phoneNumber(),
            'customer_email' => $customer ? $customer->email : fake()->email(),
            'position' => 0, // Will be set by seeder
            'type' => fake()->randomElement(['walk_in', 'appointment']),
            'status' => $status,
            'scheduled_time' => $status === 'appointment' ? fake()->dateTimeBetween('now', '+7 days') : null,
            'estimated_start_time' => $estimatedStartTime,
            'estimated_end_time' => $estimatedEndTime,
            'actual_start_time' => $actualStartTime,
            'actual_end_time' => $actualEndTime,
            'notified_at' => $notifiedAt,
            'confirmed_at' => $confirmedAt,
            'cancelled_at' => $cancelledAt,
            'customer_notes' => fake()->optional(0.3)->sentence(),
            'barber_notes' => fake()->optional(0.2)->sentence(),
            'cancelled_by' => in_array($status, ['cancelled', 'no_show']) ? fake()->randomElement(['customer', 'barber', 'admin', 'system']) : null,
            'cancellation_reason' => in_array($status, ['cancelled', 'no_show']) ? fake()->randomElement(['Customer cancelled', 'No show', 'Barber unavailable', 'Emergency']) : null,
            'confirmation_sent_at' => $notifiedAt ? (clone $notifiedAt)->modify('+1 minute') : null,
            'reminder_sent_at' => null,
            'reminder_status' => 'pending',
            'created_at' => $createdAt,
            'updated_at' => $cancelledAt ?? $actualEndTime ?? $confirmedAt ?? $notifiedAt ?? $createdAt,
        ];
    }

    /**
     * Create a waiting queue entry
     */
    public function waiting(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'waiting',
            'barber_id' => null,
            'notified_at' => null,
            'confirmed_at' => null,
            'actual_start_time' => null,
            'actual_end_time' => null,
            'cancelled_at' => null,
            'cancelled_by' => null,
            'cancellation_reason' => null,
        ]);
    }

    /**
     * Create a notified queue entry
     */
    public function notified(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'notified',
            'notified_at' => now()->subMinutes(rand(1, 30)),
            'confirmed_at' => null,
            'actual_start_time' => null,
            'actual_end_time' => null,
            'cancelled_at' => null,
            'cancelled_by' => null,
            'cancellation_reason' => null,
        ]);
    }

    /**
     * Create a confirmed queue entry
     */
    public function confirmed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'confirmed',
            'notified_at' => now()->subMinutes(rand(5, 30)),
            'confirmed_at' => now()->subMinutes(rand(1, 10)),
            'actual_start_time' => null,
            'actual_end_time' => null,
            'cancelled_at' => null,
            'cancelled_by' => null,
            'cancellation_reason' => null,
        ]);
    }

    /**
     * Create an in-progress queue entry
     */
    public function inProgress(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'in_progress',
            'notified_at' => now()->subMinutes(rand(10, 45)),
            'confirmed_at' => now()->subMinutes(rand(5, 20)),
            'actual_start_time' => now()->subMinutes(rand(1, 10)),
            'actual_end_time' => null,
            'cancelled_at' => null,
            'cancelled_by' => null,
            'cancellation_reason' => null,
        ]);
    }

    /**
     * Create a completed queue entry
     */
    public function completed(): static
    {
        $startTime = now()->subMinutes(rand(30, 120));
        $duration = rand(20, 90);
        
        return $this->state(fn (array $attributes) => [
            'status' => 'completed',
            'notified_at' => $startTime->copy()->subMinutes(rand(10, 30)),
            'confirmed_at' => $startTime->copy()->subMinutes(rand(5, 15)),
            'actual_start_time' => $startTime,
            'actual_end_time' => $startTime->copy()->addMinutes($duration),
            'cancelled_at' => null,
            'cancelled_by' => null,
            'cancellation_reason' => null,
        ]);
    }

    /**
     * Create a cancelled queue entry
     */
    public function cancelled(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'cancelled',
            'cancelled_at' => now()->subMinutes(rand(1, 60)),
            'cancelled_by' => fake()->randomElement(['customer', 'barber', 'admin', 'system']),
            'cancellation_reason' => fake()->randomElement(['Customer cancelled', 'Barber unavailable', 'Emergency', 'Double booking']),
            'barber_id' => null,
        ]);
    }

    /**
     * Create a no-show queue entry
     */
    public function noShow(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'no_show',
            'cancelled_at' => now()->subMinutes(rand(30, 120)),
            'cancelled_by' => 'system',
            'cancellation_reason' => 'No show',
            'barber_id' => null,
        ]);
    }

    /**
     * Create a queue entry for a registered customer
     */
    public function registeredCustomer(): static
    {
        $customer = User::whereHas('roles', function ($q) {
            $q->where('name', 'customer');
        })->inRandomOrder()->first();

        return $this->state(fn (array $attributes) => [
            'customer_id' => $customer?->id,
        ]);
    }

    /**
     * Create a queue entry for an anonymous customer
     */
    public function anonymousCustomer(): static
    {
        return $this->state(fn (array $attributes) => [
            'customer_id' => null,
            'customer_name' => fake()->name(),
            'customer_phone' => fake()->phoneNumber(),
            'customer_email' => fake()->email(),
        ]);
    }
}
