<?php

namespace Tests\Feature\Livewire\Officer;

use App\Enums\RestaurantStatus;
use App\Livewire\Officer\ReviewQueue;
use App\Models\Restaurant;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ReviewQueueTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
    }

    public function test_officer_sees_only_restaurants_pending_review(): void
    {
        $officer = User::factory()->create();
        $officer->assignRole('officer');

        $pending = Restaurant::factory()->create(['status' => RestaurantStatus::PendingReview, 'name' => 'Pending Dhaba']);
        Restaurant::factory()->create(['status' => RestaurantStatus::Draft, 'name' => 'Draft Dhaba']);
        Restaurant::factory()->create(['status' => RestaurantStatus::Verified, 'name' => 'Verified Dhaba']);

        Livewire::actingAs($officer)
            ->test(ReviewQueue::class)
            ->assertSee('Pending Dhaba')
            ->assertDontSee('Draft Dhaba')
            ->assertDontSee('Verified Dhaba');
    }

    public function test_a_non_officer_cannot_view_the_queue(): void
    {
        $owner = User::factory()->create();
        $owner->assignRole('owner');

        Livewire::actingAs($owner)
            ->test(ReviewQueue::class)
            ->assertForbidden();
    }
}
