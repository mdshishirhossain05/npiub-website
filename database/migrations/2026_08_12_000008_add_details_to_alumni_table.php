<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Adds richer profile fields for alumni: employer, job title, a short
 * testimonial and an achievements write-up. All additive and nullable.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('alumni', function (Blueprint $table) {
            $table->string('company')->nullable()->after('current_position')
                ->comment('Current employer / organisation.');
            $table->string('designation')->nullable()->after('company')
                ->comment('Current job title.');
            $table->text('testimonial')->nullable()->after('bio')
                ->comment('A short quote for the Notable Alumni section.');
            $table->longText('achievements')->nullable()->after('testimonial')
                ->comment('Notable achievements and milestones.');
        });
    }

    public function down(): void
    {
        Schema::table('alumni', function (Blueprint $table) {
            $table->dropColumn(['company', 'designation', 'testimonial', 'achievements']);
        });
    }
};
