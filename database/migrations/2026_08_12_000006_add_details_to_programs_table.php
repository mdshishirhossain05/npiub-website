<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Enriches programmes with the fuller information a university prospectus
 * carries: career prospects, admission requirements, intake and application
 * details. All columns are additive and nullable.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('programs', function (Blueprint $table) {
            $table->longText('career_prospects')->nullable()->after('curriculum')
                ->comment('Career paths and job prospects for graduates.');
            $table->longText('admission_requirements')->nullable()->after('career_prospects')
                ->comment('Eligibility and entry requirements.');
            $table->unsignedInteger('seats')->nullable()->after('fees')
                ->comment('Number of seats / intake capacity.');
            $table->date('application_deadline')->nullable()->after('seats')
                ->comment('Next application deadline, if any.');
            $table->boolean('is_admission_open')->default(false)->after('application_deadline')
                ->comment('Show an "admission open" badge for this programme.');
        });
    }

    public function down(): void
    {
        Schema::table('programs', function (Blueprint $table) {
            $table->dropColumn(['career_prospects', 'admission_requirements', 'seats', 'application_deadline', 'is_admission_open']);
        });
    }
};
