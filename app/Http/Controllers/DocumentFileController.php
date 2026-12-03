<?php

namespace App\Http\Controllers;

use App\Models\Document;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

/**
 * Streams an uploaded compliance document inline (image/PDF preview or
 * download), scoped to the restaurant's owner or an officer — the same
 * audience as DocumentPolicy::view.
 */
class DocumentFileController extends Controller
{
    public function __invoke(Document $document)
    {
        Gate::authorize('view', $document);

        abort_unless(Storage::disk('local')->exists($document->file_path), 404);

        return Storage::disk('local')->response($document->file_path);
    }
}
