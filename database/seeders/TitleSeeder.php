<?php

namespace Database\Seeders;

use App\Models\Barber;
use App\Models\Title;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class TitleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $titles = [
            'Barber',
            'Sr. Barber',
            'Barber Apprentice',
            'Stylist',
        ];

        foreach ($titles as $title) {
            Title::firstOrCreate(['name' => $title]);
        }
    }
}
