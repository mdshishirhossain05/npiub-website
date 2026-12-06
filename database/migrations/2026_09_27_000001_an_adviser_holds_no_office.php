<?php

use App\Models\Person;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * An adviser advises the university and belongs to none of its offices.
 *
 * The site used to say otherwise in two places, and the university corrected
 * both: advisers came off Officers & Administration, and then off the office
 * pages as well. Nothing reads an adviser's office any more, and the panel no
 * longer offers the field, so a value left in the column is a fact the site
 * states nowhere and nobody can edit — the kind that surfaces a year later in
 * a report and is believed.
 *
 * Nothing is lost. At the time of writing not one of the university's seven
 * advisers has an office set, and for any that did the value drove no page:
 * their office page skips them and the administration page has none of them.
 *
 * The headship goes with it, because head of no office is not a rank — the
 * model refuses to store it, and a row written straight at the database is
 * exactly how one would get here.
 *
 * down() cannot put back a value it did not record, and says so rather than
 * pretending: there is nothing to restore it to.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('people')
            ->where('type', Person::TYPE_ADVISER)
            ->where(fn ($q) => $q->whereNotNull('office_page_id')->orWhere('is_office_head', true))
            ->update([
                'office_page_id' => null,
                'is_office_head' => false,
                'updated_at' => now(),
            ]);
    }

    public function down(): void
    {
        // Deliberately empty. See above.
    }
};
