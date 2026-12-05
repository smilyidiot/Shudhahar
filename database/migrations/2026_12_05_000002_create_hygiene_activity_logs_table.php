<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hygiene_activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('restaurant_id')->constrained()->cascadeOnDelete();
            $table->string('activity_type');
            $table->foreignId('performed_by')->constrained('users')->cascadeOnDelete();
            $table->dateTime('performed_at');
            $table->text('notes')->nullable();
            $table->timestamps();

            // "One log per type per day" is enforced in application code
            // (not a unique index here) so an officer can later question or
            // flag a specific day's entry without fighting a DB constraint.
            $table->index(['restaurant_id', 'activity_type', 'performed_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hygiene_activity_logs');
    }
};
