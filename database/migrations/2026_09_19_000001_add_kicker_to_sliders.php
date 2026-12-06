<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A short name for each slide.
 *
 * The headline is a sentence — "Admissions for Spring 2026 are open." — and a
 * sentence cannot be a label. The arrangements that list the slides beside the
 * picture need two or three words per slide, so they get a field of their own
 * rather than the first three words of the sentence, which read as truncation.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sliders', function (Blueprint $table) {
            $table->string('kicker', 32)->nullable()->after('title');
        });
    }

    public function down(): void
    {
        Schema::table('sliders', function (Blueprint $table) {
            $table->dropColumn('kicker');
        });
    }
};
