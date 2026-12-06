<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Adds an event date and location to gallery albums. Additive and nullable.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('gallery_albums', function (Blueprint $table) {
            $table->date('event_date')->nullable()->after('description')
                ->comment('When the photos were taken / the event happened.');
            $table->string('location')->nullable()->after('event_date')
                ->comment('Where the event took place.');
        });
    }

    public function down(): void
    {
        Schema::table('gallery_albums', function (Blueprint $table) {
            $table->dropColumn(['event_date', 'location']);
        });
    }
};
