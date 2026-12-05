<?php

namespace Tests\Feature;

use App\Enums\RestaurantStatus;
use App\Models\Restaurant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RestaurantQrCodeControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_guest_can_download_the_qr_code_for_a_verified_restaurant(): void
    {
        $restaurant = Restaurant::factory()->create(['status' => RestaurantStatus::Verified]);

        $response = $this->get(route('restaurants.qr-code', $restaurant));

        $response->assertOk();
        $response->assertHeader('content-type', 'image/svg+xml');
        $this->assertStringContainsString('<svg', $response->streamedContent());
    }

    public function test_an_unverified_restaurants_qr_code_404s(): void
    {
        $restaurant = Restaurant::factory()->create(['status' => RestaurantStatus::Draft]);

        $this->get(route('restaurants.qr-code', $restaurant))->assertNotFound();
    }
}
