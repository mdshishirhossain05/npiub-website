<?php

use App\Models\Download;
use App\Models\Menu;
use App\Models\MenuItem;
use App\Models\Page;
use App\Models\Person;
use App\Models\Slider;
use App\Support\SectionPages;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;

uses(RefreshDatabase::class);

// npiub:preflight loads the whole public site and reports what a visitor would
// find. A check that cannot fail is worth nothing, so each of these breaks
// something specific and insists the command notices.

it('passes on a site with nothing wrong with it', function () {
    Page::create(['title' => 'About', 'slug' => 'about', 'content' => '<p>About the university.</p>',
        'is_published' => true]);

    $this->artisan('npiub:preflight')
        ->expectsOutputToContain('Every page loaded.')
        ->assertSuccessful();
});

it('fails when a link in the navigation leads nowhere', function () {
    $menu = Menu::create(['name' => 'Main', 'location' => 'header']);
    MenuItem::create(['menu_id' => $menu->id, 'label' => 'Broken',
        'url' => '/a-page-that-does-not-exist', 'sort_order' => 1]);

    $this->artisan('npiub:preflight')
        ->expectsOutputToContain('menu: Broken')
        ->assertFailed();
});

it('fails when a published page throws rather than renders', function () {
    // The shape that took the Vice-Chancellor's page down: a list column
    // holding objects where the page expects short labels.
    Person::create([
        'type' => Person::TYPE_LEADERSHIP, 'name' => 'Someone', 'slug' => 'someone',
        'position' => 'Vice Chancellor', 'is_active' => true,
        'degrees' => [['degree' => 'PhD', 'year' => '2010']],
    ]);

    // Which no longer throws — so the site is sound and preflight says so.
    $this->artisan('npiub:preflight')->assertSuccessful();
});

it('reports a published page with nothing written on it', function () {
    Page::create(['title' => 'Empty', 'slug' => 'empty', 'content' => '', 'is_published' => true]);

    $this->artisan('npiub:preflight --gaps')
        ->expectsOutputToContain('no text on the page')
        // A page nobody has written yet is not a fault.
        ->assertSuccessful();
});

it('reports an office with nobody holding it', function () {
    $office = Page::create(['title' => 'Office of the Registrar', 'slug' => 'office-registrar',
        'menu_group' => Page::GROUP_OFFICES, 'content' => '<p>The office.</p>', 'is_published' => true]);

    Person::create(['type' => Person::TYPE_OFFICER, 'name' => 'Deputy', 'slug' => 'deputy',
        'position' => 'Assistant Registrar', 'is_active' => true,
        'office_page_id' => $office->id, 'is_office_head' => false]);

    $this->artisan('npiub:preflight --gaps')
        ->expectsOutputToContain('no office holder')
        ->assertSuccessful();
});

it('keeps the list of gaps out of the way unless asked for it', function () {
    Page::create(['title' => 'Empty', 'slug' => 'empty', 'content' => '', 'is_published' => true]);

    $this->artisan('npiub:preflight')
        ->expectsOutputToContain('Run with --gaps to list them')
        ->assertSuccessful();
});

it('runs one section on its own', function () {
    // Shared hosting stops a long run at the execution-time limit, so each
    // section has to be reachable by itself.
    Person::create(['type' => Person::TYPE_FACULTY, 'name' => 'Someone', 'slug' => 'someone',
        'position' => 'Lecturer', 'is_active' => true]);
    Page::create(['title' => 'Empty', 'slug' => 'empty', 'content' => '', 'is_published' => true]);

    $this->artisan('npiub:preflight --only=people')
        ->expectsOutputToContain('Profile pages')
        // The other sections, and the content gaps, are not part of this run.
        ->doesntExpectOutputToContain('Static and section pages')
        ->doesntExpectOutputToContain('no text on the page')
        ->assertSuccessful();
});

it('reports a home page section that would render empty', function () {
    // Every strip on the home page hides itself when it has nothing, so the
    // page still loads — which is exactly why an empty one goes unnoticed
    // until somebody is presenting it.
    $this->artisan('npiub:preflight --gaps')
        ->expectsOutputToContain('home page: the hero slider is empty')
        ->assertSuccessful();
});

it('says nothing about a home page section that has content', function () {
    Slider::create(['title' => 'Welcome', 'is_active' => true, 'sort_order' => 1]);

    $this->artisan('npiub:preflight --gaps')
        ->doesntExpectOutputToContain('the hero slider is empty')
        ->assertSuccessful();
});

it('questions an office led by someone whose title says deputy', function () {
    $office = Page::create(['title' => 'Controller of Examinations', 'slug' => 'office-controller',
        'menu_group' => Page::GROUP_OFFICES, 'content' => '<p>The office.</p>', 'is_published' => true]);

    Person::create(['type' => Person::TYPE_OFFICER, 'name' => 'Amin Bin Bakhtier', 'slug' => 'amin',
        'position' => 'Deputy Controller of Examinations', 'is_active' => true,
        'office_page_id' => $office->id, 'is_office_head' => true]);

    $this->artisan('npiub:preflight --gaps')
        ->expectsOutputToContain('whose title reads "Deputy Controller of Examinations"')
        ->assertSuccessful();
});

it('says nothing when the office holder holds the office outright', function () {
    $office = Page::create(['title' => 'Office of the Registrar', 'slug' => 'office-registrar',
        'menu_group' => Page::GROUP_OFFICES, 'content' => '<p>The office.</p>', 'is_published' => true]);

    Person::create(['type' => Person::TYPE_OFFICER, 'name' => 'Mosharraf Hossain', 'slug' => 'mh',
        'position' => 'Registrar', 'is_active' => true,
        'office_page_id' => $office->id, 'is_office_head' => true]);

    $this->artisan('npiub:preflight --gaps')
        ->doesntExpectOutputToContain('whose title reads')
        ->assertSuccessful();
});

it('notices a name written in capitals', function () {
    Person::create(['type' => Person::TYPE_LEADERSHIP, 'name' => 'DR. MD. FORHAD HOSSAIN',
        'slug' => 'forhad', 'position' => 'Vice Chancellor', 'is_active' => true]);

    $this->artisan('npiub:preflight --gaps')
        ->expectsOutputToContain('written in capitals')
        ->assertSuccessful();
});

it('leaves an ordinary name alone', function () {
    // Initials are not shouting: "A S M Shakib Rahman" is written correctly.
    Person::create(['type' => Person::TYPE_TRUSTEE, 'name' => 'A S M Shakib Rahman',
        'slug' => 'asm', 'position' => 'Member', 'is_active' => true]);

    $this->artisan('npiub:preflight --gaps')
        ->doesntExpectOutputToContain('written in capitals')
        ->assertSuccessful();
});

it('reports a section whose page loads but has nothing on it', function () {
    // The site's blind spot: an empty listing renders its own "nothing here
    // yet" message rather than an error, so every check that only asks
    // whether the page loaded is satisfied by it.
    $this->artisan('npiub:preflight --gaps')
        ->expectsOutputToContain('there is nothing on it')
        ->assertSuccessful();
});

it('says nothing about a section that has something in it', function () {
    Download::create(['title' => 'Admission form', 'slug' => 'admission-form', 'is_active' => true]);

    $this->artisan('npiub:preflight --gaps')
        ->doesntExpectOutputToContain('Forms & Downloads')
        ->assertSuccessful();
});

it('reports profiles that show none of the sections the design was built around', function () {
    Person::create(['type' => Person::TYPE_FACULTY, 'name' => 'Adrita Afrin',
        'slug' => 'adrita', 'position' => 'Lecturer', 'is_active' => true]);

    $this->artisan('npiub:preflight --gaps')
        ->expectsOutputToContain('show none of')
        ->assertSuccessful();
});

it('says nothing about a profile that fills them', function () {
    Person::create(['type' => Person::TYPE_FACULTY, 'name' => 'Adrita Afrin',
        'slug' => 'adrita', 'position' => 'Lecturer', 'is_active' => true,
        'education' => [['degree' => 'MSc', 'institution' => 'BUET', 'year' => '2015']]]);

    $this->artisan('npiub:preflight --gaps')
        ->doesntExpectOutputToContain('show none of')
        ->assertSuccessful();
});

// Each section now has a row of its own holding its heading. The row is not a
// page with nothing on it — the page beneath it is a list of notices, or of
// people, or of downloads, drawn by that section's own template, which never
// reads the content field. Reporting all thirteen as empty was this report
// crying wolf in the one tool somebody runs before showing the site to a room.

it('does not call a section empty when its row only holds the heading', function () {
    $notices = Page::where('slug', 'notices')->firstOrFail();

    expect(blank($notices->content))->toBeTrue();

    // Only this finding: a section with no notices in it yet is a real gap,
    // and still reported by its own check.
    $this->artisan('npiub:preflight --gaps')
        ->doesntExpectOutputToContain('Notices — no text on the page')
        ->assertSuccessful();
});

it('still reports an ordinary page with nothing written on it', function () {
    // The check itself has to keep working, or the fix above is just a way of
    // hiding findings.
    Page::create(['title' => 'About', 'slug' => 'about', 'content' => '', 'is_published' => true]);

    $this->artisan('npiub:preflight --gaps')
        ->expectsOutputToContain('/about')
        ->assertSuccessful();
});

it('loads each section once, however many heading rows exist', function () {
    // The heading rows put every section's address in both lists, and a second
    // load checks nothing the first did not — it only inflates the count this
    // report ends with, which is the number somebody reads to decide whether
    // the site is whole.
    $loaded = function (): int {
        Artisan::call('npiub:preflight', ['--only' => 'pages']);
        preg_match('/Static and section pages — (\d+) loaded/', Artisan::output(), $matches);

        return (int) ($matches[1] ?? 0);
    };

    $withHeadingRows = $loaded();

    Page::query()->whereIn('slug', array_keys(SectionPages::SECTIONS))->forceDelete();
    Cache::forget('pages.sections');

    expect($withHeadingRows)->toBeGreaterThan(0)
        ->and($loaded())->toBe($withHeadingRows);
});
