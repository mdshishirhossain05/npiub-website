<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Quick Links had no FAQs.
 *
 * The menu is seeded once, into an empty menu, and never again — which is
 * right, because it means nobody's hand-ordering is ever overwritten. It also
 * means adding an entry to MenuSeeder reaches new installs only. This puts the
 * same entry into the database that is already running.
 *
 * It points at /admission-faqs rather than /faqs. Both pages exist and both
 * return 200, but only one of them has anything on it: /faqs reads "Common
 * questions and answers will appear here", while /admission-faqs answers
 * whether the university is recognised, and the rest. A link in the main
 * navigation to an empty page is worse than no link. When /faqs has answers,
 * change this one item in the panel — Menus → Main navigation → Quick Links.
 *
 * Guarded three ways, because this runs against a live site:
 *
 *   - Nothing happens unless a Quick Links parent exists.
 *   - Nothing happens if a child already points at either FAQ page, so
 *     running it twice, or after somebody has added their own, is a no-op.
 *   - It is placed above "Locations" where that exists, and otherwise at the
 *     end; no other item's sort_order is touched, so nothing is re-ordered
 *     under anybody.
 */
return new class extends Migration
{
    private const LABEL = 'FAQs';

    private const URL = '/admission-faqs';

    public function up(): void
    {
        $parent = DB::table('menu_items')
            ->where('label', 'Quick Links')
            ->whereNull('parent_id')
            ->first();

        if (! $parent) {
            return;
        }

        $already = DB::table('menu_items')
            ->where('parent_id', $parent->id)
            ->whereIn('url', [self::URL, '/faqs'])
            ->exists();

        if ($already) {
            return;
        }

        // Sit just above Locations, which reads as the last of the list. With
        // no Locations entry, go to the end. Either way this is the only row
        // whose sort_order is written.
        $locations = DB::table('menu_items')
            ->where('parent_id', $parent->id)
            ->where('url', '/contact#location')
            ->first();

        $sort = $locations
            ? $locations->sort_order
            : ((int) DB::table('menu_items')->where('parent_id', $parent->id)->max('sort_order')) + 1;

        DB::table('menu_items')->insert([
            'menu_id' => $parent->menu_id,
            'parent_id' => $parent->id,
            // The column defaults to 'link', but a raw insert should say what
            // it means rather than lean on a default that could be changed.
            'type' => 'link',
            'label' => self::LABEL,
            'url' => self::URL,
            'sort_order' => $sort,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        // Only the row this migration would have written, and only while it
        // still says what it said. An entry somebody has since relabelled or
        // repointed is theirs, and is left alone.
        DB::table('menu_items')
            ->where('label', self::LABEL)
            ->where('url', self::URL)
            ->whereNotNull('parent_id')
            ->delete();
    }
};
