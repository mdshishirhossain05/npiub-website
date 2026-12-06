<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('people', function (Blueprint $table) {
            $table->string('designation')->nullable()->after('position');
            $table->longText('experience')->nullable()->after('biography');
            $table->longText('publications')->nullable()->after('experience');
            $table->string('google_scholar')->nullable()->after('whatsapp');
            $table->string('orcid')->nullable()->after('google_scholar');
        });
    }

    public function down(): void
    {
        Schema::table('people', function (Blueprint $table) {
            $table->dropColumn(['designation', 'experience', 'publications', 'google_scholar', 'orcid']);
        });
    }
};
