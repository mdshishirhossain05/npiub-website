<?php

use App\Filament\Pages\AcademicLeadership;
use App\Livewire\FacultyDirectory;
use App\Models\Faculty;
use App\Models\Page;
use App\Models\Person;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

/**
 * The deans could not be found: a dean lives on its faculty row, so changing
 * one meant a separate journey per faculty and nothing said so.
 *
 * This screen used to carry an Adviser as well, whose card stood above the
 * deans on the public page. The owner has asked for that card to go — the
 * Advisory Body has a page of its own, with the Chief Advisor at the head of
 * it — so the control went with it, and the tests that drove it are rewritten
 * below. A control that still saves but changes nothing on the site is worse
 * than no control: somebody picks a name, presses Save, is told it worked,
 * and nothing appears.
 *
 * pages.feature_person_id is deliberately left alone. Whoever was chosen is
 * still recorded, and the Pages screen still offers the field to the pages
 * that do draw it.
 */
function leadershipEditor(): User
{
    $user = User::factory()->create(['is_active' => true]);

    $role = Role::firstOrCreate(['name' => 'editor', 'guard_name' => 'web']);
    $permission = Permission::firstOrCreate(['name' => 'manage_content', 'guard_name' => 'web']);
    $role->givePermissionTo($permission);
    $user->assignRole($role);

    return $user;
}

function aPerson(string $name): Person
{
    return Person::create([
        'name' => $name,
        'slug' => Str::slug($name),
        'type' => Person::TYPE_FACULTY,
        'position' => 'Professor',
        'is_active' => true,
    ]);
}

it('is reachable by somebody who edits content', function () {
    $this->actingAs(leadershipEditor());

    expect(AcademicLeadership::canAccess())->toBeTrue();

    $this->get('/admin/academic-leadership')->assertOk();
});

it('writes every dean from one screen', function () {
    $this->actingAs(leadershipEditor());

    $engineering = Faculty::create(['name' => 'Faculty of Engineering', 'slug' => 'engineering', 'is_active' => true]);
    $business = Faculty::create(['name' => 'Faculty of Business', 'slug' => 'business', 'is_active' => true]);

    $deanOne = aPerson('A Dean of Engineering');
    $deanTwo = aPerson('A Dean of Business');

    Livewire::test(AcademicLeadership::class)
        ->set('data.dean_'.$engineering->id, $deanOne->id)
        ->set('data.dean_'.$business->id, $deanTwo->id)
        ->call('save')
        ->assertHasNoErrors();

    // The same column the old route writes to — this is a way in, not a
    // second home for the data.
    expect($engineering->fresh()->dean_person_id)->toBe($deanOne->id)
        ->and($business->fresh()->dean_person_id)->toBe($deanTwo->id);
});

it('opens on whoever is already in post', function () {
    $this->actingAs(leadershipEditor());

    $dean = aPerson('The Sitting Dean');

    $faculty = Faculty::create(['name' => 'Faculty of Law', 'slug' => 'law', 'is_active' => true, 'dean_person_id' => $dean->id]);

    Livewire::test(AcademicLeadership::class)
        ->assertSet('data.dean_'.$faculty->id, $dean->id)
        // The adviser control is gone, not merely hidden.
        ->assertFormFieldDoesNotExist('adviser');
});

it('clears a post rather than refusing to empty it', function () {
    $this->actingAs(leadershipEditor());

    $departing = aPerson('A Departing Dean');

    $faculty = Faculty::create(['name' => 'Faculty of Science', 'slug' => 'science', 'is_active' => true, 'dean_person_id' => $departing->id]);

    Livewire::test(AcademicLeadership::class)
        ->set('data.dean_'.$faculty->id, null)
        ->call('save');

    expect($faculty->fresh()->dean_person_id)->toBeNull();
});

it('takes the adviser panel out rather than leaving it lying about', function () {
    // The panel was real work — the gold cap of rank, the portrait beside the
    // words, the contacts, a way through to the profile — and my first
    // instinct on removing the card was to keep the component "in case".
    //
    // This repository already has a rule about that, with a reason attached:
    // NothingHereIsUnusedTest, which says an unused component is a thing a
    // future editor can read, copy, and spread a pattern the site stopped
    // using. It caught this one. The rule is right and the instinct was not,
    // so the component and its stylesheet went.
    expect(file_exists(resource_path('views/components/site/advisor-card.blade.php')))->toBeFalse();

    $css = file_get_contents(base_path('resources/css/app.css'));

    expect($css)->not->toContain('counsel');
});

it('orders faculties by a column the faculties table actually has', function () {
    // This page went out with orderBy('sort_order'). There is no such column:
    // the table has `priority`, and so does every other query in the codebase.
    // SQLite accepted the name in silence, so the suite stayed green, and the
    // university's MySQL rejected it and took the page down with a 500.
    //
    // The lesson is not "check this column" — it is that a column name only
    // this test knows about is a column name nothing verifies. So verify it.
    $page = file_get_contents(app_path('Filament/Pages/AcademicLeadership.php'));

    preg_match_all("/orderBy\('([a-z_]+)'\)/", $page, $matches);

    expect($matches[1])->not->toBeEmpty();

    $columns = Schema::getColumnListing('faculties');

    foreach ($matches[1] as $column) {
        expect($columns)->toContain($column);
    }
});

it('holds the slideshow for the words, not for the photograph', function () {
    // Pause-on-hover is the right courtesy for a carousel somebody might be
    // reading. This photograph fills the screen, so the pointer is over it
    // nearly all the time — and the slideshow was therefore paused nearly all
    // the time, which is what was reported as it not going to the next slide.
    $view = file_get_contents(resource_path('views/components/hero.blade.php'));

    // Not on the section, which is the whole screen.
    expect($view)->not->toContain('@mouseenter="hold()" @mouseleave="resume()"'."\n        style=");

    // On the words and on each control.
    expect(substr_count($view, '@mouseenter="hold()"'))->toBe(4);

    // And a hold has to look like a hold: the bar is a CSS animation that knew
    // nothing about it, so it went on filling while the frame never changed.
    expect($view)->toContain('hold() { this.held = true; clearInterval(this.t); }')
        ->and($view)->toContain("'is-paused': ! playing || held");
});

it('does not put the adviser among the teaching staff', function () {
    // An adviser to the university is not a teacher. The sample was created as
    // faculty, so it joined the Faculty Members directory and stood among the
    // lecturers — and that is where the university found one of their own
    // advisers, because I had also told them to look under Faculty Members.
    Page::updateOrCreate(['slug' => 'faculty-deans'], ['title' => 'Deans of Faculty', 'is_published' => true]);

    $this->artisan('npiub:demo-offices', ['--apply' => true])->assertSuccessful();

    $adviser = Person::where('name', 'like', '%Sample Adviser%')->first();

    // Leadership was the second answer and still not the right one: an adviser
    // holds no office, and the administration page gathers everybody without
    // an office into a section at its foot headed "Other Officers". They have
    // a list of their own now.
    expect($adviser)->not->toBeNull()
        ->and($adviser->type)->toBe(Person::TYPE_ADVISER)
        ->and($adviser->type)->not->toBe(Person::TYPE_FACULTY);

    // And the teaching directory does not list them.
    Livewire::test(FacultyDirectory::class, ['role' => 'faculty'])
        ->assertDontSee($adviser->name);

    // Their profile still opens — leadership profiles live at a different
    // address, and the card links by type rather than by a guessed prefix.
    $this->get($adviser->profileUrl())->assertOk();
});
