<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Lets a department decide whether the Dean's message appears on its page.
 *
 * The message belongs to the faculty, not the department, and is written on
 * the faculty's own form. The department page borrows it — so a department
 * editor could see a block on their page with no field behind it anywhere in
 * their form, and no way to take it down.
 *
 * Defaults to on, because that is what every department page does today and a
 * migration should not quietly change what the site shows.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('departments', function (Blueprint $table) {
            $table->boolean('show_dean_message')->default(true)->after('head_message');
        });
    }

    public function down(): void
    {
        Schema::table('departments', function (Blueprint $table) {
            $table->dropColumn('show_dean_message');
        });
    }
};
