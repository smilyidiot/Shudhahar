<?php

namespace Tests\Feature\Livewire\Public;

use App\Enums\RestaurantStatus;
use App\Livewire\Public\SearchRestaurants;
use App\Models\Restaurant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class SearchRestaurantsTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_can_view_verified_restaurants_without_logging_in(): void
    {
        Restaurant::factory()->create(['name' => 'Verified Dhaba', 'status' => RestaurantStatus::Verified]);

        $this->get(route('restaurants.index'))->assertOk()->assertSee('Verified Dhaba');
    }

    public function test_draft_and_pending_restaurants_are_not_shown(): void
    {
        Restaurant::factory()->create(['name' => 'Draft Dhaba', 'status' => RestaurantStatus::Draft]);
        Restaurant::factory()->create(['name' => 'Pending Dhaba', 'status' => RestaurantStatus::PendingReview]);
        Restaurant::factory()->create(['name' => 'Rejected Dhaba', 'status' => RestaurantStatus::Rejected]);

        Livewire::test(SearchRestaurants::class)
            ->assertDontSee('Draft Dhaba')
            ->assertDontSee('Pending Dhaba')
            ->assertDontSee('Rejected Dhaba');
    }

    public function test_search_filters_by_name(): void
    {
        Restaurant::factory()->create(['name' => 'Trishna Seafood House', 'status' => RestaurantStatus::Verified]);
        Restaurant::factory()->create(['name' => 'Bademiya Kebab Corner', 'status' => RestaurantStatus::Verified]);

        Livewire::test(SearchRestaurants::class)
            ->set('search', 'Trishna')
            ->assertSee('Trishna Seafood House')
            ->assertDontSee('Bademiya Kebab Corner');
    }

    public function test_category_filter_works(): void
    {
        Restaurant::factory()->create(['name' => 'Seafood Place', 'category' => 'Seafood', 'status' => RestaurantStatus::Verified]);
        Restaurant::factory()->create(['name' => 'Bakery Place', 'category' => 'Bakery', 'status' => RestaurantStatus::Verified]);

        Livewire::test(SearchRestaurants::class)
            ->set('category', 'Seafood')
            ->assertSee('Seafood Place')
            ->assertDontSee('Bakery Place');
    }
}
