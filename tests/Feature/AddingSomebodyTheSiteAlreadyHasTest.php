<?php

use App\Filament\Resources\Syndicate\Pages\CreateSyndicateMember;
use App\Filament\Resources\Syndicate\Pages\EditSyndicateMember;
use App\Models\Person;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;

uses(RefreshDatabase::class);

/**
 * Adding the Vice-Chancellor to the Syndicate.
 *
 * Most of the Syndicate and most of the Academic Council are people this
 * site already holds — the Vice-Chancellor, the Treasurer, the Registrar,
 * the deans, the heads of department. The form asked "is this somebody we
 * already have?" fourth, under the name, the web address and the post, so
 * the common case was the buried one and the screen that opened said
 * "describe a human being from scratch".
 *
 * These tests drive the real form through Livewire rather than reading the
 * source file for strings. That distinction is the point of them: the last
 * attempt at this shipped a form that filled in the name and left the web
 * address empty and required, and the tests passed, because a test that
 * greps the source cannot notice that setting a field does not fire that
 * field's own hooks. Nothing below would pass against that version.
 */
beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    $this->editor = User::create([
        'name' => 'An editor',
        'email' => 'editor@npiub.edu.bd',
        'password' => Hash::make('secret'),
        'is_active' => true,
    ]);
    $this->editor->assignRole('admin');

    Filament::setCurrentPanel('admin');

    $this->vc = Person::create([
        'type' => Person::TYPE_LEADERSHIP,
        'name' => 'Prof. Dr. Md. Forhad Hossain',
        'slug' => 'dr-md-forhad-hossain',
        'position' => 'Vice-Chancellor',
        'is_active' => true,
    ]);
});

it('fills in the name when the Vice-Chancellor is chosen', function () {
    Livewire::actingAs($this->editor)
        ->test(CreateSyndicateMember::class)
        ->fillForm(['same_person_id' => $this->vc->id])
        ->assertFormSet(['name' => 'Prof. Dr. Md. Forhad Hossain']);
});

it('fills in the web address too, which is the half that was missing', function () {
    // The whole of the previous bug. The name is written by $set, and $set
    // does not fire the name field's own hook — which is where the address
    // is built. So it stayed empty, and it is required.
    Livewire::actingAs($this->editor)
        ->test(CreateSyndicateMember::class)
        ->fillForm(['same_person_id' => $this->vc->id])
        ->assertFormSet(['slug' => 'prof-dr-md-forhad-hossain-syndicate']);
});

it('saves with nothing typed but the post', function () {
    Livewire::actingAs($this->editor)
        ->test(CreateSyndicateMember::class)
        ->fillForm(['same_person_id' => $this->vc->id])
        ->fillForm(['position' => 'Chairman'])
        ->call('create')
        ->assertHasNoFormErrors();

    $seat = Person::query()->where('type', Person::TYPE_SYNDICATE)->firstOrFail();

    expect($seat->same_person_id)->toBe($this->vc->id)
        ->and($seat->name)->toBe('Prof. Dr. Md. Forhad Hossain')
        ->and($seat->position)->toBe('Chairman')
        // One profile, both posts, whichever list a visitor arrives from.
        ->and($seat->profileUrl())->toBe($this->vc->profileUrl())
        ->and($seat->posts()->pluck('position')->all())->toBe(['Vice-Chancellor', 'Chairman']);
});

it('stops asking for what the other record already holds', function () {
    // A linked record owns its post and nothing else: the photograph, the
    // degrees, the publications and the biography all come from the record
    // it points at. Asking again gets them typed twice, or left blank while
    // the admin wonders which copy the site will use.
    $form = Livewire::actingAs($this->editor)
        ->test(CreateSyndicateMember::class)
        ->fillForm(['same_person_id' => $this->vc->id]);

    $form->assertFormFieldHidden('biography')
        ->assertFormFieldHidden('photo')
        ->assertFormFieldHidden('designation')
        // And what it does own is still there to write.
        ->assertFormFieldVisible('position')
        ->assertFormFieldVisible('name');
});

it('gives the whole form back to somebody the site does not have', function () {
    // An external member — a principal from another college, a UGC nominee —
    // leaves the box blank, and nothing has been taken away from them.
    $form = Livewire::actingAs($this->editor)
        ->test(CreateSyndicateMember::class);

    $form->assertFormFieldVisible('biography')
        ->assertFormFieldVisible('photo')
        ->assertFormFieldVisible('position');
});

it('still adds a person nobody has entered before', function () {
    Livewire::actingAs($this->editor)
        ->test(CreateSyndicateMember::class)
        ->fillForm([
            'name' => 'Professor Dr. Mohammad Almujaddid Alfesani',
            'slug' => 'mohammad-almujaddid-alfesani',
            'position' => 'Member',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $added = Person::query()->where('slug', 'mohammad-almujaddid-alfesani')->firstOrFail();

    expect($added->same_person_id)->toBeNull()
        ->and($added->type)->toBe(Person::TYPE_SYNDICATE);
});

it('asks the question first, not fourth', function () {
    // Order is the whole change, so it is worth an assertion — and this one
    // is deliberately a source-order check rather than a rendered-order one.
    // Filament builds this schema as a plain PHP array and renders it in the
    // order it was built, so where the field sits in the file is where it
    // sits on the screen. Reaching into the built schema to prove the same
    // thing would lean on internals that move between versions.
    $form = file_get_contents(app_path('Filament/Resources/People/Schemas/PersonForm.php'));

    $question = strpos($form, "Select::make('same_person_id')");
    $name = strpos($form, "TextInput::make('name')");

    expect($question)->not->toBeFalse()
        ->and($name)->not->toBeFalse()
        ->and($question)->toBeLessThan($name);

    // And only once — the old copy, four fields down, is gone rather than
    // duplicated.
    expect(substr_count($form, "Select::make('same_person_id')"))->toBe(1);
});

it('says in writing what happens in each of the three cases', function () {
    // Chosen, not chosen, and searched-but-nothing-found. The owner asked for
    // all three to be stated rather than left to be inferred, and the third
    // one especially: Filament's own default for an empty search is a bare
    // "No options", which reads like a broken page rather than an answer.
    $form = file_get_contents(app_path('Filament/Resources/People/Schemas/PersonForm.php'));

    expect($form)->toContain('Nobody on the site matches that name.')
        ->and($form)->toContain('No — add them as a new person')
        ->and($form)->toContain('This will be a <strong>new person</strong>');

    // And the chosen case names the person and the address it has just built,
    // rather than changing them silently.
    Livewire::actingAs($this->editor)
        ->test(CreateSyndicateMember::class)
        ->fillForm(['same_person_id' => $this->vc->id])
        ->assertSee('Prof. Dr. Md. Forhad Hossain')
        ->assertSee('prof-dr-md-forhad-hossain-syndicate');
});

it('does not rewrite a name somebody has corrected by hand', function () {
    // On create only. Re-linking an existing record must leave its name
    // alone — an admin who has fixed a spelling should not lose it by
    // touching the link.
    $seat = Person::create([
        'type' => Person::TYPE_SYNDICATE,
        'name' => 'A name corrected by hand',
        'slug' => 'a-name-corrected-by-hand',
        'position' => 'Member',
        'is_active' => true,
    ]);

    Livewire::actingAs($this->editor)
        // getRouteKey(), not getKey(): Person routes by slug, so an id here
        // resolves to nothing and the page throws before the form is built.
        ->test(EditSyndicateMember::class, ['record' => $seat->getRouteKey()])
        ->fillForm(['same_person_id' => $this->vc->id])
        ->assertFormSet(['name' => 'A name corrected by hand']);
});
