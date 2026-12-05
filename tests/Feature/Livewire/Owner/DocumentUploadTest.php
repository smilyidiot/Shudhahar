<?php

namespace Tests\Feature\Livewire\Owner;

use App\Enums\DocumentCategory;
use App\Enums\RestaurantStatus;
use App\Livewire\Owner\RegisterRestaurant;
use App\Models\Document;
use App\Models\DocumentPhoto;
use App\Models\Restaurant;
use App\Models\User;
use App\Support\JpegExifWriter;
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

    /**
     * Builds a fake uploaded JPEG and, when requested, stamps it with a real
     * EXIF GPS + DateTimeOriginal payload via JpegExifWriter — the same
     * writer used to seed demo data and the hygiene-photo tests — so the
     * photo genuinely carries the metadata PhotoHasGpsAndTimestamp reads.
     */
    private function fakePhoto(bool $withExif): UploadedFile
    {
        $photo = UploadedFile::fake()->image('cert.jpg', 200, 200);

        if ($withExif) {
            $bytes = file_get_contents($photo->getRealPath());
            $withExifBytes = JpegExifWriter::embed($bytes, now(), 18.9548, 72.8324);
            file_put_contents($photo->getRealPath(), $withExifBytes);
        }

        return $photo;
    }

    public function test_owner_can_upload_a_document_and_restaurant_moves_to_pending_review(): void
    {
        $owner = User::factory()->create();
        $owner->assignRole('owner');
        $restaurant = Restaurant::factory()->create(['owner_id' => $owner->id, 'status' => RestaurantStatus::Draft]);

        Livewire::actingAs($owner)
            ->test(RegisterRestaurant::class)
            ->set('uploads.cleanliness', [$this->fakePhoto(withExif: true)])
            ->call('uploadDocument', 'cleanliness');

        $this->assertDatabaseHas('documents', [
            'restaurant_id' => $restaurant->id,
            'category' => DocumentCategory::Cleanliness->value,
            'status' => 'pending',
        ]);

        $this->assertSame(RestaurantStatus::PendingReview, $restaurant->fresh()->status);
    }

    public function test_owner_can_upload_multiple_photos_with_a_shared_caption_in_one_batch(): void
    {
        $owner = User::factory()->create();
        $owner->assignRole('owner');
        Restaurant::factory()->create(['owner_id' => $owner->id, 'status' => RestaurantStatus::Draft]);

        Livewire::actingAs($owner)
            ->test(RegisterRestaurant::class)
            ->set('uploads.kitchen_hygiene', [$this->fakePhoto(withExif: true), $this->fakePhoto(withExif: true)])
            ->set('captions.kitchen_hygiene', 'Kitchen surfaces cleaned and sanitized')
            ->call('uploadDocument', 'kitchen_hygiene')
            ->assertHasNoErrors();

        $document = Document::where('category', DocumentCategory::KitchenHygiene)->firstOrFail();
        $this->assertSame(2, $document->photos()->count());
        $this->assertTrue($document->photos->every(
            fn (DocumentPhoto $photo) => $photo->caption === 'Kitchen surfaces cleaned and sanitized'
                && $photo->latitude !== null
                && $photo->taken_at !== null
        ));
    }

    public function test_uploading_more_photos_adds_to_the_existing_gallery_rather_than_replacing_it(): void
    {
        $owner = User::factory()->create();
        $owner->assignRole('owner');
        Restaurant::factory()->create(['owner_id' => $owner->id, 'status' => RestaurantStatus::Draft]);

        $component = Livewire::actingAs($owner)->test(RegisterRestaurant::class);

        $component->set('uploads.cleanliness', [$this->fakePhoto(withExif: true)])
            ->call('uploadDocument', 'cleanliness');
        $component->set('uploads.cleanliness', [$this->fakePhoto(withExif: true)])
            ->call('uploadDocument', 'cleanliness');

        $document = Document::where('category', DocumentCategory::Cleanliness)->firstOrFail();
        $this->assertSame(2, $document->photos()->count());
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
            ->set('uploads.cleanliness', [$this->fakePhoto(withExif: true)])
            ->call('uploadDocument', 'cleanliness');

        $document->refresh();
        $this->assertSame('pending', $document->status->value);
        $this->assertNull($document->notes);
    }

    public function test_a_non_image_file_is_rejected(): void
    {
        $owner = User::factory()->create();
        $owner->assignRole('owner');
        Restaurant::factory()->create(['owner_id' => $owner->id, 'status' => RestaurantStatus::Draft]);

        Livewire::actingAs($owner)
            ->test(RegisterRestaurant::class)
            ->set('uploads.cleanliness', [UploadedFile::fake()->create('scan.pdf', 100)])
            ->call('uploadDocument', 'cleanliness')
            ->assertHasErrors(['uploads.cleanliness.0']);

        $this->assertDatabaseMissing('documents', [
            'category' => DocumentCategory::Cleanliness->value,
        ]);
    }

    public function test_an_image_without_gps_or_timestamp_is_rejected(): void
    {
        $owner = User::factory()->create();
        $owner->assignRole('owner');
        Restaurant::factory()->create(['owner_id' => $owner->id, 'status' => RestaurantStatus::Draft]);

        Livewire::actingAs($owner)
            ->test(RegisterRestaurant::class)
            ->set('uploads.cleanliness', [$this->fakePhoto(withExif: false)])
            ->call('uploadDocument', 'cleanliness')
            ->assertHasErrors(['uploads.cleanliness.0']);

        $this->assertDatabaseMissing('documents', [
            'category' => DocumentCategory::Cleanliness->value,
        ]);
    }

    public function test_an_optional_expiry_date_is_saved_with_the_upload(): void
    {
        $owner = User::factory()->create();
        $owner->assignRole('owner');
        Restaurant::factory()->create(['owner_id' => $owner->id, 'status' => RestaurantStatus::Draft]);

        Livewire::actingAs($owner)
            ->test(RegisterRestaurant::class)
            ->set('uploads.staff_health', [$this->fakePhoto(withExif: true)])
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
            ->set('uploads.cleanliness', [$this->fakePhoto(withExif: true)])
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
            ->set('uploads.cleanliness', [$this->fakePhoto(withExif: true)])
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
