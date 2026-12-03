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

#[Fillable(['owner_id', 'name', 'address', 'phone', 'description', 'lat', 'lng', 'fssai_license_no', 'category'])]
class Restaurant extends Model
{
    /** @use HasFactory<\Database\Factories\RestaurantFactory> */
    use HasFactory;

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
