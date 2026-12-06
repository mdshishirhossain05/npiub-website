<?php

use App\Models\Menu;
use App\Models\MenuItem;
use App\Models\Page;
use App\Models\Person;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

/**
 * Named apart from AdvisersTest's anAdviser(), which wraps whatever it is
 * given as "Advisor (<portfolio>)" — so it cannot express the one position
 * this file is about, and Pest loads every test file into one process, so it
 * cannot be shadowed either.
 */
function anAdvisoryMember(string $name, string $position): Person
{
    return Person::create([
        'name' => $name,
        'slug' => Str::slug($name),
        'type' => Person::TYPE_ADVISER,
        'position' => $position,
        'is_active' => true,
    ]);
}

function theAdvisoryBodyPage(): Page
{
    return Page::updateOrCreate(
        ['slug' => 'advisory-body'],
        ['title' => 'Advisory Body', 'is_published' => true, 'roster_type' => Person::TYPE_ADVISER],
    );
}

/*
|--------------------------------------------------------------------------
| 1. The footer credit
|--------------------------------------------------------------------------
| Covered by TheCreditLineTest. Only the thing that is easy to get wrong
| twice is pinned here: the studio half is off, and the address changed.
*/
it('stops the credit at the name', function () {
    expect(config('branding.studio_name'))->toBe('')
        ->and(config('branding.developer_url'))->toBe('https://github.com/mdshishirhossain');
});

/*
|--------------------------------------------------------------------------
| 2. The utility strip takes the colour of the nav items
|--------------------------------------------------------------------------
| Read off a screenshot with two arrows on it. I put the green on the row
| between them first — the name row — and the owner's correction was that
| the middle one was right as it was. The two marked rows are the utility
| strip at the very top and the nav band at the bottom of the header; they
| bracket the name row rather than including it.
*/
it('writes the utility strip on the same green as the menu row', function () {
    $css = file_get_contents(base_path('resources/css/app.css'));

    expect($css)->toMatch('/\.u-bar \{[^}]*background: var\(--action\)/')
        ->and($css)->toMatch('/\.mast-nav-band \{[^}]*background: var\(--action\)/');
});

it('moves everything in that strip with it', function () {
    // Four things were drawn for dark ink on a light ground: the row, its
    // links, the hairlines between them, and the light/dark toggle at the
    // end of it.
    $css = file_get_contents(base_path('resources/css/app.css'));

    expect($css)->toMatch('/\.u-bar a:hover \{[^}]*color: #ffffff;/')
        ->and($css)->toMatch('/\.u-bar \.u-links a \{[^}]*border-left: 1px solid color-mix\(in srgb, #ffffff 20%/')
        ->and($css)->toMatch('/\.theme-btn \{[^}]*color: #ffffff;/')
        ->and($css)->toContain('.theme-btn:hover { color: #ffffff; }');

    // None left behind on a light-ground token.
    expect($css)->not->toMatch('/\.u-bar a \{[^}]*color: var\(--ink\)/')
        ->and($css)->not->toMatch('/\.theme-btn \{[^}]*color: var\(--ink-soft\)/');
});

it('leaves the name row between them on paper', function () {
    // The correction. Everything here was changed once and changed back, so
    // it is worth pinning: if the middle row goes green again, this fails.
    $css = file_get_contents(base_path('resources/css/app.css'));

    expect($css)->toMatch('/\.mast-head \{[^}]*background: var\(--surface\)/')
        ->and($css)->toMatch('/\.mast-title \.wm \{[^}]*color: var\(--ink\)/')
        ->and($css)->toMatch('/\.head-find \{[^}]*background: var\(--ground\)/')
        ->and($css)->toMatch('/\.burger \{[^}]*color: var\(--ink\)/')
        // And the Apply button keeps its green fill, which only needed
        // inverting while the bar behind it was the same colour.
        ->and($css)->not->toContain('.mast-head .btn-primary');
});

/*
|--------------------------------------------------------------------------
| 3 + 4. The Advisory Body, led by its Chief Advisor
|--------------------------------------------------------------------------
*/
it('stands the Chief Advisor alone above the rest', function () {
    // "Chairman" was the only word that earned the spotlight, so the
    // Advisory Body drew none at all: Engr. Md. Shamsur Rahman, Chief
    // Advisor, was the first of seven equal cards.
    theAdvisoryBodyPage();

    $chief = anAdvisoryMember('Engr. Md. Shamsur Rahman', 'Chief Advisor');
    anAdvisoryMember('Engr. Nirmal Chandra Sikder', 'Advisor (Administration)');
    anAdvisoryMember('A Third Adviser', 'Advisor');

    $html = $this->get('/advisory-body')->assertOk()->getContent();

    // tchair is the spotlight the Board of Trustees gets.
    expect($html)->toContain('tchair')
        ->and($html)->toContain($chief->name)
        // The other two are below it, in the grid.
        ->and($html)->toContain('roster-members');
});

it('does not promote an ordinary Advisor to the spotlight', function () {
    // "Advisor (Administration)" contains the word; it is not the chief.
    theAdvisoryBodyPage();

    anAdvisoryMember('Engr. Nirmal Chandra Sikder', 'Advisor (Administration)');
    anAdvisoryMember('A Second Adviser', 'Advisor');

    expect($this->get('/advisory-body')->assertOk()->getContent())
        ->not->toContain('tchair');
});

it('calls the people under the Chief Advisor advisors, not members', function () {
    theAdvisoryBodyPage();

    anAdvisoryMember('Engr. Md. Shamsur Rahman', 'Chief Advisor');
    anAdvisoryMember('Engr. Nirmal Chandra Sikder', 'Advisor (Administration)');

    $html = $this->get('/advisory-body')->assertOk()->getContent();

    expect($html)->toContain('>Advisors<');
});

it('leaves the Board of Trustees exactly as it was', function () {
    // The rank function is shared. Widening it for the Chief Advisor must
    // not move anybody on the board.
    $view = file_get_contents(resource_path('views/components/site/people-roster.blade.php'));

    expect($view)->toContain("str_contains(\$p, 'chairman') && ! str_contains(\$p, 'vice') => 0,")
        ->and($view)->toContain("str_contains(\$p, 'vice') && str_contains(\$p, 'chairman') => 1,")
        ->and($view)->toContain("str_contains(\$p, 'secretary') => 2,")
        ->and($view)->toContain("str_contains(\$p, 'treasurer') => 3,");
});

/*
|--------------------------------------------------------------------------
| 5. The deans page is the deans
|--------------------------------------------------------------------------
*/
it('draws no adviser above the deans', function () {
    $page = Page::updateOrCreate(
        ['slug' => 'faculty-deans'],
        ['title' => 'Deans of Faculty', 'is_published' => true],
    );

    $adviser = anAdvisoryMember('An Adviser Still On File', 'Chief Advisor');
    DB::table('pages')->where('id', $page->id)->update(['feature_person_id' => $adviser->id]);

    $html = $this->get('/faculty/deans')->assertOk()->getContent();

    // Even with somebody still chosen in the database, no card is drawn.
    expect($html)->not->toContain('counsel-panel')
        ->and($html)->not->toContain($adviser->name);
});

it('keeps whoever was chosen rather than clearing the column', function () {
    // Nothing reads it on this page any more. Emptying it would throw away a
    // choice somebody made in the panel, to tidy up a view.
    $page = Page::updateOrCreate(
        ['slug' => 'faculty-deans'],
        ['title' => 'Deans of Faculty', 'is_published' => true],
    );

    $adviser = anAdvisoryMember('An Adviser Still On File', 'Chief Advisor');
    DB::table('pages')->where('id', $page->id)->update(['feature_person_id' => $adviser->id]);

    $this->get('/faculty/deans')->assertOk();

    expect(DB::table('pages')->where('id', $page->id)->value('feature_person_id'))->toBe($adviser->id);
});

it('renames the page where the database still says the old thing', function () {
    $menu = Menu::firstOrCreate(['location' => 'primary'], ['name' => 'Main navigation']);
    MenuItem::create([
        'menu_id' => $menu->id, 'label' => 'Advisor & Dean', 'url' => '/faculty/deans',
        'sort_order' => 1, 'is_active' => true,
    ]);
    Page::updateOrCreate(['slug' => 'faculty-deans'], ['title' => 'Advisor & Dean', 'is_published' => true]);

    theDeansMigration()->up();

    expect(DB::table('menu_items')->where('url', '/faculty/deans')->value('label'))->toBe('Deans of Faculty')
        ->and(DB::table('pages')->where('slug', 'faculty-deans')->value('title'))->toBe('Deans of Faculty');
});

it('leaves a title somebody has since set to something of their own', function () {
    $menu = Menu::firstOrCreate(['location' => 'primary'], ['name' => 'Main navigation']);
    MenuItem::create([
        'menu_id' => $menu->id, 'label' => 'Our Deans', 'url' => '/faculty/deans',
        'sort_order' => 1, 'is_active' => true,
    ]);

    theDeansMigration()->up();

    expect(DB::table('menu_items')->where('url', '/faculty/deans')->value('label'))->toBe('Our Deans');
});

function theDeansMigration(): object
{
    return require database_path('migrations/2026_11_19_000001_the_deans_page_is_the_deans.php');
}
