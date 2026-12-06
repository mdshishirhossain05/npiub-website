<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Adds an optional homepage "message" for leadership people (e.g. the
 * Vice-Chancellor). These fields feed the homepage Vice-Chancellor section so
 * the greeting is editable from the admin panel instead of being hard-coded.
 * Purely additive — existing rows are untouched.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('people', function (Blueprint $table) {
            $table->text('home_quote')->nullable()->after('biography')
                ->comment('Short highlighted pull-quote shown on the home page.');
            $table->longText('home_message')->nullable()->after('home_quote')
                ->comment('Fuller welcome message shown on the home page.');
        });
    }

    public function down(): void
    {
        Schema::table('people', function (Blueprint $table) {
            $table->dropColumn(['home_quote', 'home_message']);
        });
    }
};
