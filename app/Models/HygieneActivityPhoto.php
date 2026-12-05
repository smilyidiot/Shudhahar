<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['hygiene_activity_log_id', 'file_path', 'taken_at', 'latitude', 'longitude'])]
class HygieneActivityPhoto extends Model
{
    /** @use HasFactory<\Database\Factories\HygieneActivityPhotoFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'taken_at' => 'datetime',
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
        ];
    }

    public function activityLog(): BelongsTo
    {
        return $this->belongsTo(HygieneActivityLog::class, 'hygiene_activity_log_id');
    }

    public function getUrlAttribute(): string
    {
        return route('hygiene-photos.show', $this);
    }
}
