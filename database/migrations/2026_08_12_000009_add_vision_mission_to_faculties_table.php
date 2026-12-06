<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Adds vision and mission statements for each faculty. Additive and nullable.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('faculties', function (Blueprint $table) {
            $table->longText('vision')->nullable()->after('summary')
                ->comment('The faculty\'s vision statement.');
            $table->longText('mission')->nullable()->after('vision')
                ->comment('The faculty\'s mission statement.');
        });
    }

    public function down(): void
    {
        Schema::table('faculties', function (Blueprint $table) {
            $table->dropColumn(['vision', 'mission']);
        });
    }
};
