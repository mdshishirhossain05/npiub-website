<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * "Advisor & Dean" becomes "Deans of Faculty".
 *
 * The page no longer shows an adviser — the Advisory Body has a page of its
 * own, with the Chief Advisor at the head of it — so a title promising one
 * is a title promising something the page does not have. The code default
 * changed with the view; this reaches the two places the database holds the
 * old wording, which no deployment would otherwise touch:
 *
 *   - the menu entry pointing at /faculty/deans, which reads "Advisor &
 *     Dean" on the live site even though MenuSeeder has said "Deans of
 *     Faculty" for as long as it has existed, so somebody renamed it by hand;
 *   - the faculty-deans page row, whose title is what the heading prints.
 *
 * Both are changed only where they still carry exactly the old wording. A
 * title somebody has since set to something else is theirs and is left
 * alone — which is also why this does not touch feature_person_id. Nothing
 * reads that column on this page any more, and clearing it would throw away
 * a choice made in the panel to tidy up a view.
 */
return new class extends Migration
{
    private const OLD = 'Advisor & Dean';

    private const NEW = 'Deans of Faculty';

    public function up(): void
    {
        DB::table('menu_items')
            ->where('url', '/faculty/deans')
            ->where('label', self::OLD)
            ->update(['label' => self::NEW]);

        DB::table('pages')
            ->where('slug', 'faculty-deans')
            ->where('title', self::OLD)
            ->update(['title' => self::NEW]);
    }

    public function down(): void
    {
        DB::table('menu_items')
            ->where('url', '/faculty/deans')
            ->where('label', self::NEW)
            ->update(['label' => self::OLD]);

        DB::table('pages')
            ->where('slug', 'faculty-deans')
            ->where('title', self::NEW)
            ->update(['title' => self::OLD]);
    }
};
