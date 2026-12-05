<?php

namespace App\Models;

use App\Enums\DocumentCategory;
use App\Enums\DocumentStatus;
use App\Enums\RestaurantStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

#[Fillable(['owner_id', 'name', 'address', 'phone', 'description', 'lat', 'lng', 'fssai_license_no', 'category', 'cover_image'])]
class Restaurant extends Model
{
    /** @use HasFactory<\Database\Factories\RestaurantFactory> */
    use HasFactory;

    protected static function booted(): void
    {
        static::creating(function (Restaurant $restaurant) {
            $restaurant->public_token ??= (string) Str::ulid();
        });
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => RestaurantStatus::class,
            'lat' => 'decimal:7',
            'lng' => 'decimal:7',
        ];
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function assignedOfficer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_officer_id');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(Document::class);
    }

    /**
     * @param  Builder<Restaurant>  $query
     * @return Builder<Restaurant>
     */
    public function scopeVerified(Builder $query): Builder
    {
        return $query->where('status', RestaurantStatus::Verified);
    }

    /**
     * Public URL for the uploaded cover photo, or null when the
     * restaurant doesn't have one yet — views fall back to the
     * generated category illustration in that case.
     */
    public function getCoverImageUrlAttribute(): ?string
    {
        return $this->cover_image ? Storage::disk('public')->url($this->cover_image) : null;
    }

    /**
     * True once every required category has an approved document.
     * Used to decide when the officer's "Mark Verified" action appears.
     */
    public function allDocumentsApproved(): bool
    {
        $approvedCategories = $this->documents
            ->where('status', DocumentStatus::Approved)
            ->pluck('category');

        return collect(DocumentCategory::cases())
            ->every(fn (DocumentCategory $category) => $approvedCategories->contains($category));
    }
}
