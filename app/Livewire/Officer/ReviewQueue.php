<?php

namespace App\Livewire\Officer;

use App\Enums\RestaurantStatus;
use App\Models\Restaurant;
use Livewire\Component;

class ReviewQueue extends Component
{
    public function mount(): void
    {
        // Deliberately not RestaurantPolicy::viewAny — that's open to any
        // authenticated user for the general directory. This queue stays
        // officer-only regardless (route middleware enforces this too).
        abort_unless(auth()->user()->hasRole('officer'), 403);
    }

    public function render()
    {
        return view('livewire.officer.review-queue', [
            'restaurants' => Restaurant::with('owner')
                ->where('status', RestaurantStatus::PendingReview)
                ->latest()
                ->get(),
        ]);
    }
}
