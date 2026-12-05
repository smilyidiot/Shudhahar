<?php

namespace App\Models;

use App\Enums\DocumentCategory;
use App\Enums\DocumentStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['restaurant_id', 'category', 'expiry_date'])]
class Document extends Model
{
    /** @use HasFactory<\Database\Factories\DocumentFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'category' => DocumentCategory::class,
            'status' => DocumentStatus::class,
            'expiry_date' => 'date',
        ];
    }

    public function restaurant(): BelongsTo
    {
        return $this->belongsTo(Restaurant::class);
    }

    public function photos(): HasMany
    {
        return $this->hasMany(DocumentPhoto::class);
    }

    /**
     * 'valid' / 'expiring_soon' (within 30 days) / 'expired', or null when
     * no expiry date is set — not every category has one (e.g. a cleaning
     * schedule isn't a renewable certificate, so it's left blank).
     */
    public function getExpiryStatusAttribute(): ?string
    {
        if (! $this->expiry_date) {
            return null;
        }

        return match (true) {
            $this->expiry_date->isPast() => 'expired',
            $this->expiry_date->lte(now()->addDays(30)) => 'expiring_soon',
            default => 'valid',
        };
    }
}
