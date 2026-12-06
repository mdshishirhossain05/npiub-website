<?php

use App\Models\MenuItem;
use App\Models\Page;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Two moves the university asked for.
 *
 * The Vice-Chancellor's message was a page of its own that nothing linked to.
 * It now shows on the Office of the Vice-Chancellor, under the card for the
 * office holder — which is the page somebody looking for it would open.
 *
 * And "Deans of Faculty" leaves Faculty & Staff for the top of Academic, as
 * "Advisor & Dean": the deans are academic leadership rather than staff, and
 * the adviser to the university belongs at the head of that list.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pages', function (Blueprint $table) {
            if (! Schema::hasColumn('pages', 'message_page_id')) {
                // A message written elsewhere that this page should carry —
                // the Vice-Chancellor's, on the office he holds. Explicit
                // rather than inferred: a page that quietly pulls in another
                // page by a rule nobody can see is a page nobody can fix.
                $table->foreignId('message_page_id')->nullable()->after('feature_person_id')
                    ->constrained('pages')->nullOnDelete();
            }
        });

        $this->showTheMessageOnTheOffice();
        $this->moveTheDeansToAcademic();
    }

    public function down(): void
    {
        Schema::table('pages', function (Blueprint $table) {
            if (Schema::hasColumn('pages', 'message_page_id')) {
                $table->dropConstrainedForeignId('message_page_id');
            }
        });
    }

    private function showTheMessageOnTheOffice(): void
    {
        $office = Page::where('slug', 'office-vice-chancellor')->first();
        $message = Page::where('slug', 'vice-chancellors-message')->first();

        if (! $office || ! $message) {
            return;
        }

        // The query builder rather than the model, deliberately. Eloquent
        // caches a table's column list in a static, per class, for the life of
        // the process — and that cache was filled before this migration added
        // the column. Mass-assigning it here does not fail; it is dropped in
        // silence, which is worse.
        DB::table('pages')->where('id', $office->id)->update(['message_page_id' => $message->id]);

        // It is reached through the office now, so it stays out of the menu
        // rather than being a second door to the same room.
        $message->update(['show_in_menu' => false]);
    }

    private function moveTheDeansToAcademic(): void
    {
        Page::where('slug', 'faculty-deans')->update(['title' => 'Advisor & Dean']);

        $item = MenuItem::where('url', '/faculty/deans')->first();
        $academic = MenuItem::whereNull('parent_id')->where('label', 'Academic')->first();

        if (! $item || ! $academic) {
            return;
        }

        // Everything already under Academic moves down one so the advisers and
        // deans sit at the head of the list, which is where the university
        // asked for them.
        MenuItem::where('parent_id', $academic->id)->increment('sort_order');

        $item->update([
            'parent_id' => $academic->id,
            'menu_id' => $academic->menu_id,
            'label' => 'Advisor & Dean',
            'sort_order' => 0,
        ]);
    }
};
