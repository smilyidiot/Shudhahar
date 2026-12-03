<?php

namespace App\Livewire\Public;

use App\Enums\DocumentCategory;
use App\Enums\DocumentStatus;
use App\Models\Restaurant;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.public')]
class RestaurantProfile extends Component
{
    public Restaurant $restaurant;

    /**
     * True when rendered inside the directory's preview drawer rather
     * than as its own full page — suppresses the page-only chrome
     * (outer padding, "back to all restaurants" link).
     */
    public bool $embedded = false;

    public function mount(Restaurant $restaurant, bool $embedded = false): void
    {
        $this->embedded = $embedded;

        $isVerified = $restaurant->status->value === 'verified';

        // Not verified yet? Only an officer or the restaurant's own owner
        // may preview it (this is the same component the public route
        // uses — reused here as a "see it before it's verified" preview).
        // Everyone else, including guests, gets a 404 just like before.
        $isAuthorizedPreviewer = auth()->check()
            && (auth()->user()->hasRole('officer') || auth()->id() === $restaurant->owner_id);

        abort_unless($isVerified || $isAuthorizedPreviewer, 404);

        $this->restaurant = $restaurant->load('documents');
    }

    /**
     * Category => whether it's approved, for the public-facing checklist.
     * Raw documents/files are never exposed here, only the approved status.
     *
     * @return array<string, bool>
     */
    public function getApprovedCategoriesProperty(): array
    {
        $approved = $this->restaurant->documents
            ->where('status', DocumentStatus::Approved)
            ->pluck('category');

        return collect(DocumentCategory::cases())
            ->mapWithKeys(fn (DocumentCategory $category) => [$category->value => $approved->contains($category)])
            ->all();
    }

    public function render()
    {
        return view('livewire.public.restaurant-profile', [
            'categories' => DocumentCategory::cases(),
        ]);
    }
}
