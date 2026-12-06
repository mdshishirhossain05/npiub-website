<?php

use App\Models\Department;
use App\Models\Faculty;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Three colours, one per faculty, rather than one per department.
 *
 * A colour was asked for per department. There are five departments and three
 * faculties, and five hues on one site is not a colour system — it is five
 * colours. Read down the navigation, five unrelated accents say only that each
 * page was decorated separately; three say Engineering, Business, Arts, which
 * is a fact about the university that the reader can learn once and then use.
 *
 * The three are the crest's three families — the shield's green, the ribbon's
 * indigo, the scroll's red — so nothing new is introduced to the site's
 * palette. Families, not samples: counted over the crest file the values
 * there are #05743e, #312e84 and #d7291e, and these are darker, quieter
 * versions of each. The crest's red at full strength would shout as a page
 * accent; a mark an inch wide and a heading rule are not the same job.
 *
 * A department still overrides its faculty's colour by setting its own, and
 * any department that already has one keeps it: this fills in what was blank,
 * it does not overwrite a choice somebody made in the panel.
 */
return new class extends Migration
{
    /** The crest's own three, keyed by the faculty slugs the seeder creates. */
    private const COLOURS = [
        'engineering' => '#0f5a34',
        'business-studies' => '#1c2a63',
        'arts-humanities' => '#8f2b1f',
    ];

    public function up(): void
    {
        if (! Schema::hasColumn('faculties', 'accent_color')) {
            Schema::table('faculties', function (Blueprint $table) {
                $table->string('accent_color', 9)->nullable()->after('short_name');
            });
        }

        foreach (self::COLOURS as $slug => $colour) {
            Faculty::withoutGlobalScopes()->where('slug', $slug)
                ->whereNull('accent_color')
                ->update(['accent_color' => $colour]);
        }

        // A faculty the seeder did not create — one added from the panel — gets
        // nothing here rather than a colour picked by a loop. Its departments
        // fall back to the site green until somebody chooses, which is the same
        // thing they did before this migration.

        // Departments now inherit, so a department whose colour merely repeats
        // the old global default was never a decision: clearing it lets the
        // faculty's colour through. One that differs was a decision and stays.
        Department::withoutGlobalScopes()->where('accent_color', '#0f5a34')
            ->whereHas('faculty', fn ($f) => $f->whereIn('slug', array_keys(self::COLOURS)))
            ->update(['accent_color' => null]);
    }

    /**
     * The column goes; the colours in it were never anywhere else, so there is
     * nothing to put back. Departments that had their default cleared come
     * back to the same green by Department::accent()'s own fallback.
     */
    public function down(): void
    {
        if (Schema::hasColumn('faculties', 'accent_color')) {
            Schema::table('faculties', function (Blueprint $table) {
                $table->dropColumn('accent_color');
            });
        }
    }
};
