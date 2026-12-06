<?php

use App\Models\Page;
use Illuminate\Database\Migrations\Migration;

/**
 * The Disciplinary Committee belongs under About, not under Offices.
 *
 * It sits directly beneath the Academic Council, which is the company it keeps:
 * both are standing bodies of the university rather than offices somebody walks
 * into. Offices is for the Registrar, the Library, Finance — places with a desk
 * and a queue.
 *
 * The move is a page's group and parent. Every list that shows it — the About
 * menu, the sidebar on an About page, the Offices menu it leaves — builds
 * itself from those two fields, so nothing else has to be told.
 *
 * Idempotent, and it puts the offices it leaves back in order: an office that
 * moved down to make room for it moves back up.
 */
return new class extends Migration
{
    private const SLUG = 'disciplinary-committee';

    public function up(): void
    {
        $page = Page::where('slug', self::SLUG)->first();

        if (! $page || $page->menu_group === Page::GROUP_ABOUT) {
            return;
        }

        $library = Page::where('slug', 'library')->first();

        // Close the gap it leaves behind in Offices.
        if ($library) {
            Page::where('menu_group', Page::GROUP_OFFICES)
                ->where('sort_order', '>', $page->sort_order)
                ->decrement('sort_order');
        }

        $about = Page::where('slug', 'about')->first();
        $council = Page::where('slug', 'academic-council')->first();
        $sort = ($council->sort_order ?? 7) + 1;

        // Make room under the Academic Council.
        Page::where('menu_group', Page::GROUP_ABOUT)
            ->where('sort_order', '>=', $sort)
            ->increment('sort_order');

        $page->forceFill([
            'menu_group' => Page::GROUP_ABOUT,
            'parent_id' => $about?->id,
            'sort_order' => $sort,
        ])->save();
    }

    public function down(): void
    {
        $page = Page::where('slug', self::SLUG)->first();

        if (! $page || $page->menu_group === Page::GROUP_OFFICES) {
            return;
        }

        Page::where('menu_group', Page::GROUP_ABOUT)
            ->where('sort_order', '>', $page->sort_order)
            ->decrement('sort_order');

        $offices = Page::where('slug', 'offices')->first();
        $library = Page::where('slug', 'library')->first();
        $sort = ($library->sort_order ?? 8) + 1;

        Page::where('menu_group', Page::GROUP_OFFICES)
            ->where('sort_order', '>=', $sort)
            ->increment('sort_order');

        $page->forceFill([
            'menu_group' => Page::GROUP_OFFICES,
            'parent_id' => $offices?->id,
            'sort_order' => $sort,
        ])->save();
    }
};
