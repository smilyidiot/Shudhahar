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
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class RegisterRestaurant extends Component
{
    use WithFileUploads;

    /**
     * Fixed category list — covers every category already in use across
     * the demo dataset, so editing an existing restaurant never has to
     * drop its current category out of the picklist.
     *
     * @var list<string>
     */
    public const CATEGORIES = [
        'North Indian', 'South Indian', 'Chinese', 'Bakery', 'Street Food',
        'Maharashtrian', 'Malvani', 'Seafood', 'Cafe', 'Multicuisine',
    ];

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

    /**
     * True while the restaurant-details card is showing its edit form
     * instead of the read-only summary.
     */
    public bool $editingDetails = false;

    /**
     * What the right-hand panel is currently showing.
     *
     * @var 'preview'|'document'|null
     */
    public ?string $panel = null;

    /**
     * The document category (enum value) selected in the right panel,
     * when $panel === 'document'.
     */
    public ?string $activeCategoryValue = null;

    /**
     * Pending expiry-date input per category value, bound to the date
     * field next to Upload/Re-upload — optional, and only meaningful for
     * categories that are genuinely a renewable certificate (see
     * DocumentCategory::guidance()).
     *
     * @var array<string, string|null>
     */
    public array $expiryDates = [];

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
            'fssai_license_no' => ['required', 'string', 'max:20'],
            'category' => ['required', 'string', 'in:'.implode(',', self::CATEGORIES)],
        ]);

        $validated['owner_id'] = Auth::id();

        // 'status' is intentionally not mass-assignable (transitions shouldn't
        // come from arbitrary input) — refresh() pulls the DB column
        // default ('draft') back onto the in-memory model.
        $this->existing = Restaurant::create($validated)->refresh();
    }

    public function startEditing(): void
    {
        $this->authorize('update', $this->existing);

        $this->name = $this->existing->name;
        $this->address = $this->existing->address;
        $this->fssai_license_no = $this->existing->fssai_license_no;
        $this->category = $this->existing->category;
        $this->editingDetails = true;
    }

    public function cancelEditing(): void
    {
        $this->editingDetails = false;
        $this->resetErrorBag();
    }

    public function updateDetails(): void
    {
        $this->authorize('update', $this->existing);

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'address' => ['required', 'string', 'max:500'],
            'fssai_license_no' => ['required', 'string', 'max:20'],
            'category' => ['required', 'string', 'in:'.implode(',', self::CATEGORIES)],
        ]);

        $this->existing->update($validated);
        $this->existing = $this->existing->fresh('documents');
        $this->editingDetails = false;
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

        $document = $this->existing?->documents->firstWhere('category', $categoryValue);
        $this->expiryDates[$categoryValue] = $document?->expiry_date?->format('Y-m-d');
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
            ? $this->existing?->documents->firstWhere('category', $this->activeCategoryValue)
            : null;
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
            "uploads.{$categoryValue}" => ['required', 'file', 'max:5120'],
            "expiryDates.{$categoryValue}" => ['nullable', 'date'],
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
            ['file_path' => $path, 'expiry_date' => $this->expiryDates[$categoryValue] ?? null]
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

    /**
     * SVG rather than PNG — it's dependency-free (bacon-qr-code's PNG
     * backend needs the Imagick extension, which isn't guaranteed to be
     * available) and, being vector, it stays crisp printed at any size,
     * which matters for something meant to be laminated at the premises.
     */
    public function downloadQr(): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        $this->authorize('update', $this->existing);

        $svg = QrCode::format('svg')->size(600)->generate(route('restaurants.show', $this->existing));

        return response()->streamDownload(
            fn () => print($svg),
            str($this->existing->name)->slug().'-qr-code.svg',
            ['Content-Type' => 'image/svg+xml']
        );
    }

    public function render()
    {
        return view('livewire.owner.register-restaurant', [
            'categories' => DocumentCategory::cases(),
        ]);
    }
}
