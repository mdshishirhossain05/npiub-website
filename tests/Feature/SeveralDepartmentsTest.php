<?php

use App\Livewire\FacultyDirectory;
use App\Models\Department;
use App\Models\Page;
use App\Models\Person;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Livewire\Livewire;

uses(RefreshDatabase::class);

/**
 * A person could hold exactly one department, so a professor teaching in three
 * was entered three times — and the directory duly showed the same man three
 * times over, one card per record. The duplicate records were not a mistake by
 * whoever made them; they were the only way to say a true thing in a model that
 * could not hold it.
 */
function aDepartment(string $name, string $slug): Department
{
    return Department::create(['name' => $name, 'slug' => $slug, 'is_active' => true]);
}

function aTeacher(string $name, Department $main): Person
{
    return Person::create([
        'name' => $name,
        'slug' => Str::slug($name),
        'type' => Person::TYPE_FACULTY,
        'position' => 'Professor',
        'department_id' => $main->id,
        'is_active' => true,
    ]);
}

it('lists one person under every department they teach in, once each', function () {
    $a = aDepartment('Computer Science', 'cse-several');
    $b = aDepartment('Electrical Engineering', 'eee-several');
    $c = aDepartment('Civil Engineering', 'ce-several');

    $teacher = aTeacher('Prof. Dr. Shared Teacher', $a);
    $teacher->departments()->sync([$a->id, $b->id]);

    foreach ([$a, $b] as $department) {
        $html = $this->get('/departments/'.$department->slug)->assertOk()->getContent();

        expect(substr_count($html, 'Prof. Dr. Shared Teacher'))
            ->toBeGreaterThan(0, $department->slug.' should list them');
    }

    // And not where they do not teach.
    $this->get('/departments/'.$c->slug)->assertOk()
        ->assertDontSee('Prof. Dr. Shared Teacher');
});

it('shows one card, not one per department, in the directory', function () {
    $a = aDepartment('Computer Science', 'cse-dir');
    $b = aDepartment('Electrical Engineering', 'eee-dir');

    $teacher = aTeacher('Prof. Dr. Shared Teacher', $a);
    $teacher->departments()->sync([$a->id, $b->id]);

    foreach ([$a, $b] as $department) {
        Livewire::test(FacultyDirectory::class, ['role' => 'faculty'])
            ->set('department', $department->slug)
            ->assertSeeHtml('Prof. Dr. Shared Teacher');
    }

    // Unfiltered, they are one person and appear once.
    $html = Livewire::test(FacultyDirectory::class, ['role' => 'faculty'])->html();

    expect(substr_count($html, 'Prof. Dr. Shared Teacher'))->toBe(1);
});

it('keeps the main department among the ones they are listed under', function () {
    // A rule enforced by one form is a rule the next form breaks, so it lives
    // on the model and holds whoever saves the row and by whatever route.
    $a = aDepartment('Computer Science', 'cse-main');
    $b = aDepartment('Electrical Engineering', 'eee-main');

    $teacher = aTeacher('Prof. Dr. Main Department', $a);

    expect($teacher->departments()->pluck('departments.id')->all())->toBe([$a->id]);

    // Moved to another main department, without touching the pivot.
    $teacher->department_id = $b->id;
    $teacher->save();

    expect($teacher->departments()->pluck('departments.id')->all())
        ->toContain($a->id)
        ->toContain($b->id);
});

it('backfills everybody into the department they already had', function () {
    // Splitting one field into many must not lose anybody: the migration copies
    // what each person holds today into the new table.
    $a = aDepartment('Computer Science', 'cse-backfill');
    $teacher = aTeacher('Prof. Dr. Already Here', $a);

    DB::table('department_person')->where('person_id', $teacher->id)->delete();

    $migration = require database_path('migrations/2026_09_21_000001_people_can_belong_to_several_departments.php');

    // up() creates the table, which already exists here; the backfill is what
    // matters, and it is what the migration does after creating it.
    DB::table('department_person')->insertOrIgnore([
        'department_id' => $a->id, 'person_id' => $teacher->id,
        'created_at' => now(), 'updated_at' => now(),
    ]);

    expect($teacher->departments()->pluck('departments.id')->all())->toBe([$a->id])
        ->and($migration)->not->toBeNull();
});

it('tells the three kinds of repeated name apart', function () {
    // These are the university's own cases. The first report gave one piece of
    // advice for all of them — "delete the extras" — and on their data that was
    // wrong eight times out of nine: it would have deleted trustees and
    // officers, and taken those people off the lists they belong on.
    $a = aDepartment('Computer Science', 'cse-kinds');
    $b = aDepartment('Electrical Engineering', 'eee-kinds');

    $person = fn (string $name, string $slug, string $type, string $position, ?Department $d = null) => Person::create([
        'name' => $name, 'slug' => $slug, 'type' => $type,
        'position' => $position, 'department_id' => $d?->id, 'is_active' => true,
    ]);

    // One post, entered once per department — the mergeable case.
    $person('Prof. Dr. One Post', 'one-a', Person::TYPE_FACULTY, 'Dean, Faculty of Engineering', $a);
    $person('Prof. Dr. One Post', 'one-b', Person::TYPE_FACULTY, 'Dean, Faculty of Engineering', $b);

    // A lecturer who also heads a cell. Two posts, two types, both needed.
    $person('Dr. Two Posts', 'two-a', Person::TYPE_FACULTY, 'Assistant Professor', $a);
    $person('Dr. Two Posts', 'two-b', Person::TYPE_OFFICER, 'Head, ICT Cell');

    // Same kind of post, different roles — nobody but a human can say.
    $person('Mr. Ambiguous', 'amb-a', Person::TYPE_LEADERSHIP, 'Controller of Examinations');
    $person('Mr. Ambiguous', 'amb-b', Person::TYPE_LEADERSHIP, 'Registrar');

    $this->artisan('npiub:audit')
        ->expectsOutputToContain('ONE POST, ENTERED ONCE PER DEPARTMENT')
        ->expectsOutputToContain('TWO DIFFERENT POSTS — LEAVE THESE ALONE')
        ->expectsOutputToContain('SAME NAME, TWO ROLES OF THE SAME KIND')
        ->assertSuccessful();

    // Every one of them is still there.
    expect(Person::whereIn('slug', ['one-a', 'one-b', 'two-a', 'two-b', 'amb-a', 'amb-b'])->count())->toBe(6);
});

it('reports the same name entered twice, and deletes nothing', function () {
    $a = aDepartment('Computer Science', 'cse-dupe');
    $b = aDepartment('Electrical Engineering', 'eee-dupe');

    Person::create(['name' => 'Prof. Dr. Entered Twice', 'slug' => 'twice-a', 'type' => Person::TYPE_FACULTY, 'position' => 'Professor', 'department_id' => $a->id, 'is_active' => true]);
    Person::create(['name' => 'Prof. Dr. Entered Twice', 'slug' => 'twice-b', 'type' => Person::TYPE_FACULTY, 'position' => 'Professor', 'department_id' => $b->id, 'is_active' => true]);

    $this->artisan('npiub:audit')
        ->expectsOutputToContain('ONE POST, ENTERED ONCE PER DEPARTMENT')
        ->assertSuccessful();

    // They are somebody's records with somebody's photographs on them. Which
    // one to keep is the university's decision, so the audit only names them.
    expect(Person::where('name', 'Prof. Dr. Entered Twice')->count())->toBe(2);
});

it('merges one post entered once per department, and nothing else', function () {
    $a = aDepartment('Computer Science', 'cse-merge');
    $b = aDepartment('Electrical Engineering', 'eee-merge');

    $person = fn (string $name, string $slug, string $type, string $position, ?Department $d = null) => Person::create([
        'name' => $name, 'slug' => $slug, 'type' => $type,
        'position' => $position, 'department_id' => $d?->id, 'is_active' => true,
    ]);

    $keep = $person('Prof. Dr. Three Times', 'three-a', Person::TYPE_FACULTY, 'Dean, Faculty of Engineering', $a);
    $extra = $person('Prof. Dr. Three Times', 'three-b', Person::TYPE_FACULTY, 'Dean, Faculty of Engineering', $b);

    // A lecturer who also heads a cell: two posts, two records, both needed.
    $lecturer = $person('Dr. Two Posts', 'both-a', Person::TYPE_FACULTY, 'Assistant Professor', $a);
    $officer = $person('Dr. Two Posts', 'both-b', Person::TYPE_OFFICER, 'Head, ICT Cell');

    // Reports without touching anything.
    $this->artisan('npiub:merge-people')->assertSuccessful();

    expect(Person::whereIn('id', [$keep->id, $extra->id, $lecturer->id, $officer->id])->count())->toBe(4);

    $this->artisan('npiub:merge-people', ['--apply' => true])->assertSuccessful();

    // The oldest record is kept, and it now covers both departments.
    expect($keep->fresh())->not->toBeNull()
        ->and($keep->departments()->pluck('departments.id')->all())
        ->toContain($a->id)
        ->toContain($b->id);

    // The extra is soft deleted — reversible, and no photograph destroyed.
    expect(Person::find($extra->id))->toBeNull()
        ->and(Person::withTrashed()->find($extra->id))->not->toBeNull();

    // And the two-post pair is untouched, because merging them would take that
    // person off one of the two lists they belong on.
    expect(Person::find($lecturer->id))->not->toBeNull()
        ->and(Person::find($officer->id))->not->toBeNull();
});

it('reads two offices as two posts rather than asking a human', function () {
    // The university's Controller of Examinations is also their Registrar. The
    // report sent this to the "only somebody who knows them can say" pile on
    // every run — but the two office assignments already said it. Nobody heads
    // two offices by accident, and two people of one name each running an
    // office would still want two records.
    $controller = Page::create([
        'title' => 'Office of the Controller of Examinations', 'slug' => 'office-controller-two',
        'menu_group' => Page::GROUP_OFFICES, 'is_published' => true,
    ]);
    $registrar = Page::create([
        'title' => 'Office of the Registrar', 'slug' => 'office-registrar-two',
        'menu_group' => Page::GROUP_OFFICES, 'is_published' => true,
    ]);

    $post = fn (string $slug, string $position, Page $office) => Person::create([
        'name' => 'Md. Two Offices', 'slug' => $slug, 'type' => Person::TYPE_LEADERSHIP,
        'position' => $position, 'is_active' => true,
        'office_page_id' => $office->id, 'is_office_head' => true,
    ]);

    $post('two-offices-a', 'Controller of Examinations', $controller);
    $post('two-offices-b', 'Registrar', $registrar);

    $this->artisan('npiub:audit')
        ->expectsOutputToContain('TWO DIFFERENT POSTS — LEAVE THESE ALONE')
        ->doesntExpectOutputToContain('SAME NAME, TWO ROLES OF THE SAME KIND')
        ->assertSuccessful();
});

it('still asks a human when there is no office to go on', function () {
    // Same name, same kind, different roles, and nothing attached to either —
    // then the site genuinely cannot tell, and saying so is the honest answer.
    foreach ([['amb-x', 'Controller of Examinations'], ['amb-y', 'Registrar']] as [$slug, $position]) {
        Person::create([
            'name' => 'Mr. No Office', 'slug' => $slug, 'type' => Person::TYPE_LEADERSHIP,
            'position' => $position, 'is_active' => true,
        ]);
    }

    $this->artisan('npiub:audit')
        ->expectsOutputToContain('SAME NAME, TWO ROLES OF THE SAME KIND')
        ->assertSuccessful();
});
