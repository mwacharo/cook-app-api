<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\ServiceType;

class ServiceTypeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $serviceTypes = [
            [
                'name' => 'Personal Chef',
                'description' => 'Professional chef service for private events and meal preparation',
                'icon' => 'chef-hat',
                'base_price' => 150.00,
                'estimated_duration' => 240, // 4 hours
                'is_active' => true,
                'sort_order' => 1,
            ],
            [
                'name' => 'Catering Service',
                'description' => 'Full catering service for events and parties',
                'icon' => 'utensils',
                'base_price' => 300.00,
                'estimated_duration' => 480, // 8 hours
                'is_active' => true,
                'sort_order' => 2,
            ],
            [
                'name' => 'Cooking Classes',
                'description' => 'Interactive cooking lessons and workshops',
                'icon' => 'book-open',
                'base_price' => 75.00,
                'estimated_duration' => 120, // 2 hours
                'is_active' => true,
                'sort_order' => 3,
            ],
            [
                'name' => 'Meal Prep Service',
                'description' => 'Weekly meal preparation and planning service',
                'icon' => 'calendar',
                'base_price' => 200.00,
                'estimated_duration' => 360, // 6 hours
                'is_active' => true,
                'sort_order' => 4,
            ],
            [
                'name' => 'Specialty Cuisine',
                'description' => 'Specialized ethnic and gourmet cuisine preparation',
                'icon' => 'globe',
                'base_price' => 180.00,
                'estimated_duration' => 300, // 5 hours
                'is_active' => true,
                'sort_order' => 5,
            ],
            [
                'name' => 'Baking Service',
                'description' => 'Professional baking and pastry service',
                'icon' => 'cookie',
                'base_price' => 120.00,
                'estimated_duration' => 180, // 3 hours
                'is_active' => true,
                'sort_order' => 6,
            ],
        ];

        foreach ($serviceTypes as $serviceType) {
            ServiceType::create($serviceType);
        }
    }
}