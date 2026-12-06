<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('menu_items', function (Blueprint $table) {
            // How the item behaves at render time.
            //   link      — a manual label + address
            //   page_group— expands to the published pages of a menu group (dynamic)
            //   academic  — expands to the faculty / department tree (dynamic)
            //   heading   — a non-clickable section label inside a dropdown
            //   divider   — a horizontal rule inside a dropdown
            if (! Schema::hasColumn('menu_items', 'type')) {
                $table->string('type')->default('link')->after('parent_id');
            }
            // For type=page_group: the menu group key (about, offices, research, ...).
            if (! Schema::hasColumn('menu_items', 'dynamic_source')) {
                $table->string('dynamic_source')->nullable()->after('route');
            }
        });
    }

    public function down(): void
    {
        Schema::table('menu_items', function (Blueprint $table) {
            $table->dropColumn(['type', 'dynamic_source']);
        });
    }
};
