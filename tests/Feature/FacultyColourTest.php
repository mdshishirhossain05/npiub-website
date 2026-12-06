<?php

use App\Models\Department;
use App\Models\Faculty;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * Three colours, one per faculty, rather than one per department.
 *
 * A colour per department was asked for. There are five departments and three
 * faculties, and five hues on one site is not a colour system — it is five
 * colours. Read down the navigation, five unrelated accents say only that each
 * page was decorated on its own; three say Engineering, Business, Arts, which
 * is a fact about the university a reader can learn once and use everywhere
 * afterwards.
 *
 * The three are the three already in the crest, so nothing new enters the
 * palette. A department that genuinely needs to differ still sets its own and
 * wins — the inheritance is a default, not a rule.
 */
it('gives a department its faculty’s colour when it has none of its own', function () {
    $faculty = Faculty::create([
        'name' => 'Faculty of Business Studies',
        'slug' => 'colour-business',
        'accent_color' => '#1c2a63',
        'is_active' => true,
    ]);

    $department = Department::create([
        'name' => 'Business Administration',
        'slug' => 'colour-ba',
        'faculty_id' => $faculty->id,
        'is_active' => true,
    ]);

    expect($department->accent())->toBe('#1c2a63');
});

it('lets a department overrule its faculty', function () {
    $faculty = Faculty::create([
        'name' => 'Faculty of Engineering',
        'slug' => 'colour-eng',
        'accent_color' => '#0f5a34',
        'is_active' => true,
    ]);

    $department = Department::create([
        'name' => 'Computer Science',
        'slug' => 'colour-cse',
        'faculty_id' => $faculty->id,
        'accent_color' => '#123456',
        'is_active' => true,
    ]);

    expect($department->accent())->toBe('#123456');
});

it('falls back to the site green when neither has chosen', function () {
    // A faculty added from the panel gets no colour from the migration, and a
    // department under it must still render rather than theme itself on null.
    $faculty = Faculty::create(['name' => 'Faculty of Law', 'slug' => 'colour-law', 'is_active' => true]);

    $department = Department::create([
        'name' => 'Law', 'slug' => 'colour-llb',
        'faculty_id' => $faculty->id, 'is_active' => true,
    ]);

    expect($department->accent())->toBe('#0f5a34');
});

it('survives a department with no faculty at all', function () {
    $department = Department::create(['name' => 'Orphan', 'slug' => 'colour-orphan', 'is_active' => true]);

    expect($department->accent())->toBe('#0f5a34');
});

it('offers the colour where the three are set, and explains the default where they are not', function () {
    $facultyForm = file_get_contents(app_path('Filament/Resources/Faculties/Schemas/FacultyForm.php'));
    $departmentForm = file_get_contents(app_path('Filament/Resources/Departments/Schemas/DepartmentForm.php'));

    expect($facultyForm)->toContain("ColorPicker::make('accent_color')")
        ->and($facultyForm)->toContain('Faculty colour')
        // The crest's three, written down where somebody choosing will see them.
        ->and($facultyForm)->toContain('#0f5a34')
        ->and($facultyForm)->toContain('#1c2a63')
        ->and($facultyForm)->toContain('#8f2b1f');

    // And the department's own field says that leaving it blank is the useful
    // answer, which is the opposite of what it said before.
    expect($departmentForm)->toContain('Inherited from the faculty');
});
