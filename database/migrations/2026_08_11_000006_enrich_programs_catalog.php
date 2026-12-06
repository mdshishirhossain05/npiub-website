<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Elevates `programs` from a loose list into a proper academic catalogue:
 * a unique programme code, the degree awarded, numeric credit hours and
 * duration, and a featured flag for the homepage. Existing free-text columns
 * are kept so no data is lost during the transition.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('programs', function (Blueprint $table) {
            $table->string('code')->nullable()->after('slug')
                ->comment('Short catalogue code, e.g. BSC-CSE, MBA.');
            $table->string('degree')->nullable()->after('code')
                ->comment('Degree awarded on completion, e.g. B.Sc., BBA, M.Sc.');
            $table->unsignedSmallInteger('credit_hours')->nullable()->after('total_credits')
                ->comment('Total credit hours as a number, for sorting and display.');
            $table->decimal('duration_years', 3, 1)->nullable()->after('duration')
                ->comment('Programme length in years, e.g. 4.0, 1.5.');
            $table->boolean('is_featured')->default(false)->after('is_active')
                ->comment('Highlight on the homepage and admissions page.');

            $table->index('is_featured');
        });
    }

    public function down(): void
    {
        Schema::table('programs', function (Blueprint $table) {
            $table->dropIndex(['is_featured']);
            $table->dropColumn(['code', 'degree', 'credit_hours', 'duration_years', 'is_featured']);
        });
    }
};
