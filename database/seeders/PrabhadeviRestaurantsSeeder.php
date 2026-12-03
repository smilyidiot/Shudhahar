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
 * Real restaurants in Prabhadevi, Mumbai, used as realistic demo data
 * (addresses/phone/descriptions from public listings — Google-search-researched,
 * 2026-12-03; verify independently before relying on them for anything real).
 * FSSAI numbers are placeholder ("DEMO-FSSAI-00X"), not real licenses.
 * Cover photos are generic placeholder images (Lorem Picsum, backed by
 * freely-licensed Unsplash photos, picked by a fixed per-restaurant seed
 * so they stay stable across reseeds) — not real photos of these actual
 * businesses, to avoid depicting a real place inaccurately.
 *
 * Run with: php artisan db:seed --class=PrabhadeviRestaurantsSeeder
 */
class PrabhadeviRestaurantsSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(RoleSeeder::class);

        // One distinct owner account per restaurant — the owner dashboard
        // only ever shows a single restaurant per account, so reusing an
        // owner across restaurants would make the others unreachable from
        // that account's own dashboard.
        $owners = collect([
            ['email' => 'owner-modakam@example.com', 'name' => 'Sanjay Kulkarni'],
            ['email' => 'owner-chinavalley@example.com', 'name' => 'Wei Chen'],
            ['email' => 'owner-utsav@example.com', 'name' => 'Anjali Desai'],
            ['email' => 'owner-shashi@example.com', 'name' => 'Shashikant Naik'],
            ['email' => 'owner-chaipecharcha@example.com', 'name' => 'Nikhil Rao'],
            ['email' => 'owner-bananaleaf@example.com', 'name' => 'Lakshmi Iyer'],
        ])->map(function (array $data) {
            $owner = User::firstOrCreate(
                ['email' => $data['email']],
                ['name' => $data['name'], 'password' => bcrypt('password')]
            );
            $owner->syncRoles(['owner']);

            return $owner;
        });

        // Verified — well-known, iconic (the giant 1kg modak during Ganesh festival).
        $modakam = $this->upsertRestaurant('DEMO-FSSAI-001', [
            'owner_id' => $owners[0]->id,
            'name' => 'Modakam',
            'address' => '8/1, Kamana CHS, S K Bole Marg, near Siddhivinayak Temple, Prabhadevi, Mumbai, Maharashtra 400025',
            'phone' => '+91 22 2422 1012',
            'description' => 'Pure vegetarian eatery near Siddhivinayak Temple, known for its giant 1kg modak during Ganesh festival alongside Maharashtrian, South Indian and Punjabi fare.',
            'category' => 'Maharashtrian',
            'cover_image' => 'covers/modakam.jpg',
        ], RestaurantStatus::Verified, 5);
        $this->approveAllDocuments($modakam, 'modakam');

        // Verified — long-running Chinese spot near Century Bazaar.
        $chinaValley = $this->upsertRestaurant('DEMO-FSSAI-002', [
            'owner_id' => $owners[1]->id,
            'name' => 'China Valley',
            'address' => 'Jayant Apartments, Appasaheb Marathe Marg, Century Bazaar, Prabhadevi, Mumbai, Maharashtra 400025',
            'phone' => '+91 22 2422 1065',
            'description' => 'Long-running Chinese restaurant near Century Bazaar, serving classic Indo-Chinese staples.',
            'category' => 'Chinese',
            'cover_image' => 'covers/china-valley.jpg',
        ], RestaurantStatus::Verified, 4);
        $this->approveAllDocuments($chinaValley, 'china-valley');

        // Pending review — pure-veg multicuisine next to Ravindra Natya Mandir.
        $utsav = $this->upsertRestaurant('DEMO-FSSAI-003', [
            'owner_id' => $owners[2]->id,
            'name' => 'Utsav Restaurant',
            'address' => 'Ravindra Natya Mandir, Sayani Marg, near ICICI Bank, Prabhadevi, Mumbai, Maharashtra 400025',
            'phone' => '+91 22 2432 7788',
            'description' => 'Pure-veg multicuisine restaurant next to Ravindra Natya Mandir, serving thalis, biryani and fast food.',
            'category' => 'Multicuisine',
            'cover_image' => 'covers/utsav.jpg',
        ], RestaurantStatus::PendingReview);
        $utsavReports = $this->reportFilePaths('utsav');
        foreach (DocumentCategory::cases() as $i => $category) {
            $this->upsertDocument(
                $utsav,
                $category,
                $i < 5 ? DocumentStatus::Approved : DocumentStatus::Pending,
                null,
                null,
                $utsavReports[$category->value] ?? null,
            );
        }

        // Pending review — coastal Malvani seafood, with one rejected document
        // for demo variety, plus a spread of expiry dates (valid/expiring
        // soon/expired) so the badge states are all visible in the showcase.
        $shashi = $this->upsertRestaurant('DEMO-FSSAI-004', [
            'owner_id' => $owners[3]->id,
            'name' => 'Shashi Coastal Treat',
            'address' => 'Shop No. 4, Bhavna Building, Veer Savarkar Marg, Prabhadevi, Mumbai, Maharashtra 400025',
            'description' => 'Coastal Malvani seafood restaurant on Veer Savarkar Marg.',
            'category' => 'Malvani',
            'cover_image' => 'covers/shashi.jpg',
        ], RestaurantStatus::PendingReview);
        $shashiReports = $this->reportFilePaths('shashi');
        foreach (DocumentCategory::cases() as $category) {
            // Pest control stays on the generic placeholder — the rejection
            // reason below is specifically that its photo is illegible.
            $isRejected = $category === DocumentCategory::PestControl;
            $this->upsertDocument(
                $shashi,
                $category,
                $isRejected ? DocumentStatus::Rejected : DocumentStatus::Pending,
                $isRejected ? 'Pest control certificate photo is illegible, please resubmit a clearer scan.' : null,
                match ($category) {
                    DocumentCategory::StaffHealth => now()->addMonths(8)->toDateString(),
                    DocumentCategory::WaterQuality => now()->addDays(12)->toDateString(),
                    DocumentCategory::FireSafety => now()->subMonths(2)->toDateString(),
                    default => null,
                },
                $isRejected ? null : ($shashiReports[$category->value] ?? null),
            );
        }

        // Verified — popular budget chai/snacks cafe near Prabhadevi Temple.
        $chaiPeCharcha = $this->upsertRestaurant('DEMO-FSSAI-005', [
            'owner_id' => $owners[4]->id,
            'name' => 'Chai Pe Charcha',
            'address' => 'Prabha Vinayak Building, Shop 3/4, New Prabhadevi Marg, near Prabhadevi Temple, Mumbai, Maharashtra 400025',
            'phone' => '022 2422 0008',
            'description' => 'Popular budget-friendly chai and snacks cafe near Prabhadevi Temple.',
            'category' => 'Cafe',
            'cover_image' => 'covers/chai-pe-charcha.jpg',
        ], RestaurantStatus::Verified, 4);
        $this->approveAllDocuments($chaiPeCharcha, 'chai-pe-charcha');

        // Draft — just registered, no documents yet.
        $this->upsertRestaurant('DEMO-FSSAI-006', [
            'owner_id' => $owners[5]->id,
            'name' => 'Banana Leaf',
            'address' => '301, N C Kelkar Marg, Prabhadevi, Mumbai, Maharashtra 400028',
            'description' => 'South Indian restaurant serving classic Udupi-style dishes.',
            'category' => 'South Indian',
            'cover_image' => 'covers/banana-leaf.jpg',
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
