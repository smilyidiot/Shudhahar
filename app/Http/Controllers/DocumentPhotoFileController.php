<?php

namespace App\Http\Controllers;

use App\Models\DocumentPhoto;
use Illuminate\Support\Facades\Storage;

/**
 * Streams a compliance-document photo inline. Compliance evidence is now
 * public-facing once a restaurant is verified — same audience as
 * HygieneActivityPhotoController — regardless of that specific category's
 * own approve/reject status, matching the product decision to show all
 * uploaded evidence once a restaurant has been verified at all.
 */
class DocumentPhotoFileController extends Controller
{
    public function __invoke(DocumentPhoto $documentPhoto)
    {
        $restaurant = $documentPhoto->document->restaurant;

        $isVerified = $restaurant->status->value === 'verified';
        $isAuthorizedPreviewer = auth()->check()
            && (auth()->user()->hasRole('officer') || auth()->id() === $restaurant->owner_id);

        abort_unless($isVerified || $isAuthorizedPreviewer, 404);
        abort_unless(Storage::disk('local')->exists($documentPhoto->file_path), 404);

        return Storage::disk('local')->response($documentPhoto->file_path);
    }
}
