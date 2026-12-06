<?php

use App\Filament\Resources\FacultyMembers\Pages\CreateFacultyMember;
use App\Filament\Support\MoveToList;
use App\Models\Page;
use App\Models\Person;
use App\Models\User;
use App\Rules\WebAddressIsFree;
use Database\Seeders\RolesAndPermissionsSeeder;
use Filament\Facades\Filament;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;

uses(RefreshDatabase::class);

/**
 * Adding somebody whose name had been used before returned a 500.
 *
 * people.slug carries a plain unique index, which counts soft-deleted rows.
 * The form's check had been narrowed to live rows alone, on the reasoning
 * that a deletion should hand the address back. The reasoning was fine and
 * the database did not agree: the form approved the address, the insert
 * refused it, and a refused insert is a 500 rather than a message. Three
 * editors hit it on three different people — maraj-miah, marj-miah,
 * md-riazuddin — on three different days, and none of them could say which
 * field had caused it, because nothing on screen named one.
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
});

function deletedLecturer(string $name = 'Maraj Miah', string $slug = 'maraj-miah'): Person
{
    $person = Person::create([
        'type' => Person::TYPE_FACULTY,
        'name' => $name,
        'slug' => $slug,
        'position' => 'Lecturer',
        'is_active' => true,
    ]);

    $person->delete();

    return $person;
}

it('still holds the address in the database after it is deleted', function () {
    // This is the fact the form has to agree with. While it is true, anything
    // looser in the form is a 500 waiting for an editor.
    deletedLecturer();

    expect(fn () => Person::create([
        'type' => Person::TYPE_FACULTY,
        'name' => 'Maraj Miah',
        'slug' => 'maraj-miah',
        'position' => 'Lecturer',
        'is_active' => true,
    ]))->toThrow(UniqueConstraintViolationException::class);
});

it('says so on the form instead of letting the insert fail', function () {
    deletedLecturer();

    Livewire::actingAs($this->editor)
        ->test(CreateFacultyMember::class)
        ->fillForm([
            'name' => 'Maraj Miah',
            'slug' => 'maraj-miah',
            'position' => 'Lecturer',
        ])
        ->call('create')
        ->assertHasFormErrors(['slug']);

    expect(Person::where('slug', 'maraj-miah')->count())->toBe(0);
});

it('lets the next person through when the address is free', function () {
    // The half a stricter rule could easily have broken.
    Livewire::actingAs($this->editor)
        ->test(CreateFacultyMember::class)
        ->fillForm([
            'name' => 'Md. Riazuddin',
            'slug' => 'md-riazuddin',
            'position' => 'Lecturer',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(Person::where('slug', 'md-riazuddin')->exists())->toBeTrue();
});

it('names the deleted person, where they are, and what to do', function () {
    // "The slug has already been taken", about somebody nowhere in the list,
    // with nothing offered to do about it, is what sent three editors looking
    // for a bug in the panel.
    $deleted = deletedLecturer();

    $rule = new WebAddressIsFree(Person::class, 'Faculty Members');
    $message = $rule->explain($deleted, 'maraj-miah');

    expect($message)->toContain('Maraj Miah')
        ->and($message)->toContain('Faculty Members')
        ->and($message)->toContain('Deleted')
        ->and($message)->toContain('Restore')
        // An editor who wants the address rather than the person needs the
        // other door named too.
        ->and($message)->toContain('maraj-miah-2')
        // And no pronoun for the person. One sentence serves a lecturer and a
        // page alike, and "bring it back" about a lecturer reads as though the
        // university had misplaced a filing cabinet.
        ->and($message)->not->toContain('bring it back')
        ->and($message)->not->toContain('its row');
});

it('says something different when the clash is somebody still in the list', function () {
    $live = Person::create([
        'type' => Person::TYPE_FACULTY,
        'name' => 'Maraj Miah',
        'slug' => 'maraj-miah',
        'position' => 'Lecturer',
        'is_active' => true,
    ]);

    $message = (new WebAddressIsFree(Person::class, 'Faculty Members'))->explain($live, 'maraj-miah');

    expect($message)->toContain('Maraj Miah')
        ->and($message)->toContain('Faculty Members')
        // Nothing to restore: they are not deleted, so saying so would send an
        // editor to a filter with nothing behind it.
        ->and($message)->not->toContain('Restore')
        ->and($message)->not->toContain('deleted');
});

it('sends an editor to the list the blocking record is actually in', function () {
    // A faculty member can be blocked by a trustee. Naming the form they are
    // standing in would send them to the wrong screen.
    $trustee = Person::create([
        'type' => Person::TYPE_TRUSTEE,
        'name' => 'A. K. Azad',
        'slug' => 'ak-azad',
        'position' => 'Member',
        'is_active' => true,
    ]);

    $rule = new WebAddressIsFree(
        Person::class,
        fn (Person $clash): string => MoveToList::listName($clash->type),
    );

    expect($rule->explain($trustee, 'ak-azad'))->toContain('Board of Trustees');
});

it('ignores the record being edited, so saving an unchanged address still works', function () {
    $person = Person::create([
        'type' => Person::TYPE_FACULTY,
        'name' => 'Maraj Miah',
        'slug' => 'maraj-miah',
        'position' => 'Lecturer',
        'is_active' => true,
    ]);

    expect((new WebAddressIsFree(Person::class, 'Faculty Members', $person))->clashFor('maraj-miah'))
        ->toBeNull();
});

it('guards the other eleven address fields the same way', function () {
    // Pages, news, notices and the rest all carry the same unique index, and
    // several of them soft-delete too. The rule is one class so that fixing it
    // once fixed all of them.
    $page = Page::create([
        'title' => 'About Us',
        'slug' => 'about-us',
        'menu_group' => Page::GROUP_ABOUT,
        'is_published' => true,
    ]);

    $message = (new WebAddressIsFree(Page::class, 'Pages'))->explain($page, 'about-us');

    expect($message)->toContain('About Us')
        ->and($message)->toContain('Pages');

    foreach ([
        'News/Schemas/NewsForm',
        'Notices/Schemas/NoticeForm',
        'Pages/Schemas/PageForm',
        'Departments/Schemas/DepartmentForm',
        'Programs/Schemas/ProgramForm',
        'Events/Schemas/EventForm',
        'Faculties/Schemas/FacultyForm',
        'Research/Schemas/ResearchForm',
        'Alumni/Schemas/AlumnusForm',
        'GalleryAlbums/Schemas/GalleryAlbumForm',
        'Downloads/Schemas/DownloadForm',
    ] as $form) {
        $source = file_get_contents(app_path("Filament/Resources/{$form}.php"));

        expect($source)->toContain('WebAddressIsFree::rulesFor')
            ->and($source)->not->toContain('->unique(ignoreRecord: true)');
    }
});

it('warns under the box while they are still typing the name', function () {
    // Validation only speaks when Create is pressed — on a person, after
    // eleven sections of work. The address is filled in from the name, and
    // the name is the first thing anybody types, so the clash is knowable at
    // once and is said at once.
    deletedLecturer();

    $notice = WebAddressIsFree::noticeFor(
        Person::class,
        fn (Person $clash): string => MoveToList::listName($clash->type),
        'Auto-filled from the name.',
    );

    expect($notice('maraj-miah', null))->toContain('Maraj Miah')
        ->and($notice('maraj-miah', null))->toContain('Restore')
        // A free address gets the ordinary advice back, not an empty box.
        ->and($notice('somebody-else', null))->toBe('Auto-filled from the name.')
        ->and($notice(null, null))->toBe('Auto-filled from the name.');
});

it('puts a red word beside the label for somebody who does not read the grey line', function () {
    deletedLecturer();

    $hint = WebAddressIsFree::hintFor(Person::class);

    expect($hint('maraj-miah', null))->toBe('Already in use')
        ->and($hint('somebody-else', null))->toBeNull()
        ->and($hint(null, null))->toBeNull();
});

it('says nothing while editing the record that holds the address itself', function () {
    // Opening somebody and pressing Save must not warn about themselves.
    $person = Person::create([
        'type' => Person::TYPE_FACULTY,
        'name' => 'Maraj Miah',
        'slug' => 'maraj-miah',
        'position' => 'Lecturer',
        'is_active' => true,
    ]);

    $notice = WebAddressIsFree::noticeFor(Person::class, 'Faculty Members', 'The usual advice.');

    expect($notice('maraj-miah', $person))->toBe('The usual advice.')
        ->and(WebAddressIsFree::hintFor(Person::class)('maraj-miah', $person))->toBeNull();
});

it('calls the field a web address rather than a slug', function () {
    // "Slug" is a word from the trade. Nobody in a university office has met
    // it — and every message about it talks about a web address, so the label
    // had better say the same thing.
    $forms = [
        'People/Schemas/PersonForm',
        'News/Schemas/NewsForm',
        'Notices/Schemas/NoticeForm',
        'Pages/Schemas/PageForm',
        'Departments/Schemas/DepartmentForm',
        'Programs/Schemas/ProgramForm',
        'Events/Schemas/EventForm',
        'Faculties/Schemas/FacultyForm',
        'Research/Schemas/ResearchForm',
        'Alumni/Schemas/AlumnusForm',
        'GalleryAlbums/Schemas/GalleryAlbumForm',
        'Downloads/Schemas/DownloadForm',
    ];

    foreach ($forms as $form) {
        $source = file_get_contents(app_path("Filament/Resources/{$form}.php"));

        expect($source)->toContain("->label('Web address')")
            // And warned about before Create is pressed, not only after.
            ->and($source)->toContain('WebAddressIsFree::noticeFor')
            ->and($source)->toContain('WebAddressIsFree::hintFor');
    }
});
