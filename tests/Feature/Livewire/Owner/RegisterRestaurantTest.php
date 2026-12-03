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

    public function test_fssai_license_is_required_but_format_is_not_enforced(): void
    {
        $owner = User::factory()->create();
        $owner->assignRole('owner');

        // Empty is still rejected.
        Livewire::actingAs($owner)
            ->test(RegisterRestaurant::class)
            ->set('name', 'Test Dhaba')
            ->set('address', '123 Marine Drive, Mumbai')
            ->set('fssai_license_no', '')
            ->set('category', 'North Indian')
            ->call('register')
            ->assertHasErrors(['fssai_license_no']);

        // A short, non-numeric value is now accepted (format relaxed for initial testing).
        Livewire::actingAs($owner)
            ->test(RegisterRestaurant::class)
            ->set('name', 'Test Dhaba')
            ->set('address', '123 Marine Drive, Mumbai')
            ->set('fssai_license_no', 'TEMP-123')
            ->set('category', 'North Indian')
            ->call('register')
            ->assertHasNoErrors(['fssai_license_no']);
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

    public function test_owner_can_edit_their_restaurant_details(): void
    {
        $owner = User::factory()->create();
        $owner->assignRole('owner');
        Restaurant::factory()->create(['owner_id' => $owner->id, 'name' => 'Old Name', 'category' => 'North Indian']);

        Livewire::actingAs($owner)
            ->test(RegisterRestaurant::class)
            ->call('startEditing')
            ->assertSet('name', 'Old Name')
            ->set('name', 'New Name')
            ->set('category', 'Cafe')
            ->call('updateDetails')
            ->assertSet('editingDetails', false)
            ->assertSee('New Name');

        $this->assertDatabaseHas('restaurants', [
            'owner_id' => $owner->id,
            'name' => 'New Name',
            'category' => 'Cafe',
        ]);
    }

    public function test_owner_can_open_the_public_profile_preview_panel_without_leaving_the_page(): void
    {
        $owner = User::factory()->create();
        $owner->assignRole('owner');
        Restaurant::factory()->create(['owner_id' => $owner->id]);

        Livewire::actingAs($owner)
            ->test(RegisterRestaurant::class)
            ->call('openPreview')
            ->assertSet('panel', 'preview')
            ->assertSee('Compliance Checklist');
    }

    public function test_owner_can_open_a_document_and_see_its_requirements(): void
    {
        $owner = User::factory()->create();
        $owner->assignRole('owner');
        Restaurant::factory()->create(['owner_id' => $owner->id]);

        Livewire::actingAs($owner)
            ->test(RegisterRestaurant::class)
            ->call('openDocument', 'fire_safety')
            ->assertSet('panel', 'document')
            ->assertSee('Fire Safety NOC')
            ->assertSee('Why this matters')
            ->assertSee('A No-Objection Certificate must be obtained from the local fire department before operating');
    }
}
