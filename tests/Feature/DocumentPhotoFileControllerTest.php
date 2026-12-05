<?php

namespace Tests\Feature;

use App\Enums\RestaurantStatus;
use App\Models\Document;
use App\Models\DocumentPhoto;
use App\Models\Restaurant;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DocumentPhotoFileControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
    }

    private function photoFor(Restaurant $restaurant): DocumentPhoto
    {
        Storage::fake('local');

        $document = Document::factory()->create(['restaurant_id' => $restaurant->id]);
        $path = UploadedFile::fake()->image('cert.jpg')->store('documents', 'local');

        return DocumentPhoto::factory()->create([
            'document_id' => $document->id,
            'file_path' => $path,
        ]);
    }

    public function test_a_guest_can_view_a_photo_for_a_verified_restaurant(): void
    {
        $restaurant = Restaurant::factory()->create(['status' => RestaurantStatus::Verified]);
        $photo = $this->photoFor($restaurant);

        $this->get(route('document-photos.show', $photo))->assertOk();
    }

    public function test_a_guest_cannot_view_a_photo_for_an_unverified_restaurant(): void
    {
        $restaurant = Restaurant::factory()->create(['status' => RestaurantStatus::PendingReview]);
        $photo = $this->photoFor($restaurant);

        $this->get(route('document-photos.show', $photo))->assertNotFound();
    }

    public function test_the_owner_can_preview_their_own_unverified_restaurants_photo(): void
    {
        $owner = User::factory()->create();
        $owner->assignRole('owner');
        $restaurant = Restaurant::factory()->create(['owner_id' => $owner->id, 'status' => RestaurantStatus::Draft]);
        $photo = $this->photoFor($restaurant);

        $this->actingAs($owner)
            ->get(route('document-photos.show', $photo))
            ->assertOk();
    }

    public function test_a_guest_can_view_a_photo_for_a_verified_restaurant_even_if_its_category_was_rejected(): void
    {
        $restaurant = Restaurant::factory()->create(['status' => RestaurantStatus::Verified]);
        Storage::fake('local');
        $document = Document::factory()->create(['restaurant_id' => $restaurant->id, 'status' => 'rejected']);
        $path = UploadedFile::fake()->image('cert.jpg')->store('documents', 'local');
        $photo = DocumentPhoto::factory()->create(['document_id' => $document->id, 'file_path' => $path]);

        $this->get(route('document-photos.show', $photo))->assertOk();
    }

    public function test_a_missing_file_on_disk_returns_404_instead_of_crashing(): void
    {
        $restaurant = Restaurant::factory()->create(['status' => RestaurantStatus::Verified]);
        $document = Document::factory()->create(['restaurant_id' => $restaurant->id]);
        $photo = DocumentPhoto::factory()->create([
            'document_id' => $document->id,
            'file_path' => 'documents/this-file-does-not-exist.jpg',
        ]);

        $this->get(route('document-photos.show', $photo))->assertNotFound();
    }
}
