<?php

use App\Models\Page;
use App\Models\Person;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * Two things the site talked about and could not show.
 *
 * The Academic Council page already existed, and its closing line said its
 * members "are listed here". Nothing listed them: there was no kind of person
 * to list, so the page promised something the site could not produce — worse
 * than not having the page at all. It needs a roster attached, not a page
 * built.
 *
 * The convocation is the other, and there the page itself was missing. It is
 * the largest thing the university does, the photographs of the third one are
 * the banner on the front page, and there was nowhere to send anybody from it.
 *
 * Both are ordinary editable pages: what a convocation page says changes with
 * every ceremony, and anything hard-coded here is something the university
 * then has to ask for.
 */
function pageMigration(): object
{
    // The migration object itself. Not `artisan migrate --path`:
    // RefreshDatabase has already run every migration, so the runner would
    // record it as done and do nothing.
    return require base_path('database/migrations/2026_10_14_000003_the_academic_council_and_the_convocation_get_pages.php');
}

function aboutPage(): Page
{
    return Page::create([
        'title' => 'About NPIUB', 'slug' => 'about',
        'menu_group' => Page::GROUP_ABOUT, 'is_published' => true, 'show_in_menu' => false,
        'content' => '<p>About.</p>',
    ]);
}

it('writes nothing into a site that has no About section', function () {
    // The convocation page is defined as a child of About, and an orphan filed
    // in the About menu group is worse than no page: it appears in that menu
    // attached to nothing. This is also why the migration leaves a fresh test
    // database alone — it has no About page until a test makes one.
    pageMigration()->up();

    expect(Page::withTrashed()->where('slug', 'convocation')->exists())->toBeFalse();
});

it('adds the convocation under About', function () {
    $about = aboutPage();

    pageMigration()->up();

    $convocation = Page::where('slug', 'convocation')->first();

    expect($convocation)->not->toBeNull()
        ->and($convocation->parent_id)->toBe($about->id)
        ->and($convocation->menu_group)->toBe(Page::GROUP_ABOUT)
        ->and($convocation->show_in_menu)->toBeTrue()
        ->and($convocation->is_published)->toBeTrue();

    $this->get('/convocation')->assertOk()->assertSee('Convocation');
});

it('attaches the roster to the council page rather than making a second one', function () {
    // The page predates this migration. Creating another would either collide
    // on the slug or bury the one the university has been editing.
    Page::create([
        'title' => 'Academic Council', 'slug' => 'academic-council',
        'menu_group' => Page::GROUP_ABOUT, 'is_published' => true,
        'content' => '<p>The highest academic authority of the university.</p>',
    ]);

    pageMigration()->up();

    expect(Page::withTrashed()->where('slug', 'academic-council')->count())->toBe(1)
        ->and(Page::where('slug', 'academic-council')->value('roster_type'))
        ->toBe(Person::TYPE_ACADEMIC_COUNCIL);
});

it('leaves a roster somebody chose in the panel alone', function () {
    Page::create([
        'title' => 'Academic Council', 'slug' => 'academic-council',
        'roster_type' => Person::TYPE_FACULTY, 'is_published' => true,
        'content' => '<p>The highest academic authority of the university.</p>',
    ]);

    pageMigration()->up();

    expect(Page::where('slug', 'academic-council')->value('roster_type'))->toBe(Person::TYPE_FACULTY);
});

it('never overwrites a page somebody has already written', function () {
    // A migration that rewrites an editor's work is worse than one that does
    // nothing at all.
    aboutPage();
    Page::create([
        'title' => 'Convocation 2025', 'slug' => 'convocation',
        'content' => '<p>Written by the university.</p>', 'is_published' => true,
    ]);

    pageMigration()->up();

    $page = Page::where('slug', 'convocation')->first();

    expect($page->title)->toBe('Convocation 2025')
        ->and($page->content)->toBe('<p>Written by the university.</p>');
});

it('runs twice without making a second copy', function () {
    aboutPage();

    pageMigration()->up();
    pageMigration()->up();

    expect(Page::withTrashed()->where('slug', 'convocation')->count())->toBe(1);
});

it('sends the reader on to where the photographs actually are', function () {
    aboutPage();

    pageMigration()->up();

    $content = Page::where('slug', 'convocation')->value('content');

    expect($content)->toContain('/gallery')
        ->and($content)->toContain('/notices');
});

it('is in the seeder too, so a fresh install gets both', function () {
    // The migration serves the site that already exists; the seeder serves the
    // next one. Leaving one out means the two disagree within a year.
    //
    // And exactly one Academic Council entry: a second with the same slug
    // would silently win over the first, since the seeder upserts by slug —
    // which is what a first attempt at this added, having not noticed the
    // page was already there.
    $seeder = file_get_contents(database_path('seeders/PageSeeder.php'));

    expect(substr_count($seeder, "'slug' => 'academic-council'"))->toBe(1)
        ->and(substr_count($seeder, "'slug' => 'convocation'"))->toBe(1)
        ->and($seeder)->toContain('Person::TYPE_ACADEMIC_COUNCIL');
});
