<?php

namespace Tests\Feature\Livewire\Owner;

use App\Livewire\Owner\DailyActivityLog;
use App\Models\HygieneActivityLog;
use App\Models\Restaurant;
use App\Models\User;
use App\Support\JpegExifWriter;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;
use Tests\TestCase;

class DailyActivityLogTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
    }

    /**
     * Builds a fake uploaded JPEG and, when requested, stamps it with a
     * real EXIF GPS + DateTimeOriginal payload via JpegExifWriter — the
     * same writer used to seed demo data — so the photo genuinely carries
     * the metadata the rule reads, rather than faking acceptance.
     */
    private function fakePhoto(bool $withExif): UploadedFile
    {
        $photo = UploadedFile::fake()->image('cleaning.jpg', 200, 200);

        if ($withExif) {
            $bytes = file_get_contents($photo->getRealPath());
            $withExifBytes = JpegExifWriter::embed($bytes, now(), 18.9548, 72.8324);
            file_put_contents($photo->getRealPath(), $withExifBytes);
        }

        return $photo;
    }

    public function test_an_owner_with_no_restaurant_gets_a_404(): void
    {
        $owner = User::factory()->create();
        $owner->assignRole('owner');

        $this->actingAs($owner)
            ->get(route('restaurant.activity-log'))
            ->assertNotFound();
    }

    public function test_owner_can_log_an_activity_with_a_properly_tagged_photo(): void
    {
        $owner = User::factory()->create();
        $owner->assignRole('owner');
        $restaurant = Restaurant::factory()->create(['owner_id' => $owner->id]);

        Livewire::actingAs($owner)
            ->test(DailyActivityLog::class)
            ->set('uploads.kitchen_surface_cleaning', [$this->fakePhoto(withExif: true)])
            ->call('logActivity', 'kitchen_surface_cleaning')
            ->assertHasNoErrors();

        $log = HygieneActivityLog::where('restaurant_id', $restaurant->id)->first();

        $this->assertNotNull($log);
        $this->assertSame('kitchen_surface_cleaning', $log->activity_type->value);
        $this->assertCount(1, $log->photos);
        $this->assertNotNull($log->photos->first()->taken_at);
        $this->assertNotNull($log->photos->first()->latitude);
    }

    public function test_a_photo_without_gps_or_timestamp_is_rejected(): void
    {
        $owner = User::factory()->create();
        $owner->assignRole('owner');
        Restaurant::factory()->create(['owner_id' => $owner->id]);

        Livewire::actingAs($owner)
            ->test(DailyActivityLog::class)
            ->set('uploads.kitchen_surface_cleaning', [$this->fakePhoto(withExif: false)])
            ->call('logActivity', 'kitchen_surface_cleaning')
            ->assertHasErrors(['uploads.kitchen_surface_cleaning.0']);

        $this->assertDatabaseCount('hygiene_activity_logs', 0);
    }

    public function test_logging_the_same_activity_again_the_same_day_adds_to_the_existing_entry(): void
    {
        $owner = User::factory()->create();
        $owner->assignRole('owner');
        Restaurant::factory()->create(['owner_id' => $owner->id]);

        $component = Livewire::actingAs($owner)->test(DailyActivityLog::class);

        $component->set('uploads.kitchen_surface_cleaning', [$this->fakePhoto(withExif: true)])
            ->call('logActivity', 'kitchen_surface_cleaning')
            ->assertHasNoErrors();

        $component->set('uploads.kitchen_surface_cleaning', [$this->fakePhoto(withExif: true)])
            ->call('logActivity', 'kitchen_surface_cleaning')
            ->assertHasNoErrors();

        $this->assertDatabaseCount('hygiene_activity_logs', 1);
        $this->assertDatabaseCount('hygiene_activity_photos', 2);
    }
}
