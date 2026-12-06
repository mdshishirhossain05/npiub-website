<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Structured, repeatable CV data for faculty: each qualification, position,
 * publication and award is its own record (degree/institution/year, etc.)
 * rather than one free-text blob — so an international-standard profile can be
 * built field by field. Stored as JSON; additive and nullable.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('people', function (Blueprint $table) {
            $table->json('education')->nullable()->after('degrees')
                ->comment('List of {degree, field, institution, year}.');
            $table->json('work_experience')->nullable()->after('experience')
                ->comment('List of {title, organisation, from, to, description}.');
            $table->json('publication_list')->nullable()->after('publications')
                ->comment('List of {title, venue, year, url, authors}.');
            $table->json('awards_list')->nullable()->after('awards')
                ->comment('List of {title, issuer, year}.');
        });
    }

    public function down(): void
    {
        Schema::table('people', function (Blueprint $table) {
            $table->dropColumn(['education', 'work_experience', 'publication_list', 'awards_list']);
        });
    }
};
