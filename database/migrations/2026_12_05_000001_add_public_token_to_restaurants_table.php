<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * A stable, opaque, non-enumerable identifier for the public QR-code
     * URL — unlike the auto-increment id (sequentially guessable) or the
     * restaurant name (changes if the owner edits it). Nullable at the
     * database level (no doctrine/dbal available for a later NOT NULL
     * change), but every existing row is backfilled below and the model
     * assigns one on creation, so it's never actually empty in practice.
     */
    public function up(): void
    {
        Schema::table('restaurants', function (Blueprint $table) {
            $table->string('public_token')->nullable()->unique()->after('id');
        });

        DB::table('restaurants')->whereNull('public_token')->orderBy('id')->each(function ($restaurant) {
            DB::table('restaurants')->where('id', $restaurant->id)->update(['public_token' => (string) Str::ulid()]);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('restaurants', function (Blueprint $table) {
            $table->dropColumn('public_token');
        });
    }
};
