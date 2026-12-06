<?php

use App\Models\Person;
use App\Support\OfficeRank;
use Illuminate\Database\Migrations\Migration;

/**
 * The administration page had no idea of rank.
 *
 * It ordered people by their office, and the office order is the university's
 * own — so everybody in the first office, the Vice-Chancellor's Personal
 * Secretary included, stood above the heads of every office below it, and an
 * Office Assistant in Examinations stood above the Director of the IQAC.
 *
 * `priority` is the column the page is ordered by, and the one an editor
 * already drags in People → Officers & Staff. It was 1 for everybody, so the
 * page fell back to alphabetical order inside each office and the office
 * decided everything above that.
 *
 * This writes a starting order into it, read from what each post is called
 * (App\Support\OfficeRank). It is a starting order and not a ruling: from here
 * the order is whatever an editor drags it to, and where the university
 * disagrees with the ladder — on a Deputy Controller against a Director it
 * reasonably might — dragging is the answer and it holds.
 */
return new class extends Migration
{
    public function up(): void
    {
        $people = Person::withTrashed()
            ->whereIn('type', Person::ADMINISTRATION_TYPES)
            ->get(['id', 'position', 'designation', 'priority']);

        // Only where nobody has ever reordered this list. Filament's drag
        // rewrites every row to 1, 2, 3…, so a single row above 1 means an
        // editor has already said what the order should be — and a migration
        // that overwrote that would be taking the decision back off them.
        if ($people->max('priority') > 1) {
            return;
        }

        foreach ($people as $person) {
            Person::withTrashed()->whereKey($person->getKey())->update([
                'priority' => OfficeRank::of($person->position, $person->designation),
            ]);
        }
    }

    public function down(): void
    {
        // Deliberately nothing. Setting these back to 1 would not restore
        // anything — 1 was the absence of an order — and it would throw away
        // whatever order an editor has arranged since.
    }
};
