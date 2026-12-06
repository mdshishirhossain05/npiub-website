<?php

use App\Models\Page;
use App\Models\Person;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * The home page says the university is "governed by a distinguished Board of
 * Trustees and Academic Council". The board has a page listing every member.
 * The council had nothing — no list, no profiles, no address. A governing body
 * named once and never shown is the shape of a claim nobody can check, which
 * is the opposite of what naming it was for.
 *
 * It is its own kind of person rather than a line in Faculty Members. Most of
 * the council are professors, so filed there they would be indistinguishable
 * from the teaching directory, and the one fact the page exists to state —
 * that these particular people decide the academic business of the university
 * — is the one it could not say.
 */
function councilMember(string $name, string $slug): Person
{
    return Person::create([
        'name' => $name,
        'slug' => $slug,
        'type' => Person::TYPE_ACADEMIC_COUNCIL,
        'position' => 'Professor',
        'is_active' => true,
    ]);
}

/**
 * The council's page, as the site already has it — what it lacked was the
 * roster, because there was no kind of person for it to list.
 */
function councilPage(): Page
{
    return Page::create([
        'slug' => 'academic-council',
        'title' => 'Academic Council',
        'menu_group' => Page::GROUP_ABOUT,
        'roster_type' => Person::TYPE_ACADEMIC_COUNCIL,
        'content' => '<p>The principal academic authority of the university.</p>',
        'is_published' => true,
        'show_in_menu' => true,
    ]);
}

it('lists every council member on the council page', function () {
    councilPage();
    councilMember('Prof. Dr. One Member', 'council-one');
    councilMember('Prof. Dr. Two Member', 'council-two');

    $this->get('/academic-council')->assertOk()
        ->assertSee('Prof. Dr. One Member')
        ->assertSee('Prof. Dr. Two Member');
});

it('gives each member a profile of their own', function () {
    // "Details profile, managed from admin" was the ask. A roster card that
    // links nowhere is a list of names, not profiles.
    councilPage();
    $member = councilMember('Prof. Dr. Full Profile', 'council-profile');

    expect($member->profileUrl())->toBe(url('/faculties/council-profile'));

    $this->get('/faculties/council-profile')->assertOk()
        ->assertSee('Prof. Dr. Full Profile')
        // And the crumb above their name leads to the council, not to the
        // teaching directory they are deliberately kept out of.
        ->assertSee('Academic Council');
});

it('keeps the council out of the teaching directory', function () {
    councilMember('Prof. Dr. Council Only', 'council-only');

    expect(Person::faculty()->pluck('name'))->not->toContain('Prof. Dr. Council Only');
});

it('clears the office when somebody is moved onto the council', function () {
    // A seat on the council is not a post in an office. Their department is
    // kept, though, because most of the council teach — which is exactly why
    // the two cannot be the same field.
    $office = Page::create(['title' => 'Registrar', 'slug' => 'office-registrar', 'is_published' => true]);

    $person = Person::create([
        'name' => 'Prof. Dr. Moved In', 'slug' => 'council-moved',
        'type' => Person::TYPE_OFFICER, 'position' => 'Registrar',
        'office_page_id' => $office->id, 'is_office_head' => true, 'is_active' => true,
    ]);

    $person->moveToList(Person::TYPE_ACADEMIC_COUNCIL);

    $person->refresh();

    expect($person->type)->toBe(Person::TYPE_ACADEMIC_COUNCIL)
        ->and($person->office_page_id)->toBeNull()
        ->and($person->is_office_head)->toBeFalse();
});

it('offers the council everywhere a person’s list is chosen', function () {
    $pageForm = file_get_contents(app_path('Filament/Resources/Pages/Schemas/PageForm.php'));
    $moveTo = file_get_contents(app_path('Filament/Support/MoveToList.php'));

    expect($pageForm)->toContain("Person::TYPE_ACADEMIC_COUNCIL => 'Academic Council'")
        ->and($moveTo)->toContain("Person::TYPE_ACADEMIC_COUNCIL => 'Academic Council'")
        // And moving somebody says what it will do to them before it does it.
        ->and($moveTo)->toContain('a seat on the council is not a post in an office');

    // Its own screen in the panel, so "I will add them from admin" is one
    // button rather than a type field buried in a shared form.
    expect(file_exists(app_path('Filament/Resources/AcademicCouncil/AcademicCouncilResource.php')))->toBeTrue();
});

/*
 * The old site's member table is retired: members are entered in the panel
 * and printed as cards. The migration takes the table out of the stored page
 * text and leaves everything around it, including the heading the cards now
 * sit under.
 */
function runCouncilTableMigration(): void
{
    (require database_path('migrations/2026_11_19_000002_the_academic_council_page_drops_the_old_table.php'))->up();
}

it('takes the old member table out of the council page and keeps the rest', function () {
    $page = councilPage();
    $page->update(['content' => '<p class="lead">The highest academic authority.</p>'
        .'<h2>Honorable Members</h2>'
        .'<table><thead><tr><th>#</th><th>Name</th></tr></thead><tbody><tr><td>1</td><td>Old Row Member</td></tr></tbody></table>'
        .'<p>Closing line.</p>']);

    runCouncilTableMigration();

    $content = $page->fresh()->content;

    expect($content)->not->toContain('<table')
        ->and($content)->not->toContain('Old Row Member')
        ->and($content)->toContain('The highest academic authority.')
        ->and($content)->toContain('<h2>Honorable Members</h2>')
        ->and($content)->toContain('Closing line.');

    // With nobody entered yet, the page does not fall back to the old list.
    $this->get('/academic-council')->assertOk()->assertDontSee('Old Row Member');
});

it('leaves other pages’ tables alone, the Syndicate’s included', function () {
    councilPage();
    $syndicate = Page::create([
        'slug' => 'syndicate', 'title' => 'Syndicate', 'is_published' => true,
        'content' => '<table><tr><td>Syndicate Row</td></tr></table>',
    ]);

    runCouncilTableMigration();

    expect($syndicate->fresh()->content)->toContain('Syndicate Row');
});

it('changes nothing on a council page that has no table', function () {
    $page = councilPage();
    $before = $page->content;

    runCouncilTableMigration();

    expect($page->fresh()->content)->toBe($before);
});
