<?php

use App\Filament\Resources\Advisers\AdviserResource;
use App\Livewire\FacultyDirectory;
use App\Models\Page;
use App\Models\Person;
use Database\Seeders\PageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Livewire\Livewire;

uses(RefreshDatabase::class);

/**
 * An adviser to the university fitted none of the four lists the site had.
 *
 * Not faculty — an adviser is not a teacher, and filed there they joined the
 * teaching directory and stood among the lecturers, which is where the
 * university found one of their own. Not an officer or an office holder — an
 * adviser advises the university rather than running one of its offices, and
 * attached to an office they appear beneath its head as its staff. Not a
 * trustee.
 *
 * So all six went in with no office, and the administration page gathers
 * everybody without an office into a section at the foot of the page headed
 * "Other Officers". Six advisers to the university sat there, below the
 * Admission Office, because the site had no word for what they are.
 *
 * They led that page for a while once they had a kind of their own. The
 * university then asked for them off it altogether, which is right: an adviser
 * is not part of the administration, and Officers & Administration is the
 * offices and the people who serve in them. Their page is the Advisory Body,
 * in the About menu, which lists everybody of this kind.
 */
function anAdviser(string $name, string $portfolio, string $type = Person::TYPE_ADVISER): Person
{
    return Person::create([
        'name' => $name,
        'slug' => Str::slug($name),
        'type' => $type,
        'position' => 'Advisor ('.$portfolio.')',
        'is_active' => true,
    ]);
}

it('stays off Officers & Administration without falling back into Other Officers', function () {
    // They led that page for a while, above the offices. The university asked
    // for them off it — an adviser is not part of the administration, and the
    // page is the offices and the people who serve in them.
    //
    // The bug this replaces is the one to watch for: an adviser holds no
    // office, and everybody without an office falls through to the catch-all
    // at the foot of that page. Six advisers to the university sat under
    // "Other Officers", below the Admission Office. Taking the section away
    // without taking them out of the query would put them straight back there.
    $adviser = anAdviser('Prof. Dr. An Adviser', 'Academic');

    $office = Page::create([
        'title' => 'Office of the Registrar', 'slug' => 'office-registrar',
        'menu_group' => Page::GROUP_OFFICES, 'is_published' => true, 'sort_order' => 4,
    ]);

    Person::create([
        'name' => 'A Registrar', 'slug' => 'a-registrar', 'type' => Person::TYPE_OFFICER,
        'position' => 'Registrar', 'is_active' => true,
        'office_page_id' => $office->id, 'is_office_head' => true,
    ]);

    $html = Livewire::test(FacultyDirectory::class, ['role' => 'staff'])->html();

    expect($html)->not->toContain($adviser->name)
        ->and($html)->not->toContain('Advisers to the University')
        ->and($html)->not->toContain('Other Officers');

    // The offices are all that is left, and nothing above them. The registrar
    // heads the office and is its only entry, so they are in the band of
    // office holders and the office keeps no section of its own.
    preg_match_all('/dirgrp-title">([^<]+)</', $html, $headings);

    expect($headings[1])->toBe(['Office Holders']);
    expect($html)->toContain('staff-eyebrow">Office of the Registrar');
});

it('keeps an adviser off that page even when they are given an office', function () {
    // An office is optional for an adviser, not forbidden — the university may
    // appoint one to run something. That still does not make them part of the
    // administration, so they do not appear under the office on this page.
    $office = Page::create([
        'title' => 'Admission Office', 'slug' => 'office-admission-adviser',
        'menu_group' => Page::GROUP_OFFICES, 'is_published' => true,
    ]);

    $adviser = anAdviser('Prof. Dr. With An Office', 'Academic');
    $adviser->update(['office_page_id' => $office->id]);

    Person::create([
        'name' => 'An Admission Officer', 'slug' => 'adm-officer-2', 'type' => Person::TYPE_OFFICER,
        'position' => 'Admission Officer', 'is_active' => true, 'office_page_id' => $office->id,
    ]);

    Livewire::test(FacultyDirectory::class, ['role' => 'staff'])
        ->assertSee('An Admission Officer')
        ->assertDontSee($adviser->name);
});

it('does not put an adviser in the teaching directory', function () {
    $adviser = anAdviser('Prof. Dr. Not A Teacher', 'Administrative');

    Livewire::test(FacultyDirectory::class, ['role' => 'faculty'])
        ->assertDontSee($adviser->name);
});

it('gives an adviser a profile of their own', function () {
    $adviser = anAdviser('Prof. Dr. Reachable', 'HRD');

    expect($adviser->profileUrl())->toEndWith('/advisers/prof-dr-reachable');

    $this->get($adviser->profileUrl())->assertOk()->assertSee($adviser->name);
});

it('keeps the promise the Advisory Body page makes', function () {
    // The page's own last line says the members' names and profiles are
    // published there. Nothing could be: a roster lists everybody of one kind,
    // and "leadership" would have listed the Vice-Chancellor and the Registrar.
    $this->seed(PageSeeder::class);

    DB::table('pages')->where('slug', 'advisory-body')->whereNull('roster_type')
        ->update(['roster_type' => Person::TYPE_ADVISER]);

    $adviser = anAdviser('Prof. Dr. On The Body', 'Public Relations');

    $this->get('/advisory-body')->assertOk()->assertSee($adviser->name);
});

it('takes the office off somebody filed as an adviser', function () {
    // An officer moved into the advisers' list leaves the office behind. The
    // office used to be kept, back when an adviser could be shown on an
    // office's page; nothing reads it for them now, so keeping it would store
    // a fact the site states nowhere and the panel cannot edit.
    $office = Page::create([
        'title' => 'Office of the Registrar', 'slug' => 'office-registrar-head',
        'menu_group' => Page::GROUP_OFFICES, 'is_published' => true,
    ]);

    $person = Person::create([
        'name' => 'Formerly An Officer', 'slug' => 'formerly', 'type' => Person::TYPE_OFFICER,
        'position' => 'Advisor (Examination)', 'is_active' => true,
        'office_page_id' => $office->id, 'is_office_head' => true,
    ]);

    $person->moveToList(Person::TYPE_ADVISER);

    expect($person->fresh()->is_office_head)->toBeFalse()
        ->and($person->fresh()->office_page_id)->toBeNull();
});

it('refuses to store an office on an adviser however it is written', function () {
    // The panel does not offer the field, so the rule sits on the model, where
    // an import or a command reaches it too.
    $office = Page::create([
        'title' => 'Admission Office', 'slug' => 'office-admission-refuse',
        'menu_group' => Page::GROUP_OFFICES, 'is_published' => true,
    ]);

    $adviser = Person::create([
        'name' => 'Prof. Dr. Straight In', 'slug' => 'straight-in', 'type' => Person::TYPE_ADVISER,
        'position' => 'Advisor (Academic)', 'is_active' => true,
        'office_page_id' => $office->id, 'is_office_head' => true,
    ]);

    expect($adviser->fresh()->office_page_id)->toBeNull()
        ->and($adviser->fresh()->is_office_head)->toBeFalse()
        ->and($office->fresh()->headPerson)->toBeNull();

    // And a row written straight at the column, the way an import would, is
    // still not drawn on the office's page.
    DB::table('people')->where('id', $adviser->id)->update(['office_page_id' => $office->id]);

    expect($office->fresh()->staffPeople()->pluck('id')->all())->toBe([]);

    $this->get('/'.$office->slug)->assertOk()->assertDontSee($adviser->name);
});

it('clears an office an adviser was already carrying', function () {
    $office = Page::create([
        'title' => 'Finance & Accounts Office', 'slug' => 'office-finance-migrate',
        'menu_group' => Page::GROUP_OFFICES, 'is_published' => true,
    ]);

    $adviser = anAdviser('Freedom Fighter Engr. Left Over', 'Finance & Accounts');

    // Past the model guard, as the rows on the live site would have got there.
    DB::table('people')->where('id', $adviser->id)
        ->update(['office_page_id' => $office->id, 'is_office_head' => true]);

    // Called directly: RefreshDatabase has already run it, so `migrate` would
    // see it in the migrations table and do nothing.
    (require database_path('migrations/2026_09_27_000001_an_adviser_holds_no_office.php'))->up();

    expect($adviser->fresh()->office_page_id)->toBeNull()
        ->and($adviser->fresh()->is_office_head)->toBeFalse();
});

it('sends an adviser to the Advisory Body rather than the teaching directory', function () {
    // The crumb above their own name read "Faculty & Staff", which is the
    // teaching directory — a page they are deliberately kept off, so it led to
    // a list that does not contain them.
    $this->seed(PageSeeder::class);

    $adviser = anAdviser('Prof. Dr. Somewhere To Go', 'HRD');

    $html = $this->get($adviser->profileUrl())->assertOk()->getContent();

    preg_match('/<nav[^>]*aria-label="Breadcrumb"[^>]*>(.*?)<\/nav>/s', $html, $nav);

    $crumbs = Str::of(html_entity_decode(strip_tags($nav[1] ?? '')))->squish()->toString();

    expect($crumbs)->toContain('Advisory Body')
        ->and($crumbs)->not->toContain('Faculty & Staff');
});

it('moves the advisers already filed as something else, and reports first', function () {
    $faculty = anAdviser('Engr. Filed As Faculty', 'Academic', Person::TYPE_FACULTY);
    $leadership = anAdviser('Prof. Dr. Filed As Leadership', 'Finance & Accounts', Person::TYPE_LEADERSHIP);

    // A trustee who also advises stays on the Board of Trustees page: two
    // posts want two records, and moving them takes them off one of the lists.
    $trustee = Person::create([
        'name' => 'A Trustee Who Advises', 'slug' => 'trustee-advises', 'type' => Person::TYPE_TRUSTEE,
        'position' => 'Advisor (Administrative)', 'is_active' => true,
    ]);

    // Somebody whose post says nothing about advising is not touched at all.
    $lecturer = Person::create([
        'name' => 'An Ordinary Lecturer', 'slug' => 'ordinary', 'type' => Person::TYPE_FACULTY,
        'position' => 'Assistant Professor', 'is_active' => true,
    ]);

    $this->artisan('npiub:move-advisers')->assertSuccessful();

    expect($faculty->fresh()->type)->toBe(Person::TYPE_FACULTY);

    $this->artisan('npiub:move-advisers', ['--apply' => true])->assertSuccessful();

    expect($faculty->fresh()->type)->toBe(Person::TYPE_ADVISER)
        ->and($leadership->fresh()->type)->toBe(Person::TYPE_ADVISER)
        ->and($trustee->fresh()->type)->toBe(Person::TYPE_TRUSTEE)
        ->and($lecturer->fresh()->type)->toBe(Person::TYPE_FACULTY);
});

it('names an adviser sitting in the wrong list rather than passing over it', function () {
    anAdviser('Prof. Dr. Misfiled', 'Academic', Person::TYPE_LEADERSHIP);

    $this->artisan('npiub:audit')
        ->expectsOutputToContain('Advisers filed in another list')
        ->expectsOutputToContain('npiub:move-advisers')
        ->assertSuccessful();
});

it('has a list of its own in the admin panel', function () {
    expect(AdviserResource::personType())->toBe(Person::TYPE_ADVISER)
        ->and(AdviserResource::getNavigationLabel())->toBe('Advisers');
});

it('creates the sample adviser as an adviser', function () {
    Page::updateOrCreate(['slug' => 'faculty-deans'], ['title' => 'Advisor & Dean', 'is_published' => true]);

    $this->artisan('npiub:demo-offices', ['--apply' => true])->assertSuccessful();

    $adviser = Person::where('name', 'like', '%Sample Adviser%')->first();

    expect($adviser->type)->toBe(Person::TYPE_ADVISER);

    $this->get($adviser->profileUrl())->assertOk();
});

it('does not offer the advisers in the filter either', function () {
    $office = Page::create([
        'title' => 'Admission Office', 'slug' => 'office-admission-filter',
        'menu_group' => Page::GROUP_OFFICES, 'is_published' => true, 'sort_order' => 11,
    ]);

    Person::create([
        'name' => 'An Admission Officer', 'slug' => 'adm-officer', 'type' => Person::TYPE_OFFICER,
        'position' => 'Admission Officer', 'is_active' => true, 'office_page_id' => $office->id,
    ]);

    anAdviser('Prof. Dr. In The Filter', 'HRD');

    $html = Livewire::test(FacultyDirectory::class, ['role' => 'staff'])->html();

    // The filter reads as a table of contents for the page below it, so a
    // choice the page has no section for does not belong in it.
    expect($html)->not->toContain('value="advisers"')
        ->and($html)->toContain('value="office:office-admission-filter"');
});

it('shows the whole administration when an old link asks for the advisers', function () {
    // "in=advisers" was a real choice of this filter and is in browser
    // histories. It names nothing now; a select holding a value none of its
    // options have draws as an empty box, so the page falls back to all of it.
    $office = Page::create([
        'title' => 'Office of the Registrar', 'slug' => 'office-registrar-scope',
        'menu_group' => Page::GROUP_OFFICES, 'is_published' => true,
    ]);

    Person::create([
        'name' => 'Not An Adviser', 'slug' => 'not-adviser', 'type' => Person::TYPE_OFFICER,
        'position' => 'Registrar', 'is_active' => true, 'office_page_id' => $office->id,
    ]);

    $adviser = anAdviser('Prof. Dr. Only Me', 'Academic');

    Livewire::test(FacultyDirectory::class, ['role' => 'staff'])
        ->set('scope', 'advisers')
        ->assertSet('scope', '')
        ->assertSee('Not An Adviser')
        ->assertDontSee($adviser->name);
});

it('puts the name above the post on every roster card', function () {
    // A roster is read by name. Somebody opens the Advisory Body looking for a
    // person, and the post came first on every card — so the page opened with
    // "Member" fourteen times, each one announcing a name it told you nothing
    // about. The post still matters; it belongs under the name rather than in
    // front of it.
    $this->seed(PageSeeder::class);

    DB::table('pages')->where('slug', 'advisory-body')->whereNull('roster_type')
        ->update(['roster_type' => Person::TYPE_ADVISER]);

    $adviser = anAdviser('Prof. Dr. Read Me First', 'Public Relations');
    $adviser->update(['position' => 'Member']);

    $html = $this->get('/advisory-body')->assertOk()->getContent();

    expect(strpos($html, 'Prof. Dr. Read Me First'))
        ->toBeLessThan(strpos($html, 'rcard-role">Member'));

    // One card, shared by the Board of Trustees, the Academic Council and this
    // page, so the three governance pages cannot drift apart.
    $card = file_get_contents(resource_path('views/components/cards/roster-card.blade.php'));

    expect(strpos($card, 'rcard-name'))->toBeLessThan(strpos($card, 'rcard-role'));
});
