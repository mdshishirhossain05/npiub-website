<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Adds the fuller set of faculty-profile fields a university directory needs:
 * office location and hours, specialisation, awards, memberships, joining date
 * and extra academic links. All additive and nullable; used mainly by Faculty.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('people', function (Blueprint $table) {
            $table->string('specialization')->nullable()->after('research_interests')
                ->comment('Primary area(s) of specialisation.');
            $table->longText('awards')->nullable()->after('publications')
                ->comment('Awards, honours and recognitions.');
            $table->longText('memberships')->nullable()->after('awards')
                ->comment('Professional bodies and memberships.');
            $table->string('office_room')->nullable()->after('office_type')
                ->comment('Office / room number.');
            $table->string('office_hours')->nullable()->after('office_room')
                ->comment('Consultation / office hours.');
            $table->date('joining_date')->nullable()->after('office_hours')
                ->comment('Date the person joined the university.');
            $table->string('researchgate')->nullable()->after('orcid')
                ->comment('ResearchGate profile URL.');
            $table->string('website')->nullable()->after('researchgate')
                ->comment('Personal or academic website URL.');
        });
    }

    public function down(): void
    {
        Schema::table('people', function (Blueprint $table) {
            $table->dropColumn([
                'specialization', 'awards', 'memberships', 'office_room',
                'office_hours', 'joining_date', 'researchgate', 'website',
            ]);
        });
    }
};
