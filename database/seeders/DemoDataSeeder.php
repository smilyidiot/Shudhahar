<?php

namespace Database\Seeders;

use App\Enums\DocumentCategory;
use App\Enums\DocumentStatus;
use App\Enums\HygieneActivityType;
use App\Enums\RestaurantStatus;
use App\Models\Document;
use App\Models\DocumentPhoto;
use App\Models\HygieneActivityLog;
use App\Models\HygieneActivityPhoto;
use App\Models\Restaurant;
use App\Models\User;
use App\Support\JpegExifWriter;
use App\Support\PhotoExifData;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

/**
 * Demo/dummy data so the app doesn't look empty while showing it around.
 * Safe to re-run: owners and restaurants are keyed by email/FSSAI number.
 * Kept deliberately small (3 restaurants) rather than the larger dataset
 * this used to seed — easier to reason about while the daily-hygiene-log
 * feature (Phase 2) is still new.
 *
 * Cover photos are generic placeholder images (Lorem Picsum, backed by
 * freely-licensed Unsplash photos) — not real photos of these restaurants.
 * Hygiene-log photos and compliance-document evidence photos, by contrast,
 * are both real photographs stamped with this seeder's own GPS + timestamp
 * EXIF data via JpegExifWriter so they pass the same PhotoHasGpsAndTimestamp
 * validation a real upload would (see seedHygieneLogs()/seedDocumentPhotos()).
 * Compliance documents are images, not PDFs, for exactly that reason — the
 * validation (and a real inspection) needs a photo's own EXIF, which a
 * scanned PDF can't carry. These evidence photos are public once a
 * restaurant is verified, same as hygiene-log photos (see
 * DocumentPhotoFileController).
 *
 * Run with: php artisan db:seed --class=DemoDataSeeder
 */
class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(RoleSeeder::class);

        $owners = collect([
            ['email' => 'owner-rohan@example.com', 'name' => 'Rohan Mehta'],
            ['email' => 'owner-modakam@example.com', 'name' => 'Sanjay Kulkarni'],
            ['email' => 'owner-utsav@example.com', 'name' => 'Anjali Desai'],
        ])->map(function (array $data) {
            $owner = User::firstOrCreate(
                ['email' => $data['email']],
                ['name' => $data['name'], 'password' => bcrypt('password')]
            );
            $owner->syncRoles(['owner']);

            return $owner;
        });

        // Verified: Trishna Seafood House — all 8 categories approved.
        $trishna = $this->upsertRestaurant('11223344556677', [
            'owner_id' => $owners[0]->id,
            'name' => 'Trishna Seafood House',
            'address' => 'Kala Ghoda, Fort, Mumbai, 400001',
            'category' => 'Seafood',
            'cover_image' => 'covers/trishna.jpg',
            'lat' => 18.9281,
            'lng' => 72.8321,
        ], RestaurantStatus::Verified, 5);
        $this->approveAllDocuments($trishna);
        $this->seedHygieneLogs($trishna, $owners[0], [
            'kitchen_surface_cleaning' => now()->setTime(8, 15),
            'utensil_sanitization' => now()->setTime(9, 40),
            'pest_control_check' => now()->setTime(7, 30),
            'waste_disposal' => now()->subDay()->setTime(21, 0),
        ]);

        // Verified: Modakam — all 8 categories approved.
        $modakam = $this->upsertRestaurant('DEMO-FSSAI-001', [
            'owner_id' => $owners[1]->id,
            'name' => 'Modakam',
            'address' => '8/1, Kamana CHS, S K Bole Marg, near Siddhivinayak Temple, Prabhadevi, Mumbai, Maharashtra 400025',
            'phone' => '+91 22 2422 1012',
            'description' => 'Pure vegetarian eatery near Siddhivinayak Temple, known for its giant 1kg modak during Ganesh festival alongside Maharashtrian, South Indian and Punjabi fare.',
            'category' => 'Maharashtrian',
            'cover_image' => 'covers/modakam.jpg',
            'lat' => 19.0176,
            'lng' => 72.8296,
        ], RestaurantStatus::Verified, 5);
        $this->approveAllDocuments($modakam);
        $this->seedHygieneLogs($modakam, $owners[1], [
            'kitchen_surface_cleaning' => now()->setTime(7, 45),
            'water_tank_cleaning' => now()->setTime(6, 50),
            'staff_hygiene_check' => now()->setTime(8, 0),
        ]);

        // Pending review: Utsav Restaurant — mixed pending/approved, kept
        // unverified so the officer-review flow is still demoable.
        $utsav = $this->upsertRestaurant('DEMO-FSSAI-003', [
            'owner_id' => $owners[2]->id,
            'name' => 'Utsav Restaurant',
            'address' => 'Ravindra Natya Mandir, Sayani Marg, near ICICI Bank, Prabhadevi, Mumbai, Maharashtra 400025',
            'phone' => '+91 22 2432 7788',
            'description' => 'Pure-veg multicuisine restaurant next to Ravindra Natya Mandir, serving thalis, biryani and fast food.',
            'category' => 'Multicuisine',
            'cover_image' => 'covers/utsav.jpg',
            'lat' => 19.0135,
            'lng' => 72.8280,
        ], RestaurantStatus::PendingReview);
        foreach (DocumentCategory::cases() as $i => $category) {
            $document = $this->upsertDocument($utsav, $category, $i < 5 ? DocumentStatus::Approved : DocumentStatus::Pending);
            $this->seedDocumentPhotos($utsav, $document, $category);
        }
        $this->seedHygieneLogs($utsav, $owners[2], [
            'utensil_sanitization' => now()->setTime(9, 10),
            'waste_disposal' => now()->setTime(10, 5),
        ]);
    }

    /**
     * @param  array<string, mixed>  $attributes  fillable fields only
     */
    private function upsertRestaurant(string $fssaiLicenseNo, array $attributes, RestaurantStatus $status, ?int $rating = null): Restaurant
    {
        $restaurant = Restaurant::updateOrCreate(
            ['fssai_license_no' => $fssaiLicenseNo],
            $attributes + ['fssai_license_no' => $fssaiLicenseNo]
        );

        // 'status'/'rating' aren't mass-assignable, set directly instead.
        $restaurant->status = $status;
        $restaurant->rating = $rating;
        $restaurant->save();

        return $restaurant;
    }

    private function upsertDocument(Restaurant $restaurant, DocumentCategory $category, DocumentStatus $status, ?string $notes = null, ?string $expiryDate = null): Document
    {
        $document = Document::updateOrCreate(
            ['restaurant_id' => $restaurant->id, 'category' => $category],
            ['expiry_date' => $expiryDate]
        );

        $document->status = $status;
        $document->notes = $notes;
        $document->save();

        return $document;
    }

    /**
     * One or more evidence photos for a document's category, stamped with
     * this restaurant's own GPS coordinates + a timestamp as real EXIF via
     * JpegExifWriter — manually, for internal testing, exactly like
     * seedHygieneLogs() does for hygiene photos — so these fixtures carry
     * genuine on-file metadata rather than just a database claim.
     *
     * There's no dedicated per-category asset set, so these reuse the
     * existing hygiene seed-asset images, picking whichever is the closest
     * thematic match. Captions describe what the photo is evidence of —
     * for Staff Health, one photo per staff member, captioned with their
     * name, matching that category's "each staff member's health check"
     * requirement.
     */
    private function seedDocumentPhotos(Restaurant $restaurant, Document $document, DocumentCategory $category): void
    {
        $photos = match ($category) {
            DocumentCategory::Cleanliness => [
                ['utensil_sanitization', 'Dining area and furniture cleaned and sanitized'],
            ],
            DocumentCategory::KitchenHygiene => [
                ['kitchen_surface_cleaning', 'Kitchen surfaces and equipment cleaned and sanitized'],
            ],
            DocumentCategory::FoodAuthenticity => [
                ['kitchen_surface_cleaning', 'Fresh produce sourced from registered local supplier'],
            ],
            DocumentCategory::PestControl => [
                ['pest_control_check', 'Pest control treatment completed by licensed operator'],
            ],
            DocumentCategory::StaffHealth => [
                ['staff_hygiene_check', 'Ramesh Yadav — annual medical check'],
                ['staff_hygiene_check', 'Sunita Patil — annual medical check'],
            ],
            DocumentCategory::WaterQuality => [
                ['water_tank_cleaning', 'Water tank cleaned and water tested for potability'],
            ],
            DocumentCategory::FireSafety => [
                ['waste_disposal', 'Fire extinguishers inspected and serviced'],
            ],
            DocumentCategory::WasteDisposal => [
                ['waste_disposal', 'Waste segregated and handed over for municipal collection'],
            ],
        };

        foreach ($photos as $i => [$sourceName, $caption]) {
            $sourcePath = storage_path("app/private/seed-assets/hygiene/{$sourceName}.jpg");

            if (! is_file($sourcePath)) {
                continue;
            }

            $takenAt = now()->subDays(30)->addMinutes($i);

            $tagged = JpegExifWriter::embed(
                file_get_contents($sourcePath),
                $takenAt,
                (float) $restaurant->lat,
                (float) $restaurant->lng,
            );

            $path = "documents/{$restaurant->id}/{$category->value}-{$i}.jpg";
            Storage::disk('local')->put($path, $tagged);

            $exif = PhotoExifData::fromFile(Storage::disk('local')->path($path));

            DocumentPhoto::updateOrCreate(
                ['document_id' => $document->id, 'file_path' => $path],
                [
                    'caption' => $caption,
                    'taken_at' => $exif->takenAt,
                    'latitude' => $exif->latitude,
                    'longitude' => $exif->longitude,
                ]
            );
        }
    }

    private function approveAllDocuments(Restaurant $restaurant): void
    {
        foreach (DocumentCategory::cases() as $category) {
            $expiryDate = $category === DocumentCategory::PestControl ? now()->addMonths(6)->toDateString() : null;
            $document = $this->upsertDocument($restaurant, $category, DocumentStatus::Approved, null, $expiryDate);
            $this->seedDocumentPhotos($restaurant, $document, $category);
        }
    }

    /**
     * Logs each given activity type as done at the given time, with one
     * real photo (not a placeholder) stamped with this restaurant's own
     * coordinates and that timestamp as EXIF — round-tripped back through
     * PhotoExifData so the stored taken_at/latitude/longitude are read
     * from the file itself, exactly like a real upload.
     *
     * @param  array<string, \Illuminate\Support\Carbon>  $typesAndTimes  keyed by HygieneActivityType::value
     */
    private function seedHygieneLogs(Restaurant $restaurant, User $owner, array $typesAndTimes): void
    {
        foreach ($typesAndTimes as $typeValue => $performedAt) {
            $type = HygieneActivityType::from($typeValue);

            $log = HygieneActivityLog::updateOrCreate(
                ['restaurant_id' => $restaurant->id, 'activity_type' => $type],
                ['performed_by' => $owner->id, 'performed_at' => $performedAt]
            );

            $sourcePath = storage_path("app/private/seed-assets/hygiene/{$typeValue}.jpg");

            if (! is_file($sourcePath)) {
                continue;
            }

            $tagged = JpegExifWriter::embed(
                file_get_contents($sourcePath),
                $performedAt,
                (float) $restaurant->lat,
                (float) $restaurant->lng,
            );

            $path = "hygiene-photos/{$restaurant->id}/{$log->id}/{$type->value}.jpg";
            Storage::disk('local')->put($path, $tagged);

            $exif = PhotoExifData::fromFile(Storage::disk('local')->path($path));

            HygieneActivityPhoto::updateOrCreate(
                ['hygiene_activity_log_id' => $log->id, 'file_path' => $path],
                [
                    'taken_at' => $exif->takenAt,
                    'latitude' => $exif->latitude,
                    'longitude' => $exif->longitude,
                ]
            );
        }
    }
}
