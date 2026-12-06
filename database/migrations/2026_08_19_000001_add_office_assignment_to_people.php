<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Move office holder/staff assignment onto the person: an officer picks their
 * office (a page) and whether they head it, straight from the People form, and
 * they then appear on that office's page. Additive; existing page-side
 * assignments are backfilled so nothing is lost.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('people', function (Blueprint $table) {
            $table->foreignId('office_page_id')->nullable()->after('office_type')
                ->constrained('pages')->nullOnDelete()
                ->comment('The office (page) this person belongs to; shown on that office page.');
            $table->boolean('is_office_head')->default(false)->after('office_page_id')
                ->comment('True if this person heads the office (vs. an officer/staff member).');
        });

        // Backfill from the existing page-side head/staff assignments.
        foreach (DB::table('pages')->where('menu_group', 'offices')->get() as $pg) {
            if (! empty($pg->head_person_id)) {
                DB::table('people')->where('id', $pg->head_person_id)
                    ->update(['office_page_id' => $pg->id, 'is_office_head' => true]);
            }

            $staff = json_decode($pg->staff_person_ids ?? '[]', true) ?: [];
            foreach ($staff as $sid) {
                DB::table('people')->where('id', $sid)->whereNull('office_page_id')
                    ->update(['office_page_id' => $pg->id, 'is_office_head' => false]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('people', function (Blueprint $table) {
            $table->dropConstrainedForeignId('office_page_id');
            $table->dropColumn('is_office_head');
        });
    }
};
