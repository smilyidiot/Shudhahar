<?php

namespace App\Livewire\Owner;

use App\Enums\DocumentCategory;
use App\Enums\DocumentStatus;
use App\Enums\RestaurantStatus;
use App\Models\Document;
use App\Models\Restaurant;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithFileUploads;

class RegisterRestaurant extends Component
{
    use WithFileUploads;

    /**
     * Fixed category list — matches the factory's test data for consistency.
     *
     * @var list<string>
     */
    public const CATEGORIES = ['North Indian', 'South Indian', 'Chinese', 'Bakery', 'Street Food'];

    public string $name = '';

    public string $address = '';

    public string $fssai_license_no = '';

    public string $category = '';

    /**
     * The owner's existing restaurant, if they already registered one.
     */
    public ?Restaurant $existing = null;

    /**
     * Pending file uploads, keyed by document category value
     * (e.g. $uploads['cleanliness']), one slot per category.
     *
     * @var array<string, mixed>
     */
    public array $uploads = [];

    public function mount(): void
    {
        $this->existing = Restaurant::with('documents')->where('owner_id', Auth::id())->first();
    }

    public function register(): void
    {
        $this->authorize('create', Restaurant::class);

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'address' => ['required', 'string', 'max:500'],
            'fssai_license_no' => ['required', 'digits:14'],
            'category' => ['required', 'string', 'in:'.implode(',', self::CATEGORIES)],
        ]);

        $validated['owner_id'] = Auth::id();

        // 'status' is intentionally not mass-assignable (transitions shouldn't
        // come from arbitrary input) — refresh() pulls the DB column
        // default ('draft') back onto the in-memory model.
        $this->existing = Restaurant::create($validated)->refresh();
    }

    /**
     * Upload (or re-upload) the document for one category. A re-upload
     * overwrites the same row and resets it to 'pending' for re-review —
     * kept simple for the demo rather than preserving upload history.
     */
    public function uploadDocument(string $categoryValue): void
    {
        $this->authorize('update', $this->existing);

        $category = DocumentCategory::from($categoryValue);

        $this->validate([
            "uploads.{$categoryValue}" => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ]);

        $path = $this->uploads[$categoryValue]->store(
            "documents/{$this->existing->id}",
            'local'
        );

        // 'status' and 'notes' aren't mass-assignable (an officer's review
        // shouldn't be settable from upload input), so they're set directly
        // as properties below — this also resets a previously-rejected
        // document back to 'pending' on re-upload.
        $document = Document::updateOrCreate(
            ['restaurant_id' => $this->existing->id, 'category' => $category],
            ['file_path' => $path]
        );
        $document->status = DocumentStatus::Pending;
        $document->notes = null;
        $document->save();

        unset($this->uploads[$categoryValue]);

        if ($this->existing->status === RestaurantStatus::Draft) {
            $this->existing->status = RestaurantStatus::PendingReview;
            $this->existing->save();
        }

        $this->existing = $this->existing->fresh('documents');
    }

    public function render()
    {
        return view('livewire.owner.register-restaurant', [
            'categories' => DocumentCategory::cases(),
        ]);
    }
}
