<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('document_photos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('document_id')->constrained()->cascadeOnDelete();
            $table->string('file_path');
            // Short owner-entered line shown alongside the photo — a
            // description for the purely-photographic categories (e.g.
            // Premises Cleanliness), or the staff member's name for Staff
            // Health, where each photo is one person's check.
            $table->string('caption')->nullable();
            // Read from the photo's own EXIF data at upload time (see
            // PhotoHasGpsAndTimestamp) — this is the "when done" evidence,
            // trusted because it comes from the file itself rather than a
            // manually-entered date that could be backdated.
            $table->dateTime('taken_at');
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('document_photos');
    }
};
