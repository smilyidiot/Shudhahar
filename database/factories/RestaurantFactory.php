<?php

namespace Database\Factories;

use App\Enums\RestaurantStatus;
use App\Models\Restaurant;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Restaurant>
 */
class RestaurantFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'owner_id' => User::factory(),
            'name' => fake()->company(),
            'address' => fake()->address(),
            'fssai_license_no' => fake()->numerify('##############'),
            'category' => fake()->randomElement(['North Indian', 'South Indian', 'Chinese', 'Bakery', 'Street Food']),
            'status' => RestaurantStatus::Draft,
        ];
    }
}
