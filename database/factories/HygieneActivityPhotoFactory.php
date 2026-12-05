<?php

namespace Database\Factories;

use App\Models\HygieneActivityLog;
use App\Models\HygieneActivityPhoto;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<HygieneActivityPhoto>
 */
class HygieneActivityPhotoFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'hygiene_activity_log_id' => HygieneActivityLog::factory(),
            'file_path' => 'hygiene-photos/sample.jpg',
            'taken_at' => now(),
            'latitude' => fake()->latitude(18, 19),
            'longitude' => fake()->longitude(72, 73),
        ];
    }
}
