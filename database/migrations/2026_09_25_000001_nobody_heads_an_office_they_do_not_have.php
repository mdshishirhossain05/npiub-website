<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Stands down anyone marked as heading an office they are not attached to.
 *
 * Clearing somebody's office left the flag behind, so their card went on
 * wearing an "Office Holder" badge with no office behind it. The university
 * saw it on the administration page after taking three advisers out of the
 * offices they had been put in: the office went, the badge stayed.
 *
 * The model refuses to save the state now. This clears the rows that already
 * hold it.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('people')
            ->whereNull('office_page_id')
            ->where('is_office_head', true)
            ->update(['is_office_head' => false, 'updated_at' => now()]);
    }

    public function down(): void
    {
        // Nothing to put back: the state this removes cannot be described
        // ("head of which office?"), and it was never meant to exist.
    }
};
