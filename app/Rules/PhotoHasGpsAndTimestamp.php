<?php

namespace App\Rules;

use App\Support\PhotoExifData;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;

/**
 * Rejects a hygiene-activity photo that doesn't carry its own GPS and
 * timestamp EXIF data — the whole point of this evidence type is proving
 * an activity actually happened on-site, today, not just that some photo
 * was attached. A screenshot, a re-saved/edited copy, or a camera with
 * location services off all fail this, by design.
 */
class PhotoHasGpsAndTimestamp implements ValidationRule
{
    public function validate(string $attribute, mixed $value, \Closure $fail): void
    {
        if (! $value instanceof UploadedFile) {
            $fail('The :attribute must be a photo file.');

            return;
        }

        $exif = PhotoExifData::fromFile($value->getRealPath());

        if (! $exif->hasGpsAndTimestamp()) {
            $fail('This photo is missing location and timestamp details. Please upload the original photo taken with your camera (not a screenshot or an edited copy) and try again.');
        }
    }
}
