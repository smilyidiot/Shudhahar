<?php

namespace Tests\Feature\Livewire\Public;

use App\Enums\DocumentCategory;
use App\Enums\HygieneActivityType;
use App\Enums\RestaurantStatus;
use App\Livewire\Public\RestaurantProfile;
use App\Models\Document;
use App\Models\DocumentPhoto;
use App\Models\HygieneActivityLog;
use App\Models\Restaurant;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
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

    public function test_profile_shows_all_submitted_categories_and_their_photo_evidence(): void
    {
        $restaurant = Restaurant::factory()->create(['status' => RestaurantStatus::Verified]);

        $document = Document::factory()->create([
            'restaurant_id' => $restaurant->id,
            'category' => DocumentCategory::Cleanliness,
            'status' => 'approved',
        ]);
        DocumentPhoto::factory()->create([
            'document_id' => $document->id,
            'file_path' => 'documents/secret-owner-upload.jpg',
            'caption' => 'Dining area cleaned and sanitized',
        ]);
        Document::factory()->create([
            'restaurant_id' => $restaurant->id,
            'category' => DocumentCategory::PestControl,
            'status' => 'pending',
        ]);

        $response = $this->get(route('restaurants.show', $restaurant));

        $response->assertSee(DocumentCategory::Cleanliness->label());
        $response->assertSee(DocumentCategory::PestControl->label());
        $response->assertSee('Dining area cleaned and sanitized');
        // The raw storage path is never printed — photos are served through
        // the document-photos route, keyed by the photo's id, not its path.
        $response->assertDontSee('secret-owner-upload.jpg');
    }

    public function test_profile_shows_certificate_validity_without_exposing_the_file(): void
    {
        $restaurant = Restaurant::factory()->create(['status' => RestaurantStatus::Verified]);

        $document = Document::factory()->create([
            'restaurant_id' => $restaurant->id,
            'category' => DocumentCategory::Cleanliness,
            'status' => 'approved',
            'expiry_date' => now()->addDays(5),
        ]);
        DocumentPhoto::factory()->create([
            'document_id' => $document->id,
            'file_path' => 'documents/secret-owner-upload.jpg',
        ]);

        $response = $this->get(route('restaurants.show', $restaurant));

        $response->assertSee('Expiring soon');
        $response->assertDontSee('secret-owner-upload.jpg');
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

    public function test_profile_shows_daily_hygiene_log_with_done_today_status(): void
    {
        $restaurant = Restaurant::factory()->create(['status' => RestaurantStatus::Verified]);
        $owner = User::factory()->create();

        HygieneActivityLog::factory()->create([
            'restaurant_id' => $restaurant->id,
            'activity_type' => HygieneActivityType::KitchenSurfaceCleaning,
            'performed_by' => $owner->id,
            'performed_at' => now(),
        ]);

        // Kitchen Surface Cleaning's evidence lives under the Kitchen Hygiene
        // compliance category in the new two-panel layout — select it first.
        Livewire::test(RestaurantProfile::class, ['restaurant' => $restaurant])
            ->call('selectCategory', DocumentCategory::KitchenHygiene->value)
            ->assertSee('Daily Activities')
            ->assertSee(HygieneActivityType::KitchenSurfaceCleaning->label())
            ->assertSee('Done today')
            ->assertSee('Pending today');
    }

    public function test_rejected_category_status_is_visible_to_a_public_guest(): void
    {
        $restaurant = Restaurant::factory()->create(['status' => RestaurantStatus::Verified]);

        Document::factory()->create([
            'restaurant_id' => $restaurant->id,
            'category' => DocumentCategory::PestControl,
            'status' => 'rejected',
            'notes' => 'Blurry photo, please resubmit.',
        ]);

        Livewire::test(RestaurantProfile::class, ['restaurant' => $restaurant])
            ->call('selectCategory', DocumentCategory::PestControl->value)
            ->assertSee('Rejected')
            ->assertDontSee('Blurry photo, please resubmit.');
    }

    public function test_owner_preview_sees_officer_remarks_on_a_rejected_category(): void
    {
        $owner = User::factory()->create();
        $owner->assignRole('owner');
        $restaurant = Restaurant::factory()->create(['owner_id' => $owner->id, 'status' => RestaurantStatus::PendingReview]);

        Document::factory()->create([
            'restaurant_id' => $restaurant->id,
            'category' => DocumentCategory::PestControl,
            'status' => 'rejected',
            'notes' => 'Blurry photo, please resubmit.',
        ]);

        Livewire::actingAs($owner)
            ->test(RestaurantProfile::class, ['restaurant' => $restaurant])
            ->call('selectCategory', DocumentCategory::PestControl->value)
            ->assertSee('Blurry photo, please resubmit.');
    }

    public function test_category_with_no_evidence_shows_an_empty_state(): void
    {
        $restaurant = Restaurant::factory()->create(['status' => RestaurantStatus::Verified]);

        Livewire::test(RestaurantProfile::class, ['restaurant' => $restaurant])
            ->call('selectCategory', DocumentCategory::FireSafety->value)
            ->assertSee('No evidence recorded yet for this category.');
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
