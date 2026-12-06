<?php

use App\Models\Page;
use App\Support\SectionPages;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

// The heading, the line above it and the paragraph beneath it were written
// into each Blade template, so the words were on the site with no field behind
// them anywhere in the admin panel. Somebody looking for them opened the page
// under Pages and found an empty form.

// The migration seeds one of these for every section, so a test edits the row
// that is already there rather than creating a second one — which is also what
// an editor does.
function sectionRow(string $slug, array $attributes = []): Page
{
    $page = Page::withTrashed()->firstOrNew(['slug' => $slug]);

    $page->forceFill(array_merge([
        'title' => SectionPages::SECTIONS[$slug]['title'],
        'eyebrow' => SectionPages::SECTIONS[$slug]['eyebrow'],
        'excerpt' => SectionPages::SECTIONS[$slug]['excerpt'],
        'is_published' => true,
        'show_in_menu' => false,
    ], $attributes))->save();

    return $page;
}

it('shows what the editor wrote, not what the template says', function () {
    sectionRow('alumni', [
        'title' => 'Our Alumni Network',
        'eyebrow' => 'Where They Are Now',
        'excerpt' => 'Graduates of NPIUB across four continents.',
    ]);

    $this->get('/alumni')
        ->assertOk()
        ->assertSee('Our Alumni Network')
        ->assertSee('Where They Are Now')
        ->assertSee('Graduates of NPIUB across four continents.')
        // The wording the template shipped with must be gone.
        ->assertDontSee('Meet the graduates carrying the NPIUB name into the world.');
});

it('falls back to the template wording when no row exists', function () {
    // Take the seeded row away: the page must read exactly as it did before
    // any of this existed.
    Page::where('slug', 'notices')->forceDelete();

    $this->get('/notices')
        ->assertOk()
        ->assertSee('Notices')
        ->assertSee('Notice Board');
});

it('falls back field by field, not all or nothing', function () {
    // An editor who clears the eyebrow but keeps the heading should not lose
    // the paragraph as well.
    sectionRow('downloads', ['eyebrow' => null, 'excerpt' => null, 'title' => 'Forms & Downloads']);

    $this->get('/downloads')
        ->assertOk()
        ->assertSee('Forms &amp; Downloads', false)
        ->assertSee('Prospectus, application forms, results, and official documents.');
});

it('picks up an edit straight away', function () {
    $page = sectionRow('research');

    $this->get('/research')->assertOk()->assertSee('Research &amp; Publications', false);

    $page->update(['title' => 'Research at NPIUB']);

    // The lookup is cached; an editor expects to see the change, not the
    // heading they just replaced.
    $this->get('/research')->assertOk()->assertSee('Research at NPIUB');
});

it('gives every section a heading the admin panel can reach', function (string $slug) {
    sectionRow($slug, ['title' => 'Heading for '.$slug]);

    $paths = [
        'academics' => '/academics', 'admissions' => '/admissions',
        'faculty' => '/faculty', 'faculty-deans' => '/faculty/deans',
        'administration' => '/administration', 'notices' => '/notices',
        'news' => '/news', 'events' => '/events', 'research' => '/research',
        'alumni' => '/alumni', 'galleries' => '/galleries',
        'downloads' => '/downloads', 'contact' => '/contact',
    ];

    $this->get($paths[$slug])->assertOk()->assertSee('Heading for '.$slug);
})->with(array_keys(SectionPages::SECTIONS));

it('adds nothing to the navigation', function () {
    // These rows exist to be edited, not to appear in the masthead.
    foreach (SectionPages::SECTIONS as $slug => $defaults) {
        sectionRow($slug);
    }

    // Scoped to these rows. Other pages are in the menu on purpose — an
    // office, for one — and counting them all made this fail the day one
    // was added, which says nothing about section headings.
    expect(Page::whereIn('slug', array_keys(SectionPages::SECTIONS))
        ->where('show_in_menu', true)->count())->toBe(0);
});

it('lets a page with its own record control its heading too', function () {
    // These three already had a row in Pages, but the template printed its own
    // title and eyebrow over it — so editing them changed nothing on the site.
    Page::withTrashed()->firstOrNew(['slug' => 'tuition-fees'])->forceFill([
        'title' => 'Fees & Payments', 'eyebrow' => 'Costs',
        'is_published' => true, 'show_in_menu' => false,
    ])->save();

    $this->get('/tuition-fees')
        ->assertOk()
        ->assertSee('Fees &amp; Payments', false)
        ->assertSee('Costs')
        ->assertDontSee('Tuition Fees');
});

it('prefers a typed eyebrow over the section name on an ordinary page', function () {
    Page::create([
        'slug' => 'why-npiub', 'title' => 'Why NPIUB',
        'eyebrow' => 'Reasons to Choose Us', 'content' => '<p>Because.</p>',
        'is_published' => true, 'show_in_menu' => false,
    ]);

    $this->get('/why-npiub')->assertOk()->assertSee('Reasons to Choose Us');
});

// These rows live in the pages table because that is where an editor looks for
// the words on a page. They are not pages. Twelve of the thirteen are shadowed
// by a real route of the same address, so nobody ever reached the row itself —
// but the deans row is keyed "faculty-deans" while its page lives at
// /faculty/deans, and that address was serving an empty page.

it('does not serve a heading row as a page of its own', function () {
    sectionRow('faculty-deans');

    // An empty page under a title somebody would click, reachable from the
    // sitemap and from nowhere else.
    $this->get('/faculty-deans')->assertNotFound();
});

it('keeps the real deans page working', function () {
    // The guard is on the slug, not the section, so the page the row belongs to
    // has to be checked alongside it.
    $this->get('/faculty/deans')->assertOk();
});

it('does not offer heading rows to search engines', function () {
    sectionRow('faculty-deans');
    sectionRow('notices');

    $xml = $this->get('/sitemap.xml')->assertOk()->getContent();

    expect($xml)->not->toContain('/faculty-deans')
        // Every section's real address is listed already, so the rows would
        // only have duplicated them.
        ->and(substr_count($xml, url('/notices').'<'))->toBe(1);
});

it('still lets an editor change the heading it holds', function () {
    // The row has to stay editable — hiding it from visitors is not the same as
    // taking it away from the person who writes the words.
    sectionRow('faculty-deans', ['title' => 'Our Deans']);

    $this->get('/faculty/deans')->assertOk()->assertSee('Our Deans');
});
