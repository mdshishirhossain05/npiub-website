<?php

use App\Support\IconChoices;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Thirty of the university's sixty-three pages could not be saved at all.
 *
 * Two vocabularies were in use for the same field. The seeder wrote Filament's
 * enum spelling — "OutlinedIdentification" — while the icon picker offers
 * Heroicon's own, "identification". A Filament Select refuses a value that is
 * not among its options, so opening one of those pages, changing a title and
 * pressing Save produced a validation error on a field the editor had never
 * touched, and the work was lost.
 *
 * It is very likely how two office pages came back empty twice: somebody
 * editing a page that will not save, trying again, and the content box going
 * with it.
 *
 * Every stored name is translated to the one the picker offers. Where no icon
 * of that name exists the field is emptied rather than left holding something
 * unsaveable — the page can then be saved and an icon chosen.
 */
return new class extends Migration
{
    public function up(): void
    {
        $valid = IconChoices::names();

        DB::table('pages')
            ->whereNotNull('icon')
            ->where('icon', '!=', '')
            ->orderBy('id')
            ->select('id', 'icon')
            ->chunk(200, function ($pages) use ($valid) {
                foreach ($pages as $page) {
                    if (in_array($page->icon, $valid, true)) {
                        continue;
                    }

                    DB::table('pages')->where('id', $page->id)->update([
                        'icon' => IconChoices::fromLegacy($page->icon),
                        'updated_at' => now(),
                    ]);
                }
            });
    }

    public function down(): void
    {
        // Nothing to put back. The names this removes are ones the panel would
        // not accept, and no page is worse off holding a name it can save.
    }
};
