<?php

use App\Filament\Resources\Advisers\Pages\CreateAdviser;
use App\Filament\Resources\Officers\Pages\CreateOfficer;
use App\Livewire\FacultyDirectory;
use App\Models\Page;
use App\Models\Person;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

function personEditor(): User
{
    $user = User::factory()->create(['is_active' => true]);
    $role = Role::firstOrCreate(['name' => 'editor', 'guard_name' => 'web']);
    $role->givePermissionTo(Permission::firstOrCreate(['name' => 'manage_content', 'guard_name' => 'web']));
    $user->assignRole($role);

    return $user;
}

it('stands down anyone marked as heading an office they do not have', function () {
    // Clearing somebody's office left the flag behind, so their card went on
    // wearing an "Office Holder" badge with no office behind it. The university
    // saw it after taking three advisers out of the offices they had been put
    // in: the office went, the badge stayed.
    $office = Page::create([
        'title' => 'Admission Office', 'slug' => 'office-admission-head',
        'menu_group' => Page::GROUP_OFFICES, 'is_published' => true,
    ]);

    // The advisers are only how it was found. The rule was never about them —
    // clearing anybody's office left the flag behind — and they have since
    // gone from both the administration page and the office pages, so it is
    // checked here on an officer, who is who it protects now.
    $officer = Person::create([
        'name' => 'An Officer Moved On', 'slug' => 'moved-on', 'type' => Person::TYPE_OFFICER,
        'position' => 'Officer', 'is_active' => true,
        'office_page_id' => $office->id, 'is_office_head' => true,
    ]);

    expect($officer->fresh()->is_office_head)->toBeTrue();

    // Exactly what the panel does when "Not assigned to an office" is chosen.
    $officer->office_page_id = null;
    $officer->save();

    expect($officer->fresh()->is_office_head)->toBeFalse();

    Livewire::test(FacultyDirectory::class, ['role' => 'staff'])
        ->assertSee($officer->name)
        ->assertDontSee('Office Holder');
});

it('holds the rule on the model, so no route round it can set the state', function () {
    // The adviser form does not show the toggle at all, so nothing there could
    // have cleared it — and the same would be true of an import or a command.
    $person = Person::create([
        'name' => 'Nobody In Particular', 'slug' => 'nobody', 'type' => Person::TYPE_OFFICER,
        'position' => 'Officer', 'is_active' => true, 'is_office_head' => true,
    ]);

    expect($person->fresh()->is_office_head)->toBeFalse();

    // Straight at the column, the way an import would.
    DB::table('people')->where('id', $person->id)->update(['is_office_head' => true]);
    $person->refresh();
    $person->save();

    expect($person->fresh()->is_office_head)->toBeFalse();
});

it('does not offer an adviser an office at all', function () {
    // For a while the Advisers form carried the office field and the headship
    // toggle, on the reasoning that "an adviser can never head an office" was
    // a rule about the university rather than about the website. The
    // university has since settled it twice over — advisers off Officers &
    // Administration, then off the office pages — so nothing on the site reads
    // an adviser's office, and a field that decides nothing is worse than no
    // field: somebody sets it, nothing happens, and they look for the fault.
    $form = file_get_contents(app_path('Filament/Resources/People/Schemas/PersonForm.php'));

    expect($form)->toContain('$attachesToOffice = $hasOffice && ! $isAdviser;')
        ->and($form)->toContain('if ($attachesToOffice) {')
        // And where the office section does appear, the headship toggle only
        // shows once there is an office to head — head of nothing is a state
        // the model refuses to store.
        ->and($form)->toContain("->visible(fn (Get \$get): bool => filled(\$get('office_page_id')))");
});

it('shows the office field to an officer and not to an adviser', function () {
    // Driven through the real forms rather than read off the source, because
    // what matters is what an editor is shown. The advisers losing the section
    // must not take it off the officers, who are exactly who it is for.
    $this->actingAs(personEditor());

    Livewire::test(CreateOfficer::class)->assertFormFieldExists('office_page_id');

    Livewire::test(CreateAdviser::class)->assertFormFieldDoesNotExist('office_page_id');
});

it('marks the office holder by rank rather than by a badge above their name', function () {
    // The green pill sat above the name and competed with it. Rank is a gold
    // cap along the top of the card — the mark this site already uses for it.
    $view = file_get_contents(resource_path('views/components/site/people-grid.blade.php'));
    $css = file_get_contents(base_path('resources/css/app.css'));

    expect($view)->toContain('staff-card--head')
        ->and($view)->not->toContain('staff-head-badge')
        ->and($css)->toContain('.staff-card--head::before')
        ->and($css)->not->toContain('.staff-head-badge');
});

it('draws these people the way the rest of the site draws people', function () {
    // Set beside the Board of Trustees page — arched portrait in a gold ring,
    // serif name, quiet role — a small round avatar and a green pill read as a
    // different and much cheaper website.
    $css = file_get_contents(base_path('resources/css/app.css'));

    // The arch, and the ring around it, as on the roster cards.
    expect($css)->toContain('.staff-portrait')
        ->and($css)->toContain('border-radius: var(--r-pill) var(--r-pill) var(--r-md) var(--r-md);')
        ->and($css)->toContain('0 0 0 4px color-mix(in srgb, var(--gold) 15%, transparent)')
        ->and($css)->not->toContain('.staff-avatar');

    // And the contact icons sit at the foot of every card in a row, whatever
    // the length of the names above them.
    expect($css)->toContain('.staff-body .pcard-contacts { margin-top: auto;');
});
