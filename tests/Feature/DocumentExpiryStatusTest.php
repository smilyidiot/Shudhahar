<?php

namespace Tests\Feature;

use App\Models\Document;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DocumentExpiryStatusTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_document_with_no_expiry_date_has_no_expiry_status(): void
    {
        $document = Document::factory()->create(['expiry_date' => null]);

        $this->assertNull($document->expiry_status);
    }

    public function test_a_future_expiry_date_beyond_30_days_is_valid(): void
    {
        $document = Document::factory()->create(['expiry_date' => now()->addDays(60)]);

        $this->assertSame('valid', $document->expiry_status);
    }

    public function test_a_future_expiry_date_within_30_days_is_expiring_soon(): void
    {
        $document = Document::factory()->create(['expiry_date' => now()->addDays(10)]);

        $this->assertSame('expiring_soon', $document->expiry_status);
    }

    public function test_a_past_expiry_date_is_expired(): void
    {
        $document = Document::factory()->create(['expiry_date' => now()->subDays(5)]);

        $this->assertSame('expired', $document->expiry_status);
    }
}
