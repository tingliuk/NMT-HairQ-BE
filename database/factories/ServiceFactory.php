<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Service>
 */
class ServiceFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
        'name' => $this->faker->word(),
        'description' => $this->faker->sentence(),
        'duration_minutes' => $this->faker->randomElement([15,30,45,60]),
        'price' => $this->faker->randomFloat(2, 20, 100),
        'category_id' => \App\Models\Category::inRandomOrder()->first()?->id,
    ];

    }
}
