<?php

namespace Tests\Feature;

use App\Models\Document;
use App\Models\Restaurant;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DocumentFileControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        Storage::fake('local');
    }

    public function test_the_owner_can_view_their_own_uploaded_document(): void
    {
        $owner = User::factory()->create();
        $owner->assignRole('owner');
        $restaurant = Restaurant::factory()->create(['owner_id' => $owner->id]);

        $path = UploadedFile::fake()->image('cleanliness.jpg')->store('documents/'.$restaurant->id, 'local');
        $document = Document::factory()->create(['restaurant_id' => $restaurant->id, 'file_path' => $path]);

        $this->actingAs($owner)
            ->get(route('documents.file', $document))
            ->assertOk();
    }

    public function test_an_officer_can_view_any_document(): void
    {
        $officer = User::factory()->create();
        $officer->assignRole('officer');
        $restaurant = Restaurant::factory()->create();

        $path = UploadedFile::fake()->create('fire_safety.pdf', 50)->store('documents/'.$restaurant->id, 'local');
        $document = Document::factory()->create(['restaurant_id' => $restaurant->id, 'file_path' => $path]);

        $this->actingAs($officer)
            ->get(route('documents.file', $document))
            ->assertOk();
    }

    public function test_an_unrelated_owner_cannot_view_someone_elses_document(): void
    {
        $otherOwner = User::factory()->create();
        $otherOwner->assignRole('owner');
        $restaurant = Restaurant::factory()->create();

        $path = UploadedFile::fake()->image('cleanliness.jpg')->store('documents/'.$restaurant->id, 'local');
        $document = Document::factory()->create(['restaurant_id' => $restaurant->id, 'file_path' => $path]);

        $this->actingAs($otherOwner)
            ->get(route('documents.file', $document))
            ->assertForbidden();
    }

    public function test_a_missing_file_on_disk_returns_404_instead_of_crashing(): void
    {
        $owner = User::factory()->create();
        $owner->assignRole('owner');
        $restaurant = Restaurant::factory()->create(['owner_id' => $owner->id]);

        $document = Document::factory()->create([
            'restaurant_id' => $restaurant->id,
            'file_path' => 'documents/this-file-does-not-exist.pdf',
        ]);

        $this->actingAs($owner)
            ->get(route('documents.file', $document))
            ->assertNotFound();
    }
}
