<?php

namespace App\Livewire\Owner;

use App\Enums\HygieneActivityType;
use App\Models\HygieneActivityLog;
use App\Models\HygieneActivityPhoto;
use App\Models\Restaurant;
use App\Rules\PhotoHasGpsAndTimestamp;
use App\Support\PhotoExifData;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithFileUploads;

class DailyActivityLog extends Component
{
    use WithFileUploads;

    public Restaurant $restaurant;

    /**
     * Pending photo uploads, keyed by activity-type value — one slot per
     * checklist item, each holding an array since a single cleaning pass
     * can reasonably need more than one photo.
     *
     * @var array<string, mixed>
     */
    public array $uploads = [];

    /**
     * @var array<string, string>
     */
    public array $notes = [];

    public function mount(): void
    {
        $this->restaurant = Restaurant::where('owner_id', Auth::id())->firstOrFail();
    }

    /**
     * Logs today's pass of one checklist item. Re-logging the same type on
     * the same day adds the new photos to that day's existing entry rather
     * than creating a second one — "one log per type per day" is enforced
     * here in application code, not a DB constraint, so an officer can
     * still question a specific day's entry later without the schema
     * fighting them.
     */
    public function logActivity(string $typeValue): void
    {
        $this->authorize('update', $this->restaurant);

        $type = HygieneActivityType::from($typeValue);

        $this->validate([
            "uploads.{$typeValue}" => ['required', 'array', 'min:1'],
            "uploads.{$typeValue}.*" => ['required', 'image', 'max:10240', new PhotoHasGpsAndTimestamp],
            "notes.{$typeValue}" => ['nullable', 'string', 'max:500'],
        ]);

        $log = HygieneActivityLog::where('restaurant_id', $this->restaurant->id)
            ->where('activity_type', $type)
            ->whereDate('performed_at', today())
            ->first();

        if (! $log) {
            $log = HygieneActivityLog::create([
                'restaurant_id' => $this->restaurant->id,
                'activity_type' => $type,
                'performed_by' => Auth::id(),
                'performed_at' => now(),
                'notes' => $this->notes[$typeValue] ?? null,
            ]);
        } elseif (filled($this->notes[$typeValue] ?? null)) {
            $log->update(['notes' => $this->notes[$typeValue]]);
        }

        foreach ($this->uploads[$typeValue] as $upload) {
            $exif = PhotoExifData::fromFile($upload->getRealPath());

            $path = $upload->store("hygiene-photos/{$this->restaurant->id}/{$log->id}", 'local');

            HygieneActivityPhoto::create([
                'hygiene_activity_log_id' => $log->id,
                'file_path' => $path,
                'taken_at' => $exif->takenAt,
                'latitude' => $exif->latitude,
                'longitude' => $exif->longitude,
            ]);
        }

        unset($this->uploads[$typeValue], $this->notes[$typeValue]);
    }

    /**
     * Today's log per activity type, keyed by the type's value — only the
     * types actually logged today appear here; the rest show as pending.
     *
     * @return array<string, HygieneActivityLog>
     */
    public function getTodayLogsProperty(): array
    {
        return HygieneActivityLog::with('photos')
            ->where('restaurant_id', $this->restaurant->id)
            ->whereDate('performed_at', today())
            ->get()
            ->keyBy(fn (HygieneActivityLog $log) => $log->activity_type->value)
            ->all();
    }

    /**
     * Most recent log per activity type, regardless of day — powers the
     * "last performed" line for an item that isn't done yet today.
     *
     * @return array<string, HygieneActivityLog>
     */
    public function getLastPerformedProperty(): array
    {
        return HygieneActivityLog::where('restaurant_id', $this->restaurant->id)
            ->orderByDesc('performed_at')
            ->get()
            ->unique(fn (HygieneActivityLog $log) => $log->activity_type->value)
            ->keyBy(fn (HygieneActivityLog $log) => $log->activity_type->value)
            ->all();
    }

    public function render()
    {
        return view('livewire.owner.daily-activity-log', [
            'activityTypes' => HygieneActivityType::cases(),
        ]);
    }
}
