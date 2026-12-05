<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hygiene_activity_photos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hygiene_activity_log_id')->constrained()->cascadeOnDelete();
            $table->string('file_path');
            // Read from the photo's own EXIF data at upload time (see
            // PhotoHasGpsAndTimestamp) — this is the actual evidence that
            // the photo was taken on-site, today, not just when the row
            // was inserted.
            $table->dateTime('taken_at');
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hygiene_activity_photos');
    }
};
