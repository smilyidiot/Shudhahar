<?php

namespace App\Models;

use App\Enums\HygieneActivityType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['restaurant_id', 'activity_type', 'performed_by', 'performed_at', 'notes'])]
class HygieneActivityLog extends Model
{
    /** @use HasFactory<\Database\Factories\HygieneActivityLogFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'activity_type' => HygieneActivityType::class,
            'performed_at' => 'datetime',
        ];
    }

    public function restaurant(): BelongsTo
    {
        return $this->belongsTo(Restaurant::class);
    }

    public function performedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'performed_by');
    }

    public function photos(): HasMany
    {
        return $this->hasMany(HygieneActivityPhoto::class);
    }
}
