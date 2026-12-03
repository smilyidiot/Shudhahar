<?php

namespace Database\Seeders;

use App\Enums\DocumentCategory;
use App\Enums\DocumentStatus;
use App\Enums\RestaurantStatus;
use App\Models\Document;
use App\Models\Restaurant;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Demo/dummy data so the app doesn't look empty while showing it around.
 * Safe to re-run: owners and restaurants are keyed by email/FSSAI number.
 * Cover photos are generic placeholder images (Lorem Picsum, backed by
 * freely-licensed Unsplash photos) — not real photos of these restaurants.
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
            ['email' => 'owner-priya@example.com', 'name' => 'Priya Sharma'],
            ['email' => 'owner-imran@example.com', 'name' => 'Imran Shaikh'],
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
        ], RestaurantStatus::Verified, 5);
        $this->approveAllDocuments($trishna, 'trishna');

        // Verified: Bademiya Kebab Corner — all 8 categories approved.
        $bademiya = $this->upsertRestaurant('22334455667788', [
            'owner_id' => $owners[1]->id,
            'name' => 'Bademiya Kebab Corner',
            'address' => 'Tulloch Road, Colaba, Mumbai, 400039',
            'category' => 'Street Food',
            'cover_image' => 'covers/bademiya.jpg',
        ], RestaurantStatus::Verified, 4);
        $this->approveAllDocuments($bademiya, 'bademiya');

        // Pending review: Swati Snacks — mixed pending/approved.
        $swati = $this->upsertRestaurant('33445566778899', [
            'owner_id' => $owners[2]->id,
            'name' => 'Swati Snacks',
            'address' => 'Tardeo Road, Mumbai, 400034',
            'category' => 'North Indian',
            'cover_image' => 'covers/swati-snacks.jpg',
        ], RestaurantStatus::PendingReview);
        $swatiReports = $this->reportFilePaths('swati-snacks');
        foreach (DocumentCategory::cases() as $i => $category) {
            $this->upsertDocument(
                $swati,
                $category,
                $i < 4 ? DocumentStatus::Approved : DocumentStatus::Pending,
                null,
                null,
                $swatiReports[$category->value] ?? null,
            );
        }

        // Pending review: Khyber Restaurant — one rejected, rest pending.
        $khyber = $this->upsertRestaurant('44556677889900', [
            'owner_id' => $owners[0]->id,
            'name' => 'Khyber Restaurant',
            'address' => 'Kala Ghoda, Fort, Mumbai, 400001',
            'category' => 'North Indian',
            'cover_image' => 'covers/khyber.jpg',
        ], RestaurantStatus::PendingReview);
        $khyberReports = $this->reportFilePaths('khyber');
        foreach (DocumentCategory::cases() as $category) {
            $isRejected = $category === DocumentCategory::PestControl;
            $this->upsertDocument(
                $khyber,
                $category,
                $isRejected ? DocumentStatus::Rejected : DocumentStatus::Pending,
                $isRejected ? 'Certificate photo is illegible, please resubmit a clearer scan.' : null,
                null,
                $isRejected ? null : ($khyberReports[$category->value] ?? null),
            );
        }

        // Draft: Cafe Mocha Mumbai — just registered, no documents yet.
        $this->upsertRestaurant('55667788990011', [
            'owner_id' => $owners[1]->id,
            'name' => 'Cafe Mocha Mumbai',
            'address' => 'Linking Road, Bandra West, Mumbai, 400050',
            'category' => 'Bakery',
            'cover_image' => 'covers/cafe-mocha.jpg',
        ], RestaurantStatus::Draft);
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

    private function upsertDocument(Restaurant $restaurant, DocumentCategory $category, DocumentStatus $status, ?string $notes = null, ?string $expiryDate = null, ?string $filePath = null): Document
    {
        $document = Document::updateOrCreate(
            ['restaurant_id' => $restaurant->id, 'category' => $category],
            ['file_path' => $filePath ?? 'documents/demo-sample.pdf', 'expiry_date' => $expiryDate]
        );

        $document->status = $status;
        $document->notes = $notes;
        $document->save();

        return $document;
    }

    /**
     * Categories with a generated realistic sample document, keyed by the
     * category's enum value, pointing at storage/app/private/documents/reports.
     * Premises Cleanliness, Kitchen Hygiene and Waste Disposal Proof are
     * intentionally left out and keep using the generic placeholder.
     */
    private function reportFilePaths(string $slug): array
    {
        return [
            'food_authenticity' => "documents/reports/{$slug}-food_authenticity.pdf",
            'pest_control' => "documents/reports/{$slug}-pest_control.pdf",
            'staff_health' => "documents/reports/{$slug}-staff_health.pdf",
            'water_quality' => "documents/reports/{$slug}-water_quality.pdf",
            'fire_safety' => "documents/reports/{$slug}-fire_safety.pdf",
        ];
    }

    private function approveAllDocuments(Restaurant $restaurant, ?string $reportSlug = null): void
    {
        $filePaths = $reportSlug ? $this->reportFilePaths($reportSlug) : [];
        foreach (DocumentCategory::cases() as $category) {
            $this->upsertDocument($restaurant, $category, DocumentStatus::Approved, null, null, $filePaths[$category->value] ?? null);
        }
    }
}
