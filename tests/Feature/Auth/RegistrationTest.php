<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Volt\Volt;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered(): void
    {
        $response = $this->get('/register');

        $response
            ->assertOk()
            ->assertSeeVolt('pages.auth.register');
    }

    public function test_new_users_can_register(): void
    {
        $this->seed(RoleSeeder::class);

        $component = Volt::test('pages.auth.register')
            ->set('name', 'Test User')
            ->set('email', 'test@example.com')
            ->set('password', 'password')
            ->set('password_confirmation', 'password')
            ->set('role', 'owner');

        $component->call('register');

        $component->assertRedirect(route('dashboard', absolute: false));

        $this->assertAuthenticated();
        $this->assertTrue(User::whereEmail('test@example.com')->first()->hasRole('owner'));
    }

    public function test_registering_as_officer_or_admin_is_rejected(): void
    {
        $this->seed(RoleSeeder::class);

        foreach (['officer', 'admin'] as $disallowedRole) {
            $component = Volt::test('pages.auth.register')
                ->set('name', 'Test User')
                ->set('email', $disallowedRole.'@example.com')
                ->set('password', 'password')
                ->set('password_confirmation', 'password')
                ->set('role', $disallowedRole);

            $component->call('register');

            $component->assertHasErrors(['role']);
        }

        $this->assertGuest();
    }
}
