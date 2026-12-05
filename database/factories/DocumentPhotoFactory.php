<?php

namespace Database\Factories;

use App\Models\Document;
use App\Models\DocumentPhoto;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DocumentPhoto>
 */
class DocumentPhotoFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'document_id' => Document::factory(),
            'file_path' => 'documents/sample.jpg',
            'caption' => null,
            'taken_at' => now(),
            'latitude' => fake()->latitude(18, 19),
            'longitude' => fake()->longitude(72, 73),
        ];
    }
}
