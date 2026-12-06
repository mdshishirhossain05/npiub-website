<?php

use App\Models\Department;
use App\Models\Faculty;
use App\Models\Person;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

// The Dean's message belongs to the faculty and is written on the faculty's own
// form, but it appears on every department page beneath that faculty. So a
// department editor saw a block on their page with no field behind it anywhere
// in their form — and nothing they could do to take it down. Clearing it was
// not an option either: that would remove it from every other department under
// the same faculty as well.

function departmentUnderADeanWithAMessage(array $attributes = []): Department
{
    $dean = Person::create([
        'type' => Person::TYPE_FACULTY,
        'name' => 'Prof. Dr. Nusrat Jahan',
        'slug' => 'nusrat-jahan',
        'position' => 'Professor',
        'is_active' => true,
    ]);

    $faculty = Faculty::create([
        'name' => 'Faculty of Engineering',
        'slug' => 'engineering',
        'dean_person_id' => $dean->id,
        'dean_message' => '<p>Engineering is how a country builds itself.</p>',
        'is_active' => true,
    ]);

    return Department::create(array_merge([
        'name' => 'Computer Science & Engineering',
        'slug' => 'cse',
        'faculty_id' => $faculty->id,
        'is_active' => true,
    ], $attributes));
}

it('shows the Dean’s message on a department page by default', function () {
    // What every department page does today. A new switch must not quietly
    // change what the site already shows.
    $department = departmentUnderADeanWithAMessage();

    $this->get('/departments/'.$department->slug)
        ->assertOk()
        ->assertSee('Message from the Dean')
        ->assertSee('Engineering is how a country builds itself.', false);
});

it('lets a department take the Dean’s message off its own page', function () {
    $department = departmentUnderADeanWithAMessage(['show_dean_message' => false]);

    $this->get('/departments/'.$department->slug)
        ->assertOk()
        ->assertDontSee('Message from the Dean')
        ->assertDontSee('Engineering is how a country builds itself.', false);
});

it('leaves the Dean’s own profile alone', function () {
    // The switch is the department's decision about its own page. The same
    // message on the Dean's profile is not the department's to remove.
    departmentUnderADeanWithAMessage(['show_dean_message' => false]);

    $this->get('/faculties/nusrat-jahan')
        ->assertOk()
        ->assertSee('Engineering is how a country builds itself.', false);
});

it('leaves every other department under the same faculty showing it', function () {
    // Which is the whole reason for a switch rather than clearing the message:
    // the message is shared, and the decision is not.
    $hidden = departmentUnderADeanWithAMessage(['show_dean_message' => false]);

    $shown = Department::create([
        'name' => 'Electrical & Electronic Engineering',
        'slug' => 'eee',
        'faculty_id' => $hidden->faculty_id,
        'is_active' => true,
    ]);

    $this->get('/departments/'.$shown->slug)
        ->assertOk()
        ->assertSee('Message from the Dean');
});

it('offers the switch in the department form', function () {
    // A field the editor cannot find is the fault being fixed, so the form is
    // checked rather than assumed.
    $source = file_get_contents(base_path('app/Filament/Resources/Departments/Schemas/DepartmentForm.php'));

    expect($source)->toContain("Toggle::make('show_dean_message')");
});

it('puts the Dean above the Head of Department', function () {
    // Seniority, and the order the page already reads in: faculty, then
    // department, then programmes. The Dean speaks for the faculty this
    // department belongs to, so their message comes first.
    $department = departmentUnderADeanWithAMessage();

    $head = Person::create([
        'type' => Person::TYPE_FACULTY,
        'name' => 'Dr. Kamrul Hasan',
        'slug' => 'kamrul-hasan',
        'position' => 'Professor & Head',
        'is_active' => true,
    ]);

    $department->update([
        'head_person_id' => $head->id,
        'head_message' => '<p>Welcome to the department.</p>',
    ]);

    $html = $this->get('/departments/'.$department->slug)->assertOk()->getContent();

    expect(strpos($html, 'Message from the Dean'))
        ->toBeLessThan(strpos($html, 'Message from the Head'));
});
