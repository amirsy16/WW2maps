<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Converts `title` and `description` from plain strings to JSON objects
 * so that they can store multilingual content:
 *   { "en": "...", "id": "..." }
 *
 * The seeder re-seeds from the extended JSON, so the columns will be
 * populated in the new format after running:
 *   php artisan migrate && php artisan db:seed --class=Ww2EventSeeder
 */
return new class extends Migration
{
    public function up(): void
    {
        // Truncate existing rows so MySQL can safely change plain-string
        // columns to JSON. The Ww2EventSeeder will repopulate the table
        // with the multilingual data immediately after this migration.
        DB::table('ww2_events')->truncate();

        Schema::table('ww2_events', function (Blueprint $table) {
            // title: VARCHAR → JSON
            $table->json('title')->change();
            // description: TEXT → JSON
            $table->json('description')->change();
        });
    }

    public function down(): void
    {
        Schema::table('ww2_events', function (Blueprint $table) {
            $table->string('title')->change();
            $table->text('description')->change();
        });
    }
};
