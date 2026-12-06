<?php

use App\Models\Page;
use App\Models\Person;
use Illuminate\Database\Migrations\Migration;

/**
 * The Syndicate page ends with "Its current composition is published here"
 * and published nobody.
 *
 * It is the principal executive body of the university, named on the home page
 * in the same breath as the Academic Council — which got its roster in
 * October. One of the two was then a promise and the other a sentence.
 *
 * This is the same change the council had: point the page at a roster, and the
 * cards appear as soon as somebody is added under People → Syndicate. The
 * page's own wording is left alone; the university wrote it, and it was
 * already describing what this makes true.
 */
return new class extends Migration
{
    public function up(): void
    {
        // whereNull, so a roster somebody has already chosen by hand is not
        // overwritten by a migration they did not ask for.
        Page::withTrashed()->where('slug', 'syndicate')
            ->whereNull('roster_type')
            ->update(['roster_type' => Person::TYPE_SYNDICATE]);
    }

    public function down(): void
    {
        // Only the roster, and only if it is still the one this set. The page,
        // its wording and anybody filed under the Syndicate stay: a migration
        // rolling back should undo its own change, not delete the
        // university's people.
        Page::withTrashed()->where('slug', 'syndicate')
            ->where('roster_type', Person::TYPE_SYNDICATE)
            ->update(['roster_type' => null]);
    }
};
