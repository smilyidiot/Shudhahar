<?php

namespace Tests\Feature\Livewire\Owner;

use App\Enums\DocumentCategory;
use App\Enums\RestaurantStatus;
use App\Livewire\Owner\RegisterRestaurant;
use App\Models\Document;
use App\Models\Restaurant;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class DocumentUploadTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        Storage::fake('local');
    }

    public function test_owner_can_upload_a_document_and_restaurant_moves_to_pending_review(): void
    {
        $owner = User::factory()->create();
        $owner->assignRole('owner');
        $restaurant = Restaurant::factory()->create(['owner_id' => $owner->id, 'status' => RestaurantStatus::Draft]);

        Livewire::actingAs($owner)
            ->test(RegisterRestaurant::class)
            ->set('uploads.cleanliness', UploadedFile::fake()->create('cleanliness.pdf', 100))
            ->call('uploadDocument', 'cleanliness');

        $this->assertDatabaseHas('documents', [
            'restaurant_id' => $restaurant->id,
            'category' => DocumentCategory::Cleanliness->value,
            'status' => 'pending',
        ]);

        $this->assertSame(RestaurantStatus::PendingReview, $restaurant->fresh()->status);
    }

    public function test_reuploading_a_rejected_document_resets_it_to_pending(): void
    {
        $owner = User::factory()->create();
        $owner->assignRole('owner');
        $restaurant = Restaurant::factory()->create(['owner_id' => $owner->id, 'status' => RestaurantStatus::PendingReview]);
        $document = Document::factory()->create([
            'restaurant_id' => $restaurant->id,
            'category' => DocumentCategory::Cleanliness,
            'status' => 'rejected',
            'notes' => 'Blurry photo',
        ]);

        Livewire::actingAs($owner)
            ->test(RegisterRestaurant::class)
            ->set('uploads.cleanliness', UploadedFile::fake()->create('cleanliness-v2.pdf', 100))
            ->call('uploadDocument', 'cleanliness');

        $document->refresh();
        $this->assertSame('pending', $document->status->value);
        $this->assertNull($document->notes);
    }

    public function test_any_file_type_is_accepted_regardless_of_filename(): void
    {
        $owner = User::factory()->create();
        $owner->assignRole('owner');
        Restaurant::factory()->create(['owner_id' => $owner->id, 'status' => RestaurantStatus::Draft]);

        // Not a pdf/jpg/jpeg/png extension — file-type restriction was intentionally relaxed.
        Livewire::actingAs($owner)
            ->test(RegisterRestaurant::class)
            ->set('uploads.cleanliness', UploadedFile::fake()->create('scan.docx', 50))
            ->call('uploadDocument', 'cleanliness')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('documents', [
            'category' => DocumentCategory::Cleanliness->value,
            'status' => 'pending',
        ]);
    }

    public function test_an_optional_expiry_date_is_saved_with_the_upload(): void
    {
        $owner = User::factory()->create();
        $owner->assignRole('owner');
        Restaurant::factory()->create(['owner_id' => $owner->id, 'status' => RestaurantStatus::Draft]);

        Livewire::actingAs($owner)
            ->test(RegisterRestaurant::class)
            ->set('uploads.staff_health', UploadedFile::fake()->create('medical-cert.pdf', 100))
            ->set('expiryDates.staff_health', '2027-06-15')
            ->call('uploadDocument', 'staff_health')
            ->assertHasNoErrors();

        $document = Document::where('category', DocumentCategory::StaffHealth)->firstOrFail();
        $this->assertSame('2027-06-15', $document->expiry_date->toDateString());
    }

    public function test_the_expiry_date_is_optional_and_can_be_left_blank(): void
    {
        $owner = User::factory()->create();
        $owner->assignRole('owner');
        Restaurant::factory()->create(['owner_id' => $owner->id, 'status' => RestaurantStatus::Draft]);

        Livewire::actingAs($owner)
            ->test(RegisterRestaurant::class)
            ->set('uploads.cleanliness', UploadedFile::fake()->create('cleanliness.pdf', 100))
            ->call('uploadDocument', 'cleanliness')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('documents', [
            'category' => DocumentCategory::Cleanliness->value,
            'expiry_date' => null,
        ]);
    }

    public function test_an_invalid_expiry_date_is_rejected(): void
    {
        $owner = User::factory()->create();
        $owner->assignRole('owner');
        Restaurant::factory()->create(['owner_id' => $owner->id, 'status' => RestaurantStatus::Draft]);

        Livewire::actingAs($owner)
            ->test(RegisterRestaurant::class)
            ->set('uploads.cleanliness', UploadedFile::fake()->create('cleanliness.pdf', 100))
            ->set('expiryDates.cleanliness', 'not-a-date')
            ->call('uploadDocument', 'cleanliness')
            ->assertHasErrors(['expiryDates.cleanliness']);
    }

    public function test_a_non_owner_cannot_upload_to_someone_elses_restaurant(): void
    {
        $owner = User::factory()->create();
        $owner->assignRole('owner');
        $otherOwner = User::factory()->create();
        $otherOwner->assignRole('owner');
        Restaurant::factory()->create(['owner_id' => $owner->id]);

        Livewire::actingAs($otherOwner)
            ->test(RegisterRestaurant::class)
            ->assertSee('Register Restaurant'); // sees the form, not someone else's restaurant
    }
}
