<?php

use App\Support\GovernanceCopy;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Three pages in the About menu shipped holding a promise instead of a page.
 *
 * "The members of the Board of Trustees will be listed here." prints at the
 * top of a page that lists all seventeen of them, so the first line of the
 * page argues with the rest of it. Syndicate and Academic Council are worse:
 * there the one sentence is the whole page, under a heading and a breadcrumb,
 * with the section menu down the side and nothing beside it.
 *
 * This writes a description of each body in place of the promise — but only
 * where the body is still, character for character, the sentence that shipped.
 * A page anybody has touched does not match and is not touched here.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (GovernanceCopy::PAGES as $slug => $copy) {
            DB::table('pages')
                ->where('slug', $slug)
                ->where('content', $copy['was'])
                ->update(['content' => $copy['now'], 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        foreach (GovernanceCopy::PAGES as $slug => $copy) {
            DB::table('pages')
                ->where('slug', $slug)
                ->where('content', $copy['now'])
                ->update(['content' => $copy['was'], 'updated_at' => now()]);
        }
    }
};
