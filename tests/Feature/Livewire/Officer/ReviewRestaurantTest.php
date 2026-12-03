<?php

namespace Tests\Feature\Livewire\Officer;

use App\Enums\DocumentCategory;
use App\Enums\RestaurantStatus;
use App\Livewire\Officer\ReviewRestaurant;
use App\Models\Document;
use App\Models\Restaurant;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ReviewRestaurantTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
    }

    public function test_officer_can_approve_a_document(): void
    {
        $officer = User::factory()->create();
        $officer->assignRole('officer');
        $restaurant = Restaurant::factory()->create(['status' => RestaurantStatus::PendingReview]);
        $document = Document::factory()->create([
            'restaurant_id' => $restaurant->id,
            'category' => DocumentCategory::Cleanliness,
            'status' => 'pending',
        ]);

        Livewire::actingAs($officer)
            ->test(ReviewRestaurant::class, ['restaurant' => $restaurant])
            ->call('approve', $document->id);

        $this->assertSame('approved', $document->fresh()->status->value);
    }

    public function test_rejecting_a_document_requires_a_reason(): void
    {
        $officer = User::factory()->create();
        $officer->assignRole('officer');
        $restaurant = Restaurant::factory()->create(['status' => RestaurantStatus::PendingReview]);
        $document = Document::factory()->create([
            'restaurant_id' => $restaurant->id,
            'category' => DocumentCategory::Cleanliness,
            'status' => 'pending',
        ]);

        Livewire::actingAs($officer)
            ->test(ReviewRestaurant::class, ['restaurant' => $restaurant])
            ->call('reject', $document->id)
            ->assertHasErrors(['notes.cleanliness']);

        $this->assertSame('pending', $document->fresh()->status->value);

        Livewire::actingAs($officer)
            ->test(ReviewRestaurant::class, ['restaurant' => $restaurant])
            ->set('notes.cleanliness', 'Photo is blurry, resubmit.')
            ->call('reject', $document->id);

        $document->refresh();
        $this->assertSame('rejected', $document->status->value);
        $this->assertSame('Photo is blurry, resubmit.', $document->notes);
    }

    public function test_officer_can_mark_verified_without_every_category_approved(): void
    {
        // Relaxed for initial build/testing: no longer requires all 8
        // categories approved first, only a rating.
        $officer = User::factory()->create();
        $officer->assignRole('officer');
        $restaurant = Restaurant::factory()->create(['status' => RestaurantStatus::PendingReview]);

        Document::factory()->create([
            'restaurant_id' => $restaurant->id,
            'category' => DocumentCategory::Cleanliness,
            'status' => 'approved',
        ]);

        Livewire::actingAs($officer)
            ->test(ReviewRestaurant::class, ['restaurant' => $restaurant])
            ->set('rating', 4)
            ->call('markVerified');

        $restaurant->refresh();
        $this->assertSame(RestaurantStatus::Verified, $restaurant->status);
        $this->assertSame(4, $restaurant->rating);
    }

    public function test_marking_verified_still_requires_a_rating(): void
    {
        $officer = User::factory()->create();
        $officer->assignRole('officer');
        $restaurant = Restaurant::factory()->create(['status' => RestaurantStatus::PendingReview]);

        Livewire::actingAs($officer)
            ->test(ReviewRestaurant::class, ['restaurant' => $restaurant])
            ->call('markVerified')
            ->assertHasErrors(['rating']);

        $this->assertSame(RestaurantStatus::PendingReview, $restaurant->fresh()->status);
    }

    public function test_a_non_officer_cannot_review_a_restaurant(): void
    {
        $owner = User::factory()->create();
        $owner->assignRole('owner');
        $restaurant = Restaurant::factory()->create();

        Livewire::actingAs($owner)
            ->test(ReviewRestaurant::class, ['restaurant' => $restaurant])
            ->assertForbidden();
    }

    public function test_the_full_page_view_defaults_to_the_first_submitted_document(): void
    {
        $officer = User::factory()->create();
        $officer->assignRole('officer');
        $restaurant = Restaurant::factory()->create(['status' => RestaurantStatus::PendingReview]);
        Document::factory()->create([
            'restaurant_id' => $restaurant->id,
            'category' => DocumentCategory::Cleanliness,
            'status' => 'pending',
        ]);

        Livewire::actingAs($officer)
            ->test(ReviewRestaurant::class, ['restaurant' => $restaurant])
            ->assertSet('panel', 'document')
            ->assertSet('activeCategoryValue', 'cleanliness')
            ->assertSee('Why this matters');
    }

    public function test_the_embedded_drawer_view_does_not_default_select_a_document(): void
    {
        $officer = User::factory()->create();
        $officer->assignRole('officer');
        $restaurant = Restaurant::factory()->create(['status' => RestaurantStatus::PendingReview]);
        Document::factory()->create([
            'restaurant_id' => $restaurant->id,
            'category' => DocumentCategory::Cleanliness,
            'status' => 'pending',
        ]);

        Livewire::actingAs($officer)
            ->test(ReviewRestaurant::class, ['restaurant' => $restaurant, 'embedded' => true])
            ->assertSet('panel', null);
    }
}
