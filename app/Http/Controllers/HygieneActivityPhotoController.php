<?php

namespace App\Http\Controllers;

use App\Models\HygieneActivityPhoto;
use Illuminate\Support\Facades\Storage;

/**
 * Streams a hygiene-activity photo inline. Unlike compliance documents
 * (DocumentFileController), these are intentionally public-facing evidence
 * — the whole point of the daily log is that a customer can see it without
 * an account — so the audience here mirrors RestaurantProfile::mount():
 * anyone once the restaurant is verified, plus the owner/an officer early.
 */
class HygieneActivityPhotoController extends Controller
{
    public function __invoke(HygieneActivityPhoto $hygieneActivityPhoto)
    {
        $restaurant = $hygieneActivityPhoto->activityLog->restaurant;

        $isVerified = $restaurant->status->value === 'verified';
        $isAuthorizedPreviewer = auth()->check()
            && (auth()->user()->hasRole('officer') || auth()->id() === $restaurant->owner_id);

        abort_unless($isVerified || $isAuthorizedPreviewer, 404);
        abort_unless(Storage::disk('local')->exists($hygieneActivityPhoto->file_path), 404);

        return Storage::disk('local')->response($hygieneActivityPhoto->file_path);
    }
}
