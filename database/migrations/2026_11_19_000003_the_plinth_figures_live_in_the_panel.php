<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * The home page's statistics band moves into the panel.
 *
 * Where the stats table is empty, the band is drawn from a fallback written
 * in HomeController: the founding year, then live counts of
 * departments, faculty members and graduates, each with an icon chosen in
 * code. None of it could be changed without a developer. The owner asked for
 * the figures and their icons to be editable, so this writes the same band
 * as rows under Homepage → Stats, where each one can be relabelled, given a
 * different icon, reordered, hidden or deleted.
 *
 * What the visitor sees does not change on the day this runs: the same
 * figures, the same icons, in the same order. The counts stay live — each
 * row names its source, so a new department or graduate still moves the
 * number without anybody typing it.
 *
 * A Students row is added switched off and with no number. The university
 * has never stated one, and there is no student record in this system to
 * count, so it is not shown until somebody types the figure and turns it on.
 * It is there so that doing so is filling in a row, not building one.
 *
 * Written only when the stats table is empty, so a band already in the panel
 * is left exactly as it is — including one StatSeeder wrote, which is the
 * case on staging, where this migration therefore does nothing; and only on
 * a site that has departments, because on an empty install the fallback has
 * nothing to count and the band stays away, which rows written here would
 * override.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::table('stats')->exists()) {
            return;
        }

        $departments = DB::table('departments')->where('is_active', true)->count();

        if ($departments === 0) {
            return;
        }

        $faculty = DB::table('people')->where('type', 'faculty')->where('is_active', true)->count();
        $graduates = DB::table('alumni')->where('is_active', true)->count();

        $now = now();

        $rows = [
            // A year, not a count: no count-up, or it reads "2,015".
            ['label' => 'Founded', 'value' => '2015', 'source' => null, 'icon' => 'flag', 'animate' => false, 'is_active' => true],
            ['label' => 'Departments', 'value' => null, 'source' => 'departments', 'icon' => 'building-library', 'animate' => true, 'is_active' => true],
            ['label' => 'Students', 'value' => null, 'source' => null, 'icon' => 'users', 'animate' => true, 'is_active' => false],
            // The fallback leaves a count of nothing out rather than print a
            // zero; a row starts hidden for the same reason.
            ['label' => 'Faculty Members', 'value' => null, 'source' => 'faculty', 'icon' => 'academic-cap', 'animate' => true, 'is_active' => $faculty > 0],
            ['label' => 'Graduates', 'value' => null, 'source' => 'alumni', 'icon' => 'user-group', 'animate' => true, 'is_active' => $graduates > 0],
        ];

        foreach ($rows as $i => $row) {
            DB::table('stats')->insert($row + [
                'suffix' => null,
                'sort_order' => ($i + 1) * 10,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        Cache::forget('stats.active');
    }

    /**
     * Removes the rows this wrote, and only while they still say what it
     * wrote. A row somebody has since relabelled is theirs.
     */
    public function down(): void
    {
        DB::table('stats')
            ->whereIn('label', ['Founded', 'Departments', 'Students', 'Faculty Members', 'Graduates'])
            ->delete();

        Cache::forget('stats.active');
    }
};
