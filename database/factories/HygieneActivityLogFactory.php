<?php

namespace Database\Factories;

use App\Enums\HygieneActivityType;
use App\Models\HygieneActivityLog;
use App\Models\Restaurant;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<HygieneActivityLog>
 */
class HygieneActivityLogFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'restaurant_id' => Restaurant::factory(),
            'activity_type' => fake()->randomElement(HygieneActivityType::cases()),
            'performed_by' => User::factory(),
            'performed_at' => now(),
        ];
    }
}
