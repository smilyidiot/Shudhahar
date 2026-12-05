<?php

namespace Tests\Feature;

use App\Enums\RestaurantStatus;
use App\Models\HygieneActivityLog;
use App\Models\HygieneActivityPhoto;
use App\Models\Restaurant;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class HygieneActivityPhotoControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
    }

    private function photoFor(Restaurant $restaurant): HygieneActivityPhoto
    {
        Storage::fake('local');

        $log = HygieneActivityLog::factory()->create(['restaurant_id' => $restaurant->id]);
        $path = UploadedFile::fake()->image('cleaning.jpg')->store('hygiene-photos', 'local');

        return HygieneActivityPhoto::factory()->create([
            'hygiene_activity_log_id' => $log->id,
            'file_path' => $path,
        ]);
    }

    public function test_a_guest_can_view_a_photo_for_a_verified_restaurant(): void
    {
        $restaurant = Restaurant::factory()->create(['status' => RestaurantStatus::Verified]);
        $photo = $this->photoFor($restaurant);

        $this->get(route('hygiene-photos.show', $photo))->assertOk();
    }

    public function test_a_guest_cannot_view_a_photo_for_an_unverified_restaurant(): void
    {
        $restaurant = Restaurant::factory()->create(['status' => RestaurantStatus::PendingReview]);
        $photo = $this->photoFor($restaurant);

        $this->get(route('hygiene-photos.show', $photo))->assertNotFound();
    }

    public function test_the_owner_can_preview_their_own_unverified_restaurants_photo(): void
    {
        $owner = User::factory()->create();
        $owner->assignRole('owner');
        $restaurant = Restaurant::factory()->create(['owner_id' => $owner->id, 'status' => RestaurantStatus::Draft]);
        $photo = $this->photoFor($restaurant);

        $this->actingAs($owner)
            ->get(route('hygiene-photos.show', $photo))
            ->assertOk();
    }
}
