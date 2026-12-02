<?php

namespace Tests\Feature\Livewire\Owner;

use App\Livewire\Owner\RegisterRestaurant;
use App\Models\Restaurant;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class RegisterRestaurantTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
    }

    public function test_owner_sees_the_registration_form_when_they_have_no_restaurant(): void
    {
        $owner = User::factory()->create();
        $owner->assignRole('owner');

        Livewire::actingAs($owner)
            ->test(RegisterRestaurant::class)
            ->assertSee('Register Restaurant');
    }

    public function test_owner_can_register_a_restaurant(): void
    {
        $owner = User::factory()->create();
        $owner->assignRole('owner');

        Livewire::actingAs($owner)
            ->test(RegisterRestaurant::class)
            ->set('name', 'Test Dhaba')
            ->set('address', '123 Marine Drive, Mumbai')
            ->set('fssai_license_no', '12345678901234')
            ->set('category', 'North Indian')
            ->call('register');

        $this->assertDatabaseHas('restaurants', [
            'owner_id' => $owner->id,
            'name' => 'Test Dhaba',
            'fssai_license_no' => '12345678901234',
            'status' => 'draft',
        ]);
    }

    public function test_registration_requires_a_valid_14_digit_fssai_license(): void
    {
        $owner = User::factory()->create();
        $owner->assignRole('owner');

        Livewire::actingAs($owner)
            ->test(RegisterRestaurant::class)
            ->set('name', 'Test Dhaba')
            ->set('address', '123 Marine Drive, Mumbai')
            ->set('fssai_license_no', '123') // too short
            ->set('category', 'North Indian')
            ->call('register')
            ->assertHasErrors(['fssai_license_no']);
    }

    public function test_owner_sees_their_existing_restaurant_instead_of_the_form(): void
    {
        $owner = User::factory()->create();
        $owner->assignRole('owner');
        $restaurant = Restaurant::factory()->create(['owner_id' => $owner->id, 'name' => 'Already Registered Dhaba']);

        Livewire::actingAs($owner)
            ->test(RegisterRestaurant::class)
            ->assertSee('Already Registered Dhaba')
            ->assertDontSee('Register Restaurant');

        $this->assertSame(1, Restaurant::where('owner_id', $owner->id)->count());
    }

    public function test_a_public_user_cannot_register_a_restaurant(): void
    {
        $publicUser = User::factory()->create();
        $publicUser->assignRole('public');

        Livewire::actingAs($publicUser)
            ->test(RegisterRestaurant::class)
            ->set('name', 'Test Dhaba')
            ->set('address', '123 Marine Drive, Mumbai')
            ->set('fssai_license_no', '12345678901234')
            ->set('category', 'North Indian')
            ->call('register')
            ->assertForbidden();
    }
}
