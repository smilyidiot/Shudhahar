<?php

namespace Database\Factories;

use App\Enums\DocumentCategory;
use App\Enums\DocumentStatus;
use App\Models\Document;
use App\Models\Restaurant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Document>
 */
class DocumentFactory extends Factory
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
            'category' => fake()->randomElement(DocumentCategory::cases()),
            'file_path' => 'documents/sample.pdf',
            'status' => DocumentStatus::Pending,
        ];
    }
}
