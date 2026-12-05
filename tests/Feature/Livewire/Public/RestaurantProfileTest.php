<?php

namespace Tests\Feature\Livewire\Public;

use App\Enums\DocumentCategory;
use App\Enums\RestaurantStatus;
use App\Models\Document;
use App\Models\Restaurant;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RestaurantProfileTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
    }

    public function test_guest_can_view_a_verified_restaurant_profile(): void
    {
        $restaurant = Restaurant::factory()->create([
            'name' => 'Trishna Seafood House',
            'status' => RestaurantStatus::Verified,
            'rating' => 5,
        ]);

        $this->get(route('restaurants.show', $restaurant))
            ->assertOk()
            ->assertSee('Trishna Seafood House')
            ->assertSee('Verified');
    }

    public function test_draft_restaurant_profile_404s_for_everyone(): void
    {
        $restaurant = Restaurant::factory()->create(['status' => RestaurantStatus::Draft]);

        $this->get(route('restaurants.show', $restaurant))->assertNotFound();
    }

    public function test_pending_review_restaurant_profile_404s(): void
    {
        $restaurant = Restaurant::factory()->create(['status' => RestaurantStatus::PendingReview]);

        $this->get(route('restaurants.show', $restaurant))->assertNotFound();
    }

    public function test_profile_shows_approved_categories_only_never_raw_files(): void
    {
        $restaurant = Restaurant::factory()->create(['status' => RestaurantStatus::Verified]);

        Document::factory()->create([
            'restaurant_id' => $restaurant->id,
            'category' => DocumentCategory::Cleanliness,
            'status' => 'approved',
            'file_path' => 'documents/secret-owner-upload.pdf',
        ]);
        Document::factory()->create([
            'restaurant_id' => $restaurant->id,
            'category' => DocumentCategory::PestControl,
            'status' => 'pending',
        ]);

        $response = $this->get(route('restaurants.show', $restaurant));

        $response->assertSee(DocumentCategory::Cleanliness->label());
        $response->assertSee(DocumentCategory::PestControl->label());
        $response->assertDontSee('secret-owner-upload.pdf');
    }

    public function test_profile_shows_certificate_validity_without_exposing_the_file(): void
    {
        $restaurant = Restaurant::factory()->create(['status' => RestaurantStatus::Verified]);

        Document::factory()->create([
            'restaurant_id' => $restaurant->id,
            'category' => DocumentCategory::Cleanliness,
            'status' => 'approved',
            'expiry_date' => now()->addDays(5),
            'file_path' => 'documents/secret-owner-upload.pdf',
        ]);

        $response = $this->get(route('restaurants.show', $restaurant));

        $response->assertSee('Expiring soon');
        $response->assertDontSee('secret-owner-upload.pdf');
    }

    public function test_profile_shows_a_share_qr_code_for_a_verified_restaurant(): void
    {
        $restaurant = Restaurant::factory()->create(['status' => RestaurantStatus::Verified]);

        $this->get(route('restaurants.show', $restaurant))
            ->assertOk()
            ->assertSee('Share This Restaurant')
            ->assertSee(route('restaurants.qr-code', $restaurant), false);
    }

    public function test_preview_of_an_unverified_restaurant_has_no_share_qr_code(): void
    {
        $officer = User::factory()->create();
        $officer->assignRole('officer');
        $restaurant = Restaurant::factory()->create(['status' => RestaurantStatus::PendingReview]);

        $this->actingAs($officer)
            ->get(route('restaurants.show', $restaurant))
            ->assertOk()
            ->assertDontSee('Share This Restaurant');
    }

    public function test_officer_can_preview_an_unverified_restaurant_profile(): void
    {
        $officer = User::factory()->create();
        $officer->assignRole('officer');
        $restaurant = Restaurant::factory()->create(['name' => 'Not Yet Verified Dhaba', 'status' => RestaurantStatus::PendingReview]);

        $this->actingAs($officer)
            ->get(route('restaurants.show', $restaurant))
            ->assertOk()
            ->assertSee('Not Yet Verified Dhaba')
            ->assertSee('Preview mode');
    }

    public function test_owner_can_preview_their_own_unverified_restaurant_profile(): void
    {
        $owner = User::factory()->create();
        $owner->assignRole('owner');
        $restaurant = Restaurant::factory()->create(['owner_id' => $owner->id, 'status' => RestaurantStatus::Draft]);

        $this->actingAs($owner)
            ->get(route('restaurants.show', $restaurant))
            ->assertOk()
            ->assertSee('Preview mode');
    }

    public function test_a_different_authenticated_user_cannot_preview_an_unverified_restaurant(): void
    {
        $owner = User::factory()->create();
        $owner->assignRole('owner');
        $otherOwner = User::factory()->create();
        $otherOwner->assignRole('owner');
        $restaurant = Restaurant::factory()->create(['owner_id' => $owner->id, 'status' => RestaurantStatus::Draft]);

        $this->actingAs($otherOwner)
            ->get(route('restaurants.show', $restaurant))
            ->assertNotFound();
    }
}
