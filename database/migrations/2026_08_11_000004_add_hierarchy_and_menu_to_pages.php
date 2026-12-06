<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Turns `pages` into a proper hierarchical, navigation-aware content tree.
 *
 * A page can belong to a parent (e.g. "History" under "About"), be assigned to
 * a masthead dropdown group, and carry ordering/menu-visibility metadata. This
 * is what powers the header submenus from the database instead of hard-coded
 * links, and lets a section page render a sidebar of its children.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pages', function (Blueprint $table) {
            $table->foreignId('parent_id')->nullable()->after('id')
                ->constrained('pages')->nullOnDelete()
                ->comment('Parent page for section hierarchy (e.g. About → History).');
            $table->string('menu_group')->nullable()->after('template')
                ->comment('Masthead dropdown this page appears under: about, admissions, research, offices, quick_links.');
            $table->string('icon')->nullable()->after('menu_group')
                ->comment('Optional heroicon name for menus and section cards.');
            $table->text('excerpt')->nullable()->after('icon')
                ->comment('Short summary used in menus, section listings and cards.');
            $table->unsignedInteger('sort_order')->default(0)->after('excerpt')
                ->comment('Ordering within a menu group or parent section.');
            $table->boolean('show_in_menu')->default(false)->after('sort_order')
                ->comment('Whether this page is surfaced in the masthead navigation.');

            $table->index('menu_group');
            $table->index('sort_order');
            $table->index('show_in_menu');
        });
    }

    public function down(): void
    {
        Schema::table('pages', function (Blueprint $table) {
            $table->dropIndex(['menu_group']);
            $table->dropIndex(['sort_order']);
            $table->dropIndex(['show_in_menu']);
            $table->dropConstrainedForeignId('parent_id');
            $table->dropColumn(['menu_group', 'icon', 'excerpt', 'sort_order', 'show_in_menu']);
        });
    }
};
