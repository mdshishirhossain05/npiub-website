<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Academic calendar terms. Each term (e.g. "Spring 2026") holds an ordered list
 * of dated events (registration, classes begin, mid-terms, finals, holidays)
 * as JSON so the calendar stays fully editable from the admin panel. Additive:
 * a brand-new table, so no existing data is touched.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('academic_terms')) {
            return;
        }

        Schema::create('academic_terms', function (Blueprint $table) {
            $table->id();
            $table->string('title')->comment('e.g. Spring 2026');
            $table->string('session')->nullable()->comment('Optional sub-label, e.g. 2025–2026 academic year.');
            $table->boolean('is_current')->default(false)->comment('Highlights this term as the running semester.');
            $table->unsignedInteger('sort')->default(0)->comment('Lower numbers appear first.');
            $table->json('events')->nullable()->comment('Ordered list of {event, date, note}.');
            $table->softDeletes();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('academic_terms');
    }
};
