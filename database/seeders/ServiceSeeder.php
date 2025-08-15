<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Service;
use Illuminate\Database\Seeder;

class ServiceSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $haircuts = [
            [
                'name' => 'Classic Haircut',
                'description' => 'Traditional men\'s haircut',
                'duration_minutes' => 30,
                'price' => 35.00,
            ],
            [
                'name' => 'Fade Cut',
                'description' => 'Modern fade style haircut',
                'duration_minutes' => 45,
                'price' => 45.00,
            ],
            [
                'name' => 'Buzz Cut',
                'description' => 'Short buzz cut style',
                'duration_minutes' => 20,
                'price' => 25.00,
            ],
            [
                'name' => 'Senior Cut',
                'description' => 'Haircut for seniors',
                'duration_minutes' => 30,
                'price' => 30.00,
            ],
            [
                'name' => 'Scissor Cut',
                'description' => 'Precision scissor cut',
                'duration_minutes' => 40,
                'price' => 40.00,
            ],
            [
                'name' => 'Mohawk Cut',
                'description' => 'Edgy mohawk style',
                'duration_minutes' => 60,
                'price' => 55.00,
            ],
        ];

        $beardServices = [
            [
                'name' => 'Beard Trim',
                'description' => 'Neat beard trimming and shaping',
                'duration_minutes' => 20,
                'price' => 25.00,
            ],
            [
                'name' => 'Beard Styling',
                'description' => 'Professional beard styling and grooming',
                'duration_minutes' => 30,
                'price' => 35.00,
            ],
            [
                'name' => 'Full Beard Groom',
                'description' => 'Complete beard grooming and treatment',
                'duration_minutes' => 45,
                'price' => 45.00,
            ],
        ];

        $stylingServices = [
            [
                'name' => 'Hair Styling',
                'description' => 'Professional hair styling for any occasion',
                'duration_minutes' => 30,
                'price' => 40.00,
            ],
        ];

        $colourServices = [
            [
                'name' => 'Hair Coloring',
                'description' => 'Professional hair coloring service',
                'duration_minutes' => 90,
                'price' => 80.00,
            ],
            [
                'name' => 'Highlights',
                'description' => 'Professional hair highlighting',
                'duration_minutes' => 120,
                'price' => 100.00,
            ],
        ];

        $treatments = [
            [
                'name' => 'Deep Conditioning',
                'description' => 'Nourishing deep conditioning treatment',
                'duration_minutes' => 30,
                'price' => 25.00,
            ],
            [
                'name' => 'Scalp Treatment',
                'description' => 'Therapeutic scalp treatment',
                'duration_minutes' => 45,
                'price' => 35.00,
            ],
        ];

        $categories = Category::all();

        $haircutsCategory = $categories->where('name', 'Haircuts')->first();
        foreach ($haircuts as $service) {
            $service['category_id'] = $haircutsCategory->id;
            Service::create($service);
        }

        $beardCategory = $categories->where('name', 'Beard Services')->first();
        foreach ($beardServices as $service) {
            $service['category_id'] = $beardCategory->id;
            Service::create($service);
        }

        $stylingCategory = $categories->where('name', 'Styling Services')->first();
        foreach ($stylingServices as $service) {
            $service['category_id'] = $stylingCategory->id;
            Service::create($service);
        }

        $colourCategory = $categories->where('name', 'Colour Services')->first();
        foreach ($colourServices as $service) {
            $service['category_id'] = $colourCategory->id;
            Service::create($service);
        }

        $treatmentCategory = $categories->where('name', 'Treatments')->first();
        foreach ($treatments as $service) {
            $service['category_id'] = $treatmentCategory->id;
            Service::create($service);
        }
    }
}
