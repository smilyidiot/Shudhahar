<?php

namespace App\Livewire\Dashboard;

use App\Enums\RestaurantStatus;
use App\Models\Restaurant;
use App\Models\User;
use Livewire\Component;

class Overview extends Component
{
    /**
     * Officer dashboard's restaurant-list filter.
     *
     * @var 'all'|'draft'|'pending'|'approved'|'unverified'
     */
    public string $officerFilter = 'all';

    public function setOfficerFilter(string $filter): void
    {
        $this->officerFilter = $filter;
    }

    public function render()
    {
        $user = auth()->user();

        return view('livewire.dashboard.overview', match (true) {
            $user->hasRole('officer') => $this->officerData(),
            $user->hasRole('admin') => $this->adminData(),
            default => $this->publicData(), // 'public' role (owner is handled by its own dashboard widget)
        });
    }

    /**
     * @return array<string, mixed>
     */
    private function officerData(): array
    {
        $allRestaurants = Restaurant::with('owner')
            ->when($this->officerFilter === 'draft', fn ($q) => $q->where('status', RestaurantStatus::Draft))
            ->when($this->officerFilter === 'pending', fn ($q) => $q->where('status', RestaurantStatus::PendingReview))
            ->when($this->officerFilter === 'approved', fn ($q) => $q->where('status', RestaurantStatus::Verified))
            ->when($this->officerFilter === 'unverified', fn ($q) => $q->where('status', '!=', RestaurantStatus::Verified->value))
            ->latest()
            ->get();

        return [
            'role' => 'officer',
            'totalRestaurants' => Restaurant::count(),
            'verifiedCount' => Restaurant::verified()->count(),
            'unverifiedCount' => Restaurant::where('status', '!=', RestaurantStatus::Verified->value)->count(),
            'pendingReviewCount' => Restaurant::where('status', RestaurantStatus::PendingReview)->count(),
            'allRestaurants' => $allRestaurants,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function adminData(): array
    {
        return [
            'role' => 'admin',
            'totalRestaurants' => Restaurant::count(),
            'verifiedCount' => Restaurant::verified()->count(),
            'unverifiedCount' => Restaurant::where('status', '!=', RestaurantStatus::Verified->value)->count(),
            'pendingReviewCount' => Restaurant::where('status', RestaurantStatus::PendingReview)->count(),
            'userCounts' => [
                'owner' => User::role('owner')->count(),
                'officer' => User::role('officer')->count(),
                'public' => User::role('public')->count(),
                'admin' => User::role('admin')->count(),
            ],
            'recentRestaurants' => Restaurant::with('owner')->latest()->take(5)->get(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function publicData(): array
    {
        return [
            'role' => 'public',
            'totalRestaurants' => Restaurant::count(),
            'verifiedCount' => Restaurant::verified()->count(),
            'unverifiedCount' => Restaurant::where('status', '!=', RestaurantStatus::Verified->value)->count(),
            'recentRestaurants' => Restaurant::latest()->take(5)->get(),
        ];
    }
}
