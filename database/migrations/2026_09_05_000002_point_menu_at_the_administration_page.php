<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * "/faculty/staff" listed the Registrar beside a departmental lab officer, and
 * its address said the Registrar was faculty. The page is now /administration
 * and is grouped by office. The old path still redirects, so this only spares
 * every visitor the extra hop — and renames the menu entry to match, but only
 * where it still carries the label we seeded, so a customised one is left alone.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('menu_items')->where('url', '/faculty/staff')
            ->where('label', 'Officers & Staff')
            ->update(['label' => 'Officers & Administration']);

        DB::table('menu_items')->where('url', '/faculty/staff')
            ->update(['url' => '/administration']);
    }

    public function down(): void
    {
        DB::table('menu_items')->where('url', '/administration')
            ->where('label', 'Officers & Administration')
            ->update(['label' => 'Officers & Staff']);

        DB::table('menu_items')->where('url', '/administration')
            ->update(['url' => '/faculty/staff']);
    }
};
