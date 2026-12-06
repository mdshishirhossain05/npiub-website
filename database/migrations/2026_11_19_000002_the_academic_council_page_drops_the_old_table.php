<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The Academic Council page stops carrying the old site's member table.
 *
 * The page has listed its members as cards since October, from the people
 * filed under Academic Council. The table copied from the previous site was
 * left in the page text, and the view has been cutting it out at render time
 * whenever at least one card exists. That made the table a fallback nobody
 * chose: with no member entered, the page showed a twelve-row list in Bengali
 * that nobody maintains; with one entered, the other eleven names vanished.
 *
 * The owner's decision is that members are entered in the panel, and the old
 * list goes. So the table is removed from the stored text. Everything else in
 * the page text, including the heading above where the table stood, is kept:
 * that heading now sits above the cards.
 *
 * Only <table> elements are removed, and only on this one page. The Syndicate
 * page still holds its table, and the view still trims it, which is a
 * separate decision.
 */
return new class extends Migration
{
    public function up(): void
    {
        $page = DB::table('pages')->where('slug', 'academic-council')->first(['id', 'content']);

        if (! $page || ! is_string($page->content)) {
            return;
        }

        $without = preg_replace('/<table\b[^>]*>.*?<\/table>/is', '', $page->content);

        if ($without === null || $without === $page->content) {
            return;
        }

        DB::table('pages')->where('id', $page->id)->update(['content' => $without]);
    }

    /**
     * Not reversible. The removed rows are not kept anywhere in the database,
     * and inventing them back would put a list on the page that the owner has
     * retired. The original list remains in git history, in
     * database/seeders/LegacyContentSeeder.php before this change.
     */
    public function down(): void
    {
        //
    }
};
