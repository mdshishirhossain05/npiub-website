<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Until now nothing stopped two people being marked head of the same office,
 * and the office page silently showed whichever of them sorted first by name.
 * Appointing a real office holder where a placeholder already sat therefore
 * made the new person disappear.
 *
 * The model now stands the previous head down on save, but records saved before
 * that are still doubled up. Keep the most recently updated head of each office
 * — the one an editor touched last, which is the appointment they meant — and
 * move the rest to that office's staff. Nobody is deleted or unpublished.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Walk oldest-first and let each office's last row win, so the keeper is
        // the most recently edited head rather than whichever has the highest id.
        $winners = [];
        foreach (DB::table('people')
            ->select('id', 'office_page_id', 'updated_at')
            ->whereNotNull('office_page_id')
            ->where('is_office_head', true)
            ->whereNull('deleted_at')
            ->orderBy('updated_at')
            ->orderBy('id')
            ->get() as $row) {
            $winners[$row->office_page_id] = $row->id;
        }

        if ($winners === []) {
            return;
        }

        DB::table('people')
            ->whereNotNull('office_page_id')
            ->where('is_office_head', true)
            ->whereNotIn('id', array_values($winners))
            ->update(['is_office_head' => false]);
    }

    public function down(): void
    {
        // Demoting a duplicate head is a repair, not a schema change: which of
        // the two an office wanted is not recoverable, so there is nothing
        // meaningful to put back.
    }
};
