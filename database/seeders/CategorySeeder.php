<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $categories = [
            [
                'name' => 'Haircuts',
                'description' => 'Classic and modern haircuts tailored to every style.',
                'status' => 'active',
            ],
            [
                'name' => 'Beard Services',
                'description' => 'Trims, styling, and grooming for a neat, polished beard.',
                'status' => 'active',
            ],
            [
                'name' => 'Styling Services',
                'description' => 'Premium styling for hair and facial hair to match any look.',
                'status' => 'active',
            ],
            [
                'name' => 'Colour Services',
                'description' => 'Professional hair coloring and highlights by specialists.',
                'status' => 'active',
            ],
            [
                'name' => 'Treatments',
                'description' => 'Nourishing shampoos, conditioners, and scalp treatments.',
                'status' => 'active',
            ],
        ];

        foreach ($categories as $category) {
            Category::create($category);
        }
    }
}
