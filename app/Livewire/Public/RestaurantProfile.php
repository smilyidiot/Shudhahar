<?php

namespace App\Livewire\Public;

use App\Enums\DocumentCategory;
use App\Enums\HygieneActivityType;
use App\Models\HygieneActivityLog;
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
     * (outer padding, "back to all restaurants" link) and keeps the
     * simpler stacked layout instead of the two-panel category browser
     * (the drawer is a narrow fixed-width panel, so the two-panel grid's
     * viewport-based breakpoints wouldn't make sense inside it).
     */
    public bool $embedded = false;

    /**
     * True for the restaurant's own owner or any officer, previewing an
     * unverified restaurant the way it'll look once published. Also
     * unlocks officer remarks (document rejection notes) that a genuine
     * public guest never sees.
     */
    public bool $isAuthorizedPreviewer = false;

    /**
     * Currently-selected compliance category in the two-panel layout —
     * defaults to the first category so the right panel never opens empty.
     */
    public string $activeCategoryValue = '';

    public function mount(Restaurant $restaurant, bool $embedded = false): void
    {
        $this->embedded = $embedded;

        $isVerified = $restaurant->status->value === 'verified';

        // Not verified yet? Only an officer or the restaurant's own owner
        // may preview it (this is the same component the public route
        // uses — reused here as a "see it before it's verified" preview).
        // Everyone else, including guests, gets a 404 just like before.
        $this->isAuthorizedPreviewer = auth()->check()
            && (auth()->user()->hasRole('officer') || auth()->id() === $restaurant->owner_id);

        abort_unless($isVerified || $this->isAuthorizedPreviewer, 404);

        $this->restaurant = $restaurant->load('documents.photos');
        $this->activeCategoryValue = DocumentCategory::cases()[0]->value;
    }

    public function selectCategory(string $categoryValue): void
    {
        if (DocumentCategory::tryFrom($categoryValue) !== null) {
            $this->activeCategoryValue = $categoryValue;
        }
    }

    public function getActiveCategoryProperty(): DocumentCategory
    {
        return DocumentCategory::from($this->activeCategoryValue);
    }

    /**
     * Category => status/validity for the public-facing checklist.
     * `status` is approved/pending/rejected/not_submitted — rejected and
     * pending are shown to everyone (docs/PROJECT_SPEC.md §2 already
     * documents this; only the raw file itself stays private). `notes`
     * (an officer's rejection reason) is only ever populated for an
     * authorized previewer, never for a genuine public guest, so the
     * template can't accidentally leak it.
     *
     * @return array<string, array{category: DocumentCategory, status: string, expiry_status: ?string, expiry_date: ?\Carbon\Carbon, notes: ?string}>
     */
    public function getCategoryStatusesProperty(): array
    {
        $documents = $this->restaurant->documents->keyBy(fn ($document) => $document->category->value);

        return collect(DocumentCategory::cases())
            ->mapWithKeys(function (DocumentCategory $category) use ($documents) {
                $document = $documents->get($category->value);

                return [$category->value => [
                    'category' => $category,
                    'status' => $document?->status->value ?? 'not_submitted',
                    'expiry_status' => $document?->expiry_status,
                    'expiry_date' => $document?->expiry_date,
                    'notes' => $this->isAuthorizedPreviewer ? $document?->notes : null,
                ]];
            })
            ->all();
    }

    /**
     * The active category's hygiene activities (possibly none), reusing
     * getHygieneChecklistProperty()'s per-activity log/photo data.
     *
     * @return array<string, array{type: HygieneActivityType, log: ?HygieneActivityLog, doneToday: bool}>
     */
    public function getActiveCategoryActivitiesProperty(): array
    {
        return collect($this->hygieneChecklist)
            ->filter(fn (array $item) => $item['type']->documentCategory() === $this->activeCategory)
            ->all();
    }

    /**
     * The active category's uploaded evidence photos — public once the
     * restaurant is verified regardless of that category's own
     * approve/reject status (a product decision: all submitted evidence
     * is shown, not just approved categories, once the restaurant itself
     * is verified at all).
     *
     * @return \Illuminate\Support\Collection<int, \App\Models\DocumentPhoto>
     */
    public function getActiveCategoryPhotosProperty(): \Illuminate\Support\Collection
    {
        $document = $this->restaurant->documents->firstWhere('category', $this->activeCategoryValue);

        return $document?->photos ?? collect();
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

    /**
     * One row per fixed checklist item: today's log (if done today, with
     * photos) or the most recent log if not — this is what lets a customer
     * check "when was this last actually done", not just "was it ever
     * approved on paper" (see DocumentCategory's compliance checklist
     * above, which is a separate, deliberately-private-files concept).
     *
     * @return array<string, array{type: HygieneActivityType, log: ?HygieneActivityLog, doneToday: bool}>
     */
    public function getHygieneChecklistProperty(): array
    {
        $logs = HygieneActivityLog::with('photos')
            ->where('restaurant_id', $this->restaurant->id)
            ->orderByDesc('performed_at')
            ->get()
            ->groupBy(fn (HygieneActivityLog $log) => $log->activity_type->value);

        return collect(HygieneActivityType::cases())
            ->mapWithKeys(function (HygieneActivityType $type) use ($logs) {
                $latest = $logs->get($type->value)?->first();

                return [$type->value => [
                    'type' => $type,
                    'log' => $latest,
                    'doneToday' => $latest?->performed_at->isToday() ?? false,
                ]];
            })
            ->all();
    }

    public function render()
    {
        return view('livewire.public.restaurant-profile', [
            'categories' => DocumentCategory::cases(),
        ]);
    }
}
