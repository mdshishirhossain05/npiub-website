<?php

use App\Support\Masthead;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * The three earlier banner arrangements are gone, so anything still set to one
 * of them is moved to its nearest survivor rather than snapping back to the
 * default — a site that quietly changes how its front page looks because of a
 * deployment is a site nobody trusts.
 *
 *   bottom → index    the same shade over the lower half, now with the frames
 *                     named beside it
 *   plate  → curtain  the same solid surface for the words, now floor to
 *                     ceiling instead of one corner
 *   split  → curtain  the same promise: not one letter on the photograph
 */
return new class extends Migration
{
    private const MOVED = [
        'bottom' => 'index',
        'plate' => 'curtain',
        'split' => 'curtain',
    ];

    public function up(): void
    {
        foreach (self::MOVED as $was => $now) {
            DB::table('site_settings')
                ->where('group', Masthead::GROUP)
                ->where('key', Masthead::KEY)
                ->where('value', $was)
                ->update(['value' => $now, 'updated_at' => now()]);
        }

        Cache::flush();
    }

    public function down(): void
    {
        // The arrangements they named no longer exist, so there is nothing
        // honest to move them back to.
    }
};
