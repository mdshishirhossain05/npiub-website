<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Lets an (office) page point to the person who heads that office and the
 * assistant staff who support it, so the page can show their photo, contact
 * and details. Purely additive — both columns are nullable and default to no
 * one, so every existing page is unaffected.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pages', function (Blueprint $table) {
            if (! Schema::hasColumn('pages', 'head_person_id')) {
                $table->foreignId('head_person_id')
                    ->nullable()
                    ->after('icon')
                    ->comment('The office holder shown on this page (people.id).')
                    ->constrained('people')
                    ->nullOnDelete();
            }
            if (! Schema::hasColumn('pages', 'staff_person_ids')) {
                $table->json('staff_person_ids')
                    ->nullable()
                    ->after('head_person_id')
                    ->comment('Assistant / office staff shown on this page (array of people.id).');
            }
        });
    }

    public function down(): void
    {
        Schema::table('pages', function (Blueprint $table) {
            if (Schema::hasColumn('pages', 'head_person_id')) {
                $table->dropConstrainedForeignId('head_person_id');
            }
            if (Schema::hasColumn('pages', 'staff_person_ids')) {
                $table->dropColumn('staff_person_ids');
            }
        });
    }
};
