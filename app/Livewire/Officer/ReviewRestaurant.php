<?php

namespace App\Livewire\Officer;

use App\Enums\DocumentStatus;
use App\Enums\RestaurantStatus;
use App\Models\Document;
use App\Models\Restaurant;
use Livewire\Component;

class ReviewRestaurant extends Component
{
    public Restaurant $restaurant;

    /**
     * Rejection notes, keyed by document category value, bound to each
     * document row's textarea.
     *
     * @var array<string, string>
     */
    public array $notes = [];

    public ?int $rating = null;

    public function mount(Restaurant $restaurant): void
    {
        $this->authorize('view', $restaurant);

        $this->restaurant = $restaurant->load('documents');
    }

    public function approve(int $documentId): void
    {
        $document = Document::findOrFail($documentId);
        $this->authorize('review', $document);

        $document->status = DocumentStatus::Approved;
        $document->notes = null;
        $document->save();

        $this->restaurant->refresh()->load('documents');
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

        $this->restaurant->refresh()->load('documents');
    }

    public function markVerified(): void
    {
        $this->authorize('review', $this->restaurant);

        if (! $this->restaurant->allDocumentsApproved()) {
            $this->addError('verify', 'All document categories must be approved first.');

            return;
        }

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
