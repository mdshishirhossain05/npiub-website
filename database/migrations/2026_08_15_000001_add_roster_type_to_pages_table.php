<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Lets a page display a roster of people (e.g. the Board of Trustees) as a
 * professional card grid instead of a plain table. Additive and nullable, so
 * every existing page is unaffected.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pages', function (Blueprint $table) {
            if (! Schema::hasColumn('pages', 'roster_type')) {
                $table->string('roster_type')->nullable()->after('staff_person_ids')
                    ->comment('If set, shows a card roster of all active people of this type (e.g. trustee).');
            }
        });
    }

    public function down(): void
    {
        Schema::table('pages', function (Blueprint $table) {
            if (Schema::hasColumn('pages', 'roster_type')) {
                $table->dropColumn('roster_type');
            }
        });
    }
};
