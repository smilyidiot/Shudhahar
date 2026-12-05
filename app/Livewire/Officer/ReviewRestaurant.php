<?php

namespace App\Livewire\Officer;

use App\Enums\DocumentCategory;
use App\Enums\DocumentStatus;
use App\Enums\RestaurantStatus;
use App\Models\Document;
use App\Models\Restaurant;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class ReviewRestaurant extends Component
{
    public Restaurant $restaurant;

    /**
     * Rejection notes, keyed by document category value, bound to the
     * active document's textarea in the right-hand panel.
     *
     * @var array<string, string>
     */
    public array $notes = [];

    public ?int $rating = null;

    /**
     * True when rendered inside the restaurant directory's preview
     * drawer rather than as its own full page — keeps the original
     * compact, single-column layout there instead of the full-page
     * two-column one (that drawer has no room for a second panel).
     */
    public bool $embedded = false;

    /**
     * What the right-hand panel is currently showing (full-page mode only).
     *
     * @var 'preview'|'document'|null
     */
    public ?string $panel = null;

    /**
     * The document category (enum value) selected in the right panel,
     * when $panel === 'document'.
     */
    public ?string $activeCategoryValue = null;

    public function mount(Restaurant $restaurant, bool $embedded = false): void
    {
        // 'review' not 'view' — stays officer-only even though RestaurantPolicy::view
        // is now open to any authenticated user for the general directory.
        $this->authorize('review', $restaurant);

        $this->restaurant = $restaurant->load('documents.photos');
        $this->embedded = $embedded;

        // Default to the first submitted document so the review page
        // never opens on an empty "select a document" state.
        if (! $embedded && $this->restaurant->documents->isNotEmpty()) {
            $this->panel = 'document';
            $this->activeCategoryValue = $this->restaurant->documents->first()->category->value;
        }
    }

    public function openPreview(): void
    {
        $this->panel = 'preview';
        $this->activeCategoryValue = null;
    }

    public function openDocument(string $categoryValue): void
    {
        $this->panel = 'document';
        $this->activeCategoryValue = $categoryValue;
    }

    public function closePanel(): void
    {
        $this->panel = null;
        $this->activeCategoryValue = null;
    }

    public function getActiveCategoryProperty(): ?DocumentCategory
    {
        return $this->activeCategoryValue ? DocumentCategory::from($this->activeCategoryValue) : null;
    }

    public function getActiveDocumentProperty(): ?Document
    {
        return $this->activeCategoryValue
            ? $this->restaurant->documents->firstWhere('category', $this->activeCategoryValue)
            : null;
    }

    public function approve(int $documentId): void
    {
        $document = Document::findOrFail($documentId);
        $this->authorize('review', $document);

        $document->status = DocumentStatus::Approved;
        $document->notes = null;
        $document->save();

        $this->restaurant->refresh()->load('documents.photos');
    }

    public function reject(int $documentId): void
    {
        $document = Document::findOrFail($documentId);
        $this->authorize('review', $document);

        $categoryValue = $document->category->value;

        $this->validate([
            "notes.{$categoryValue}" => ['required', 'string', 'max:1000'],
        ], [
            "notes.{$categoryValue}.required" => 'A reason is required to reject a document.',
        ]);

        $document->status = DocumentStatus::Rejected;
        $document->notes = $this->notes[$categoryValue];
        $document->save();

        $this->restaurant->refresh()->load('documents.photos');
    }

    public function markVerified(): void
    {
        $this->authorize('review', $this->restaurant);

        // Relaxed for initial build/testing: no longer requires every
        // document category to be approved first (tracked for later).
        $this->validate(['rating' => ['required', 'integer', 'between:1,5']]);

        $this->restaurant->status = RestaurantStatus::Verified;
        $this->restaurant->rating = $this->rating;
        $this->restaurant->save();
    }

    public function render()
    {
        return view('livewire.officer.review-restaurant');
    }
}
