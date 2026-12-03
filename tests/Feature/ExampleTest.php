<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;


    public function test_guests_are_redirected_from_root_to_login(): void
    {
        $this->get('/')->assertRedirect('/login');
    }

    public function test_authenticated_users_are_redirected_from_root_to_dashboard(): void
    {
        $user = \App\Models\User::factory()->create();

        $this->actingAs($user)->get('/')->assertRedirect('/dashboard');
    }
}
