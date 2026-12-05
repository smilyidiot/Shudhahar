<?php

namespace Tests\Feature\Livewire;

use App\Enums\RestaurantStatus;
use App\Livewire\RestaurantDirectory;
use App\Models\Restaurant;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class RestaurantDirectoryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
    }

    public function test_guest_cannot_view_the_directory(): void
    {
        $this->get(route('restaurants.directory'))->assertRedirect(route('login'));
    }

    public function test_any_authenticated_role_can_view_the_directory(): void
    {
        foreach (['officer', 'owner', 'admin'] as $role) {
            $user = User::factory()->create();
            $user->assignRole($role);

            $this->actingAs($user)
                ->get(route('restaurants.directory'))
                ->assertOk();
        }
    }

    public function test_directory_shows_both_verified_and_unverified_restaurants(): void
    {
        $user = User::factory()->create();
        $user->assignRole('admin');
        Restaurant::factory()->create(['name' => 'Verified Dhaba', 'status' => RestaurantStatus::Verified]);
        Restaurant::factory()->create(['name' => 'Draft Dhaba', 'status' => RestaurantStatus::Draft]);

        Livewire::actingAs($user)
            ->test(RestaurantDirectory::class)
            ->assertSee('Verified Dhaba')
            ->assertSee('Draft Dhaba');
    }

    public function test_a_non_privileged_user_also_sees_both_verified_and_unverified_restaurants(): void
    {
        $otherUser = User::factory()->create();
        $otherUser->assignRole('owner');
        Restaurant::factory()->create(['name' => 'Verified Dhaba', 'status' => RestaurantStatus::Verified]);
        Restaurant::factory()->create(['name' => 'Draft Dhaba', 'status' => RestaurantStatus::Draft]);

        Livewire::actingAs($otherUser)
            ->test(RestaurantDirectory::class)
            ->assertSee('Verified Dhaba')
            ->assertSee('Draft Dhaba')
            ->set('tab', 'verified')
            ->assertSee('Verified Dhaba')
            ->assertDontSee('Draft Dhaba');
    }

    public function test_a_non_privileged_user_sees_the_preview_panel_for_a_verified_restaurant(): void
    {
        $otherUser = User::factory()->create();
        $otherUser->assignRole('owner');
        $restaurant = Restaurant::factory()->create(['status' => RestaurantStatus::Verified]);

        Livewire::actingAs($otherUser)
            ->test(RestaurantDirectory::class)
            ->call('selectRestaurant', $restaurant->id)
            ->assertSee('Compliance Checklist');
    }

    public function test_tabs_filter_by_status(): void
    {
        $user = User::factory()->create();
        $user->assignRole('admin');
        Restaurant::factory()->create(['name' => 'Verified Dhaba', 'status' => RestaurantStatus::Verified]);
        Restaurant::factory()->create(['name' => 'Draft Dhaba', 'status' => RestaurantStatus::Draft]);

        Livewire::actingAs($user)
            ->test(RestaurantDirectory::class)
            ->set('tab', 'verified')
            ->assertSee('Verified Dhaba')
            ->assertDontSee('Draft Dhaba');

        Livewire::actingAs($user)
            ->test(RestaurantDirectory::class)
            ->set('tab', 'unverified')
            ->assertDontSee('Verified Dhaba')
            ->assertSee('Draft Dhaba');
    }

    public function test_officer_sees_the_review_tool_in_the_drawer(): void
    {
        $officer = User::factory()->create();
        $officer->assignRole('officer');
        $restaurant = Restaurant::factory()->create(['status' => RestaurantStatus::PendingReview]);

        Livewire::actingAs($officer)
            ->test(RestaurantDirectory::class)
            ->call('selectRestaurant', $restaurant->id)
            ->assertSee('Documents'); // the officer review component's section heading
    }

    public function test_other_users_see_the_public_profile_for_a_verified_restaurant(): void
    {
        $adminUser = User::factory()->create();
        $adminUser->assignRole('admin');
        $restaurant = Restaurant::factory()->create(['status' => RestaurantStatus::Verified]);

        Livewire::actingAs($adminUser)
            ->test(RestaurantDirectory::class)
            ->call('selectRestaurant', $restaurant->id)
            ->assertSee('Compliance Checklist')
            ->assertDontSee('Preview mode');
    }

    public function test_other_users_get_a_graceful_message_for_an_unverified_restaurant_they_dont_own(): void
    {
        $adminUser = User::factory()->create();
        $adminUser->assignRole('admin');
        $restaurant = Restaurant::factory()->create(['status' => RestaurantStatus::PendingReview]);

        Livewire::actingAs($adminUser)
            ->test(RestaurantDirectory::class)
            ->call('selectRestaurant', $restaurant->id)
            ->assertOk()
            ->assertSee('available once this restaurant has been verified');
    }

    public function test_owner_sees_a_manage_link_for_their_own_restaurant(): void
    {
        $owner = User::factory()->create();
        $owner->assignRole('owner');
        $restaurant = Restaurant::factory()->create(['owner_id' => $owner->id, 'status' => RestaurantStatus::Draft]);

        Livewire::actingAs($owner)
            ->test(RestaurantDirectory::class)
            ->call('selectRestaurant', $restaurant->id)
            ->assertSee('This is your restaurant');
    }
}
