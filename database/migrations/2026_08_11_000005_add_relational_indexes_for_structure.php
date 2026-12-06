<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Rounds out the academic structure with the indexes a well-normalised schema
 * should have: every foreign key that is queried is indexed, and the faculties
 * table gets the same ordering/visibility indexes its siblings already carry.
 *
 * Purely additive — no data is touched.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('departments', function (Blueprint $table) {
            $table->index('faculty_id');
            $table->index('head_person_id');
        });

        Schema::table('faculties', function (Blueprint $table) {
            $table->index('dean_person_id');
            $table->index('priority');
            $table->index('is_active');
        });

        Schema::table('programs', function (Blueprint $table) {
            $table->index('department_id');
            $table->index('is_active');
        });

        Schema::table('people', function (Blueprint $table) {
            $table->index('department_id');
            $table->index('is_active');
        });
    }

    public function down(): void
    {
        Schema::table('departments', function (Blueprint $table) {
            $table->dropIndex(['faculty_id']);
            $table->dropIndex(['head_person_id']);
        });

        Schema::table('faculties', function (Blueprint $table) {
            $table->dropIndex(['dean_person_id']);
            $table->dropIndex(['priority']);
            $table->dropIndex(['is_active']);
        });

        Schema::table('programs', function (Blueprint $table) {
            $table->dropIndex(['department_id']);
            $table->dropIndex(['is_active']);
        });

        Schema::table('people', function (Blueprint $table) {
            $table->dropIndex(['department_id']);
            $table->dropIndex(['is_active']);
        });
    }
};
