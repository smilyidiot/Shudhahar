<?php

namespace Tests\Feature\Livewire\Dashboard;

use App\Enums\RestaurantStatus;
use App\Livewire\Dashboard\Overview;
use App\Models\Restaurant;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class OverviewTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
    }

    public function test_officer_dashboard_lists_every_restaurant_by_default(): void
    {
        $officer = User::factory()->create();
        $officer->assignRole('officer');
        Restaurant::factory()->create(['name' => 'Verified Dhaba', 'status' => RestaurantStatus::Verified]);
        Restaurant::factory()->create(['name' => 'Draft Dhaba', 'status' => RestaurantStatus::Draft]);

        Livewire::actingAs($officer)
            ->test(Overview::class)
            ->assertSee('Verified Dhaba')
            ->assertSee('Draft Dhaba');
    }

    public function test_the_unverified_stat_card_filters_to_everything_but_verified(): void
    {
        $officer = User::factory()->create();
        $officer->assignRole('officer');
        Restaurant::factory()->create(['name' => 'Verified Dhaba', 'status' => RestaurantStatus::Verified]);
        Restaurant::factory()->create(['name' => 'Draft Dhaba', 'status' => RestaurantStatus::Draft]);
        Restaurant::factory()->create(['name' => 'Pending Dhaba', 'status' => RestaurantStatus::PendingReview]);

        Livewire::actingAs($officer)
            ->test(Overview::class)
            ->call('setOfficerFilter', 'unverified')
            ->assertDontSee('Verified Dhaba')
            ->assertSee('Draft Dhaba')
            ->assertSee('Pending Dhaba');
    }

    public function test_the_approved_stat_card_filters_to_verified_only(): void
    {
        $officer = User::factory()->create();
        $officer->assignRole('officer');
        Restaurant::factory()->create(['name' => 'Verified Dhaba', 'status' => RestaurantStatus::Verified]);
        Restaurant::factory()->create(['name' => 'Draft Dhaba', 'status' => RestaurantStatus::Draft]);

        Livewire::actingAs($officer)
            ->test(Overview::class)
            ->call('setOfficerFilter', 'approved')
            ->assertSee('Verified Dhaba')
            ->assertDontSee('Draft Dhaba');
    }
}
