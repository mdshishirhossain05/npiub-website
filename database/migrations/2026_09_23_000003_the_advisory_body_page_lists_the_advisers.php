<?php

use App\Models\Person;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The Advisory Body page promises names it has no way to show.
 *
 * It sits in the About menu and its own last line reads "The members of the
 * Advisory Body are drawn from academia, industry and public service. Their
 * names and profiles are published here." Nothing was published there, and
 * nothing could be: a page can show a roster of everybody of one kind, and
 * until now there was no kind that meant "adviser". Setting it to leadership
 * would have listed the Vice-Chancellor, the Registrar and the Treasurer.
 *
 * Now there is one. The page shows the advisers, and until the university
 * moves theirs across it shows nothing — which is what it does today.
 *
 * Only a page that has no roster set is touched, so a choice made in the
 * admin panel is never overwritten.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('pages')
            ->where('slug', 'advisory-body')
            ->whereNull('roster_type')
            ->update(['roster_type' => Person::TYPE_ADVISER, 'updated_at' => now()]);
    }

    public function down(): void
    {
        DB::table('pages')
            ->where('slug', 'advisory-body')
            ->where('roster_type', Person::TYPE_ADVISER)
            ->update(['roster_type' => null, 'updated_at' => now()]);
    }
};
