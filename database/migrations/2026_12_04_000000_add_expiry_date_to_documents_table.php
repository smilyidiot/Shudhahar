<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Optional per document — only meaningful for categories that are
     * genuinely a renewable certificate (staff health, water quality,
     * pest control, fire safety), left blank for the others.
     */
    public function up(): void
    {
        Schema::table('documents', function (Blueprint $table) {
            $table->date('expiry_date')->nullable()->after('file_path');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('documents', function (Blueprint $table) {
            $table->dropColumn('expiry_date');
        });
    }
};
