<?php

use App\Models\Page;
use App\Models\Person;
use Illuminate\Database\Migrations\Migration;

/**
 * Two things the site talked about and never showed.
 *
 * The Academic Council page already existed, and its closing line said its
 * members "are listed here". Nothing listed them. There was no kind of person
 * to list, so the page promised something the site could not show — which is
 * worse than not having the page at all.
 *
 * So the council needs a roster attached, not a page built. Only where the
 * page carries none already: a roster somebody chose in the panel is a
 * decision, and this migration does not overrule decisions.
 *
 * The convocation is the other. It is the largest thing the university does,
 * the photographs of the third one are the banner on the front page, and there
 * was no page to send anybody to from it.
 *
 * Both are ordinary editable pages under About, so everything on them is typed
 * in the panel. The council page carries a roster, which prints every person
 * filed under Academic Council as a card linking to their own profile — so
 * adding a member is adding a person, not editing HTML.
 *
 * Content is written here only where the page does not already exist. An
 * editor's work is never overwritten by a migration.
 */
return new class extends Migration
{
    public function up(): void
    {
        Page::withTrashed()->where('slug', 'academic-council')
            ->whereNull('roster_type')
            ->update(['roster_type' => Person::TYPE_ACADEMIC_COUNCIL]);

        // The convocation page is defined as a child of About. Without an
        // About page there is nothing to hang it under, and an orphan filed
        // in the About menu group is worse than no page: it appears in that
        // menu attached to nothing. A site in that state is not one this
        // migration should be writing pages into.
        $about = Page::withTrashed()->where('slug', 'about')->value('id');

        if (! $about) {
            return;
        }

        $this->page([
            'slug' => 'convocation',
            'title' => 'Convocation',
            'parent_id' => $about,
            'menu_group' => Page::GROUP_ABOUT,
            'icon' => 'academic-cap',
            'sort_order' => 7,
            'excerpt' => 'The ceremony at which graduates receive their degrees.',
            'content' => implode('', [
                '<p>Convocation is the ceremony at which the university confers its degrees. Graduates of every '
                .'faculty are presented to the Chancellor, receive their certificates in person, and are admitted '
                .'formally to the body of alumni of NPI University of Bangladesh.</p>',
                '<h2>Who takes part</h2>',
                '<p>Every student who has completed the requirements of their programme and whose results have been '
                .'approved by the Academic Council is eligible to attend. Registration opens ahead of each ceremony '
                .'and is announced on the Notices page.</p>',
                '<h2>Academic dress</h2>',
                '<p>Graduands wear the gown and hood of their degree, which the university issues on the day. '
                .'Details of collection and return are sent to each registered graduand.</p>',
                '<h2>Guests</h2>',
                '<p>Each graduand may bring guests, subject to the capacity of the venue. Guest passes are issued '
                .'with the graduand’s own registration.</p>',
                '<p>Photographs from previous convocations are in the <a href="/gallery">gallery</a>, and dates for '
                .'the next ceremony are announced in <a href="/notices">notices</a>.</p>',
            ]),
        ]);
    }

    /**
     * The convocation page goes, and the council's roster is detached.
     *
     * The council's page is not deleted: it was here before this migration
     * and removing it would take out content nobody asked to lose. Anybody
     * filed under Academic Council stays a person, too — reversing their type
     * would have to guess what they were before, and the honest answer is
     * that this migration does not know.
     */
    public function down(): void
    {
        Page::withTrashed()->where('slug', 'convocation')->forceDelete();

        Page::withTrashed()->where('slug', 'academic-council')
            ->where('roster_type', Person::TYPE_ACADEMIC_COUNCIL)
            ->update(['roster_type' => null]);
    }

    /** @param  array<string, mixed>  $attributes */
    private function page(array $attributes): void
    {
        $slug = $attributes['slug'];
        unset($attributes['slug']);

        // An existing page keeps everything it has. This migration is here to
        // create what was missing, not to rewrite what an editor has written.
        if (Page::withTrashed()->where('slug', $slug)->exists()) {
            return;
        }

        Page::create($attributes + [
            'slug' => $slug,
            'show_in_menu' => true,
            'is_published' => true,
        ]);
    }
};
