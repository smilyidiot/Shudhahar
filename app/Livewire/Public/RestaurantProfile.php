<?php

namespace App\Livewire\Public;

use App\Enums\DocumentCategory;
use App\Enums\DocumentStatus;
use App\Models\Restaurant;
use Livewire\Attributes\Layout;
use Livewire\Component;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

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
     * Category => approval + validity status, for the public-facing
     * checklist. Raw documents/files are never exposed here, only the
     * approved status and the certificate's validity window.
     *
     * @return array<string, array{approved: bool, expiry_status: ?string, expiry_date: ?\Carbon\Carbon}>
     */
    public function getApprovedCategoriesProperty(): array
    {
        $approvedDocuments = $this->restaurant->documents
            ->where('status', DocumentStatus::Approved)
            ->keyBy(fn ($document) => $document->category->value);

        return collect(DocumentCategory::cases())
            ->mapWithKeys(function (DocumentCategory $category) use ($approvedDocuments) {
                $document = $approvedDocuments->get($category->value);

                return [$category->value => [
                    'approved' => $document !== null,
                    'expiry_status' => $document?->expiry_status,
                    'expiry_date' => $document?->expiry_date,
                ]];
            })
            ->all();
    }

    /**
     * Inline QR artwork for "scan or share this page" — only for a
     * verified restaurant, since that's the only state the public route
     * actually resolves for a guest (see mount()). Safe to embed raw:
     * it's generated from our own route() URL, never from user input.
     */
    public function getQrCodeSvgProperty(): ?string
    {
        if ($this->restaurant->status->value !== 'verified') {
            return null;
        }

        return QrCode::format('svg')->size(160)->generate(route('restaurants.show', $this->restaurant));
    }

    public function render()
    {
        return view('livewire.public.restaurant-profile', [
            'categories' => DocumentCategory::cases(),
        ]);
    }
}
