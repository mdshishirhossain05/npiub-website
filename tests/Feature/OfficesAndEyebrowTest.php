<?php

use App\Models\Menu;
use App\Models\MenuItem;
use App\Models\Page;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    // The migration under test also runs when the test database is built —
    // on ground that has none of the seeded offices to anchor to. These tests
    // lay that ground themselves, so they start from before it ran.
    Page::withTrashed()->whereIn('slug', ['disciplinary-committee', 'committee', 'student-verification'])->forceDelete();
    MenuItem::where('url', '/student-verification')->delete();
});

// The line above a page heading used to fall back to the parent section's
// title, which the breadcrumb directly above already says and the sidebar
// directly below says again. Worse, `?:` treats an empty field like a missing
// one, so clearing the box in the admin panel brought the line straight back —
// the helper text said "leave blank to show none" and blank did not show none.

function childPage(array $attributes = []): Page
{
    $parent = Page::create([
        'title' => 'About NPIUB',
        'slug' => 'about-npiub-test',
        'is_published' => true,
        'content' => '<p>About the university.</p>',
    ]);

    return Page::create(array_merge([
        'title' => 'Mission & Vision',
        'slug' => 'mission-vision-test',
        'parent_id' => $parent->id,
        'is_published' => true,
        'content' => '<p>Our vision.</p>',
    ], $attributes));
}

it('does not repeat the section name above the heading', function () {
    $page = childPage();

    $html = $this->get('/'.$page->slug)->assertOk()->getContent();

    // The section name belongs in the breadcrumb, in the sidebar label and on
    // the sidebar's own link — all navigation, all legitimate. What was wrong
    // was the fourth printing of it as the line above the title, so this asks
    // about that line rather than counting the words on the page.
    expect($html)->not->toContain('class="place"');
});

it('shows the line an editor wrote', function () {
    $page = childPage(['eyebrow' => 'Who We Are']);

    $html = $this->get('/'.$page->slug)->assertOk()->getContent();

    expect($html)->toContain('class="place"')
        ->and($html)->toContain('Who We Are');
});

it('means none when the editor leaves the line blank', function () {
    // The whole complaint: there was no way to remove it from the panel.
    $page = childPage(['eyebrow' => 'Who We Are']);
    $page->update(['eyebrow' => '']);

    $this->get('/'.$page->slug)->assertOk()->assertDontSee('Who We Are');
});

it('still shows where the page sits', function () {
    // Removing the repetition must not remove the navigation with it.
    $page = childPage();

    $this->get('/'.$page->slug)->assertOk()->assertSee('About NPIUB');
});

// The Offices menu builds itself from the pages in that group, so an office is
// a page in the right place and nothing else. Tests start from an empty
// database, where the seeded offices do not exist, so the migration is given
// the ground it actually runs on and then run — twice, because shifting the
// offices below the library is the kind of step that shifts them again on a
// second run if it is not guarded.

function runTheOfficeMigration(): void
{
    $migration = require database_path('migrations/2026_09_15_000001_add_disciplinary_committee_and_verification.php');
    $migration->up();
}

function seededOffices(): void
{
    $offices = Page::create([
        'title' => 'Offices & Administration', 'slug' => 'offices',
        'menu_group' => Page::GROUP_OFFICES, 'sort_order' => 0,
        'is_published' => true, 'show_in_menu' => false,
    ]);

    foreach ([['Central Library', 'library', 8], ['Office of the Proctor', 'office-proctor', 9],
        ['ICT Cell', 'ict-cell', 10], ['Admission Office', 'office-admission', 11]] as [$title, $slug, $sort]) {
        Page::create([
            'title' => $title, 'slug' => $slug, 'menu_group' => Page::GROUP_OFFICES,
            'parent_id' => $offices->id, 'sort_order' => $sort,
            'is_published' => true, 'show_in_menu' => true,
            'content' => '<p>'.$title.'</p>',
        ]);
    }

    $menu = Menu::create(['location' => 'topbar', 'name' => 'Top utility strip']);

    foreach ([['Academic Calendar', '/academic-calendar', 0], ['Careers', '/career', 1],
        ['Forms & Downloads', '/downloads', 2], ['i-EMS Portal', 'https://npiub.pipilikasoft.com/', 3]] as [$label, $url, $sort]) {
        MenuItem::create(['menu_id' => $menu->id, 'type' => MenuItem::TYPE_LINK,
            'label' => $label, 'url' => $url, 'sort_order' => $sort, 'is_active' => true]);
    }
}

function officeOrder(): array
{
    return Page::where('menu_group', Page::GROUP_OFFICES)
        ->where('show_in_menu', true)
        ->orderBy('sort_order')
        ->pluck('slug')
        ->all();
}

it('puts the Disciplinary Committee directly under the Central Library', function () {
    seededOffices();
    runTheOfficeMigration();

    expect(officeOrder())->toBe([
        'library', 'disciplinary-committee', 'office-proctor', 'ict-cell', 'office-admission',
    ]);
});

it('does not shift the offices again when run a second time', function () {
    seededOffices();
    runTheOfficeMigration();
    $first = officeOrder();

    runTheOfficeMigration();

    expect(officeOrder())->toBe($first)
        ->and(Page::where('slug', 'disciplinary-committee')->count())->toBe(1);
});

it('gives the Disciplinary Committee a page that loads and a place in the menu', function () {
    seededOffices();
    runTheOfficeMigration();

    $this->get('/disciplinary-committee')
        ->assertOk()
        ->assertSee('Disciplinary Committee');

    expect(collect(Page::menuFor(Page::GROUP_OFFICES))->pluck('title')->all())
        ->toContain('Disciplinary Committee');
});

it('puts Student Verification in the top bar right after the portal', function () {
    seededOffices();
    runTheOfficeMigration();

    $menu = Menu::where('location', 'topbar')->firstOrFail();
    $labels = MenuItem::where('menu_id', $menu->id)->orderBy('sort_order')->pluck('label')->all();

    expect($labels)->toBe([
        'Academic Calendar', 'Careers', 'Forms & Downloads', 'i-EMS Portal', 'Student Verification',
    ]);
});

it('adds the top-bar link only once', function () {
    seededOffices();
    runTheOfficeMigration();
    runTheOfficeMigration();

    expect(MenuItem::where('url', '/student-verification')->count())->toBe(1);
});

it('gives Student Verification a page of its own, kept out of the main menu', function () {
    seededOffices();
    runTheOfficeMigration();

    $this->get('/student-verification')
        ->assertOk()
        ->assertSee('Student Verification');

    // It is reached from the top bar; a second place in the main navigation
    // would only be clutter.
    expect(Page::where('slug', 'student-verification')->value('show_in_menu'))->toBeFalsy();
});

it('leaves the offices alone where there is no library to put it under', function () {
    // A fresh install runs its migrations before anything is seeded, so this
    // has to do something sensible with nothing to anchor to.
    runTheOfficeMigration();

    expect(Page::where('slug', 'disciplinary-committee')->exists())->toBeTrue()
        ->and(Page::where('slug', 'student-verification')->exists())->toBeTrue();
});

// An office is a place with a desk and a queue: the Registrar, the Library,
// Finance. A standing body of the university is not one, so the Disciplinary
// Committee keeps company with the Academic Council instead.

function runTheAboutMove(): void
{
    $migration = require database_path('migrations/2026_09_16_000001_move_disciplinary_committee_to_about.php');
    $migration->up();
}

function aboutOrder(): array
{
    return Page::where('menu_group', Page::GROUP_ABOUT)
        ->where('show_in_menu', true)
        ->orderBy('sort_order')
        ->pluck('slug')
        ->all();
}

function seededAbout(): void
{
    $about = Page::create([
        'title' => 'About NPIUB', 'slug' => 'about', 'menu_group' => Page::GROUP_ABOUT,
        'sort_order' => 1, 'is_published' => true, 'show_in_menu' => false,
        'content' => '<p>About.</p>',
    ]);

    foreach ([['Syndicate', 'syndicate', 6], ['Academic Council', 'academic-council', 7],
        ['NPIUB at a Glance', 'at-a-glance', 8]] as [$title, $slug, $sort]) {
        Page::create([
            'title' => $title, 'slug' => $slug, 'menu_group' => Page::GROUP_ABOUT,
            'parent_id' => $about->id, 'sort_order' => $sort,
            'is_published' => true, 'show_in_menu' => true, 'content' => '<p>'.$title.'</p>',
        ]);
    }
}

it('files the Committee under the Academic Council', function () {
    seededOffices();
    seededAbout();
    runTheOfficeMigration();
    runTheAboutMove();

    expect(aboutOrder())->toBe([
        'syndicate', 'academic-council', 'disciplinary-committee', 'at-a-glance',
    ]);

    // And a later migration widens it: the page was named for one committee
    // but is meant to hold all of them.
    $rename = require database_path('migrations/2026_09_17_000001_committee_page_and_academic_tab.php');
    $rename->up();

    expect(aboutOrder())->toBe(['syndicate', 'academic-council', 'committee', 'at-a-glance'])
        ->and(Page::where('slug', 'committee')->value('title'))->toBe('Committee');
});

it('closes the gap it leaves in Offices', function () {
    seededOffices();
    seededAbout();
    runTheOfficeMigration();
    runTheAboutMove();

    // The offices that moved down to make room for it move back up.
    expect(officeOrder())->toBe([
        'library', 'office-proctor', 'ict-cell', 'office-admission',
    ]);
});

it('does not move it twice', function () {
    seededOffices();
    seededAbout();
    runTheOfficeMigration();
    runTheAboutMove();
    $first = aboutOrder();

    runTheAboutMove();

    expect(aboutOrder())->toBe($first);
});

it('does not print the section navigation twice on a phone', function () {
    // The masthead's menu already lists every page in this section, from the
    // same source. On a phone the in-page list was the site's navigation
    // printed a second time on one screen, and the second copy is the one
    // that goes. It stays down the side on a desktop, where there is room for
    // it and where it is not competing with anything.
    $view = file_get_contents(base_path('resources/views/pages/page.blade.php'));

    expect($view)->toContain('<aside class="hidden lg:block')
        ->and($view)->not->toContain('pagenav');
});

it('keeps the section navigation on a desktop', function () {
    $page = childPage();

    $this->get('/'.$page->slug)->assertOk()->assertSee('About NPIUB');
});

it('marks the page you are on for a screen reader too', function () {
    $page = childPage();

    $this->get('/'.$page->slug)->assertOk()->assertSee('aria-current="page"', false);
});
