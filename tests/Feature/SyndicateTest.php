<?php

use App\Filament\Resources\AcademicCouncil\AcademicCouncilResource;
use App\Filament\Resources\Syndicate\SyndicateResource;
use App\Filament\Resources\Trustees\TrusteeResource;
use App\Filament\Support\MoveToList;
use App\Models\Page;
use App\Models\Person;
use App\Models\User;
use Database\Seeders\PageSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

/**
 * The Syndicate page ended with "Its current composition is published here"
 * and published nobody.
 *
 * It is the principal executive body of the university, named on the home page
 * in the same breath as the Academic Council — which got its roster in
 * October. One of the two was a promise and the other a sentence.
 *
 * And the two statutory bodies had the thin form besides: a name, a post, a
 * photograph and a paragraph. That came from filing the council with the
 * trustees, where it is right — a board member's standing is their career
 * rather than a publication list. It is wrong here. These are the people who
 * decide what the university teaches and how it is run, and nearly all of them
 * are professors: the degrees and the published work are the reason they are
 * in the room.
 */
function syndic(string $name, string $slug, string $position = 'Member'): Person
{
    return Person::create([
        'type' => Person::TYPE_SYNDICATE,
        'name' => $name,
        'slug' => $slug,
        'position' => $position,
        'is_active' => true,
    ]);
}

it('keeps the promise the Syndicate page makes', function () {
    $this->seed(PageSeeder::class);

    DB::table('pages')->where('slug', 'syndicate')->whereNull('roster_type')
        ->update(['roster_type' => Person::TYPE_SYNDICATE]);

    $member = syndic('Prof. Dr. On The Syndicate', 'on-the-syndicate');

    $this->get('/syndicate')->assertOk()->assertSee($member->name);
});

it('points the page at the roster without being asked twice', function () {
    // The migration, run against a site that already has the page. whereNull,
    // so a roster somebody chose by hand is not overwritten.
    $this->seed(PageSeeder::class);

    DB::table('pages')->where('slug', 'syndicate')->update(['roster_type' => null]);

    // up() directly: RefreshDatabase has already run every migration, so
    // `artisan migrate` would report "Nothing to migrate" and prove nothing.
    $migration = require database_path('migrations/2026_10_17_000001_the_syndicate_lists_its_members.php');
    $migration->up();

    expect(Page::where('slug', 'syndicate')->value('roster_type'))->toBe(Person::TYPE_SYNDICATE);

    // And it leaves a choice somebody made by hand alone.
    DB::table('pages')->where('slug', 'syndicate')->update(['roster_type' => Person::TYPE_TRUSTEE]);
    $migration->up();

    expect(Page::where('slug', 'syndicate')->value('roster_type'))->toBe(Person::TYPE_TRUSTEE);
});

it('gives a member the same profile page everybody else gets', function () {
    $member = syndic('Prof. Dr. A Profile', 'syndicate-a-profile');

    expect($member->profileUrl())->toContain('/faculties/syndicate-a-profile');

    $this->get($member->profileUrl())->assertOk()->assertSee($member->name);
});

it('offers the full profile, not the four fields a trustee gets', function () {
    // This is the whole of the request: "পূর্ন প্রোফাইল ... অন্যগুলোর মত".
    // Degrees, published work and the links a scholar is found by — none of
    // which the council or the Syndicate could record.
    $this->seed(RolesAndPermissionsSeeder::class);

    $admin = User::create([
        'name' => 'An admin',
        'email' => 'syndic-admin@npiub.edu.bd',
        'password' => Hash::make('secret'),
        'is_active' => true,
    ]);
    $admin->assignRole('admin');

    foreach ([SyndicateResource::getUrl('create'), AcademicCouncilResource::getUrl('create')] as $url) {
        $html = $this->actingAs($admin)->get($url)->assertOk()->getContent();

        expect($html)->toContain('Academic qualifications')
            ->and($html)->toContain('Research &amp; publications')
            ->and($html)->toContain('Google Scholar')
            ->and($html)->toContain('ORCID')
            ->and($html)->toContain('CV (PDF)')
            // And the two that say who they are on the roster.
            ->and($html)->toContain('Area of expertise')
            // Still theirs, like everybody else's.
            ->and($html)->toContain('Experience')
            ->and($html)->toContain('Awards &amp; memberships');
    }
});

it('keeps a trustee on the form a trustee should have', function () {
    // The thin form was right for the Board. A board member's standing is the
    // company they run and the honours they hold, and widening the two
    // statutory bodies must not widen that as well.
    $this->seed(RolesAndPermissionsSeeder::class);

    $admin = User::create([
        'name' => 'Another admin',
        'email' => 'trustee-admin@npiub.edu.bd',
        'password' => Hash::make('secret'),
        'is_active' => true,
    ]);
    $admin->assignRole('admin');

    $html = $this->actingAs($admin)
        ->get(TrusteeResource::getUrl('create'))
        ->assertOk()->getContent();

    expect($html)->not->toContain('Academic qualifications')
        ->and($html)->not->toContain('Research &amp; publications')
        ->and($html)->toContain('Awards &amp; memberships');
});

it('holds no office, because a seat on a body is not a post in one', function () {
    // The same rule the Academic Council has. Many of the Syndicate hold an
    // office as well, which is exactly why this record must not claim one:
    // the office belongs to their other record.
    $office = Page::create([
        'title' => 'Office of the Registrar',
        'slug' => 'syndicate-registrar-office',
        'menu_group' => Page::GROUP_OFFICES,
        'is_published' => true,
    ]);

    $member = syndic('Prof. Dr. Two Hats', 'syndicate-two-hats');
    $member->forceFill(['office_page_id' => $office->id, 'is_office_head' => true])->save();

    expect($member->fresh()->office_page_id)->toBeNull()
        ->and($member->fresh()->is_office_head)->toBeFalse();
});

it('can be moved into the Syndicate from another list', function () {
    expect(MoveToList::listName(Person::TYPE_SYNDICATE))->toBe('Syndicate');

    $person = Person::create([
        'type' => Person::TYPE_FACULTY,
        'name' => 'Prof. Dr. Moved Here',
        'slug' => 'syndicate-moved-here',
        'position' => 'Professor',
        'is_active' => true,
    ]);

    $person->moveToList(Person::TYPE_SYNDICATE);

    expect($person->fresh()->type)->toBe(Person::TYPE_SYNDICATE);
});

it('puts no body name on the chairman card, right or wrong', function () {
    // The spotlight once printed "Board of Trustees" whatever list it was
    // drawn from, and was made to print the page's own body instead. The
    // owner then asked why the Advisory Body's card said "Advisory Body" on
    // the page titled Advisory Body: the roster only appears on its own
    // body's page, so the line only ever repeated the heading. It is gone,
    // and with it any chance of the wrong body's name.
    $this->seed(PageSeeder::class);

    DB::table('pages')->where('slug', 'syndicate')
        ->update(['roster_type' => Person::TYPE_SYNDICATE]);

    syndic('Prof. Dr. In The Chair', 'syndicate-chair', 'Chairman');

    $html = $this->get('/syndicate')->assertOk()->getContent();

    expect($html)->toContain('tchair-kicker">Chairman')
        ->and($html)->toContain('Prof. Dr. In The Chair')
        ->and($html)->not->toContain('tchair-org');
});

it('gives the Syndicate its own screen in the panel', function () {
    expect(SyndicateResource::personType())->toBe(Person::TYPE_SYNDICATE);

    // Filed under its own kind, it cannot turn up in the teaching directory.
    syndic('Prof. Dr. Not A Lecturer', 'syndicate-not-a-lecturer');

    $this->get('/faculty')->assertOk()->assertDontSee('Prof. Dr. Not A Lecturer');
});
