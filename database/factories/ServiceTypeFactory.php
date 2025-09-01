<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\ServiceType>
 */
class ServiceTypeFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $serviceTypes = [
            'Personal Chef',
            'Catering Service',
            'Cooking Classes',
            'Meal Prep Service',
            'Specialty Cuisine',
            'Baking Service',
            'BBQ Service',
            'Cocktail Service',
            'Dietary Consultation',
            'Kitchen Setup',
        ];

        $icons = [
            'chef-hat',
            'utensils',
            'book-open',
            'calendar',
            'globe',
            'cookie',
            'fire',
            'glass',
            'heart',
            'tools',
        ];

        return [
            'name' => $this->faker->unique()->randomElement($serviceTypes),
            'description' => $this->faker->sentence(10),
            'icon' => $this->faker->randomElement($icons),
            'base_price' => $this->faker->randomFloat(2, 50, 500),
            'estimated_duration' => $this->faker->randomElement([60, 90, 120, 180, 240, 300, 360, 480]),
            'is_active' => $this->faker->boolean(85), // 85% chance of being active
            'sort_order' => $this->faker->numberBetween(0, 100),
        ];
    }

    /**
     * Indicate that the service type is active.
     */
    public function active(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => true,
        ]);
    }

    /**
     * Indicate that the service type is inactive.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }

    /**
     * Indicate that the service type is premium (higher price).
     */
    public function premium(): static
    {
        return $this->state(fn (array $attributes) => [
            'base_price' => $this->faker->randomFloat(2, 300, 800),
            'estimated_duration' => $this->faker->randomElement([360, 480, 600]),
        ]);
    }
}