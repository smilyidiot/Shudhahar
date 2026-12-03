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
 * No photographs are used — see restaurant-cover.blade.php for the
 * illustration-style placeholder instead, to avoid using anyone's
 * copyrighted photos without a clear license.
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
        ], RestaurantStatus::Verified, 5);
        $this->approveAllDocuments($modakam);

        // Verified — long-running Chinese spot near Century Bazaar.
        $chinaValley = $this->upsertRestaurant('DEMO-FSSAI-002', [
            'owner_id' => $owners[1]->id,
            'name' => 'China Valley',
            'address' => 'Jayant Apartments, Appasaheb Marathe Marg, Century Bazaar, Prabhadevi, Mumbai, Maharashtra 400025',
            'phone' => '+91 22 2422 1065',
            'description' => 'Long-running Chinese restaurant near Century Bazaar, serving classic Indo-Chinese staples.',
            'category' => 'Chinese',
        ], RestaurantStatus::Verified, 4);
        $this->approveAllDocuments($chinaValley);

        // Pending review — pure-veg multicuisine next to Ravindra Natya Mandir.
        $utsav = $this->upsertRestaurant('DEMO-FSSAI-003', [
            'owner_id' => $owners[2]->id,
            'name' => 'Utsav Restaurant',
            'address' => 'Ravindra Natya Mandir, Sayani Marg, near ICICI Bank, Prabhadevi, Mumbai, Maharashtra 400025',
            'phone' => '+91 22 2432 7788',
            'description' => 'Pure-veg multicuisine restaurant next to Ravindra Natya Mandir, serving thalis, biryani and fast food.',
            'category' => 'Multicuisine',
        ], RestaurantStatus::PendingReview);
        foreach (DocumentCategory::cases() as $i => $category) {
            $this->upsertDocument($utsav, $category, $i < 5 ? DocumentStatus::Approved : DocumentStatus::Pending);
        }

        // Pending review — coastal Malvani seafood, with one rejected document for demo variety.
        $shashi = $this->upsertRestaurant('DEMO-FSSAI-004', [
            'owner_id' => $owners[3]->id,
            'name' => 'Shashi Coastal Treat',
            'address' => 'Shop No. 4, Bhavna Building, Veer Savarkar Marg, Prabhadevi, Mumbai, Maharashtra 400025',
            'description' => 'Coastal Malvani seafood restaurant on Veer Savarkar Marg.',
            'category' => 'Malvani',
        ], RestaurantStatus::PendingReview);
        foreach (DocumentCategory::cases() as $category) {
            $isRejected = $category === DocumentCategory::PestControl;
            $this->upsertDocument(
                $shashi,
                $category,
                $isRejected ? DocumentStatus::Rejected : DocumentStatus::Pending,
                $isRejected ? 'Pest control certificate photo is illegible, please resubmit a clearer scan.' : null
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
        ], RestaurantStatus::Verified, 4);
        $this->approveAllDocuments($chaiPeCharcha);

        // Draft — just registered, no documents yet.
        $this->upsertRestaurant('DEMO-FSSAI-006', [
            'owner_id' => $owners[5]->id,
            'name' => 'Banana Leaf',
            'address' => '301, N C Kelkar Marg, Prabhadevi, Mumbai, Maharashtra 400028',
            'description' => 'South Indian restaurant serving classic Udupi-style dishes.',
            'category' => 'South Indian',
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

    private function upsertDocument(Restaurant $restaurant, DocumentCategory $category, DocumentStatus $status, ?string $notes = null): Document
    {
        $document = Document::updateOrCreate(
            ['restaurant_id' => $restaurant->id, 'category' => $category],
            ['file_path' => 'documents/demo-sample.pdf']
        );

        $document->status = $status;
        $document->notes = $notes;
        $document->save();

        return $document;
    }

    private function approveAllDocuments(Restaurant $restaurant): void
    {
        foreach (DocumentCategory::cases() as $category) {
            $this->upsertDocument($restaurant, $category, DocumentStatus::Approved);
        }
    }
}
