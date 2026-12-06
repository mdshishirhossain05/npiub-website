<?php

use App\Models\Program;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * MBA above BBA, in the navigation and on the page.
 *
 * Both were created in one pass by the seeder, which numbered them in the
 * order it listed them — bachelor's first because that is how it was typed,
 * not because anyone decided it. Everything that shows programmes sorts by
 * `priority`, so the one number fixes the menu, the department page, the
 * academics index and the home page together.
 *
 * It is a swap within a department rather than a rule about levels. A rule —
 * "graduate before undergraduate everywhere" — would reorder every department
 * the day one adds a master's, which is a decision for whoever adds it and not
 * for this migration. `priority` stays editable in the panel; this only sets
 * the starting order.
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->order('MBA', 'BBA');
    }

    /** The order the seeder produced, restored the same way. */
    public function down(): void
    {
        $this->order('BBA', 'MBA');
    }

    /**
     * Put $first above $second wherever the two share a department.
     *
     * Matched on `degree` — the short form the seeder sets and the panel shows
     * ("BBA", "MBA"), not the full name, which differs between universities
     * and gets edited. A programme whose degree has been changed since is left
     * alone rather than guessed at. Only the two rows move: every other
     * programme keeps the number it has, so a department's own ordering is not
     * rewritten around them.
     */
    private function order(string $first, string $second): void
    {
        $rows = Program::withoutGlobalScopes()
            ->whereIn('degree', [$first, $second])
            ->get(['id', 'department_id', 'degree', 'priority'])
            ->groupBy('department_id');

        foreach ($rows as $pair) {
            $above = $pair->firstWhere('degree', $first);
            $below = $pair->firstWhere('degree', $second);

            if (! $above || ! $below || $above->priority < $below->priority) {
                continue;
            }

            // Swap the two numbers rather than assigning 1 and 2: whatever else
            // sits between them in this department keeps its place.
            DB::table('programs')->where('id', $above->id)->update(['priority' => $below->priority]);
            DB::table('programs')->where('id', $below->id)->update(['priority' => $above->priority]);
        }
    }
};
