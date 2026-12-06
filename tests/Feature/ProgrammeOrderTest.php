<?php

use App\Models\Department;
use App\Models\Faculty;
use App\Models\Program;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * The migration itself, run again against the rows this test just made.
 *
 * Not `artisan migrate --path`: RefreshDatabase has already run every
 * migration, so the runner would record it as done and do nothing, and the
 * test would pass on an order nobody changed.
 */
function swapMbaAbove(): void
{
    (require base_path('database/migrations/2026_10_14_000002_the_masters_programme_is_listed_above_the_bachelors.php'))->up();
}

/**
 * MBA above BBA, in the navigation and on the page.
 *
 * Both were created in one pass by the seeder, which numbered them in the
 * order it listed them — bachelor's first because that is how it was typed,
 * not because anybody decided it. Everything that lists programmes sorts by
 * `priority`, so the one number moves the menu, the department page, the
 * academics index and the home page together.
 */
function orderedProgrammes(string $slug): array
{
    $faculty = Faculty::create(['name' => 'Faculty of Business', 'slug' => 'order-fac-'.$slug, 'is_active' => true]);

    $department = Department::create([
        'name' => 'Business Administration',
        'slug' => $slug,
        'faculty_id' => $faculty->id,
        'is_active' => true,
    ]);

    Program::create([
        'name' => 'Bachelor of Business Administration (BBA)', 'degree' => 'BBA',
        'slug' => 'order-bba-'.$slug, 'department_id' => $department->id,
        'level' => 'undergraduate', 'priority' => 1, 'is_active' => true,
    ]);
    Program::create([
        'name' => 'Master of Business Administration (MBA)', 'degree' => 'MBA',
        'slug' => 'order-mba-'.$slug, 'department_id' => $department->id,
        'level' => 'graduate', 'priority' => 2, 'is_active' => true,
    ]);

    swapMbaAbove();

    return $department->programs()->orderBy('priority')->pluck('degree')->all();
}

it('puts the master’s above the bachelor’s', function () {
    expect(orderedProgrammes('order-ba'))->toBe(['MBA', 'BBA']);
});

it('swaps the two numbers rather than renumbering the department', function () {
    // Whatever else sits between them keeps its place: assigning 1 and 2 would
    // rewrite a department's ordering around two rows that only needed to
    // trade with each other.
    $faculty = Faculty::create(['name' => 'Faculty of Business', 'slug' => 'order-fac-three', 'is_active' => true]);
    $department = Department::create([
        'name' => 'Business Administration', 'slug' => 'order-three',
        'faculty_id' => $faculty->id, 'is_active' => true,
    ]);

    foreach ([['BBA', 3], ['Diploma', 5], ['MBA', 7]] as [$short, $priority]) {
        Program::create([
            'name' => $short, 'degree' => $short, 'slug' => 'order-'.strtolower($short).'-three',
            'department_id' => $department->id, 'level' => 'undergraduate',
            'priority' => $priority, 'is_active' => true,
        ]);
    }

    swapMbaAbove();

    $priorities = $department->programs()->pluck('priority', 'degree');

    expect($priorities['MBA'])->toBe(3)
        ->and($priorities['BBA'])->toBe(7)
        // The one in between never moved.
        ->and($priorities['Diploma'])->toBe(5);
});

it('leaves a department that already has them the right way round', function () {
    $faculty = Faculty::create(['name' => 'Faculty of Business', 'slug' => 'order-fac-ok', 'is_active' => true]);
    $department = Department::create([
        'name' => 'Business Administration', 'slug' => 'order-ok',
        'faculty_id' => $faculty->id, 'is_active' => true,
    ]);

    Program::create(['name' => 'MBA', 'degree' => 'MBA', 'slug' => 'order-mba-ok', 'department_id' => $department->id, 'level' => 'graduate', 'priority' => 1, 'is_active' => true]);
    Program::create(['name' => 'BBA', 'degree' => 'BBA', 'slug' => 'order-bba-ok', 'department_id' => $department->id, 'level' => 'undergraduate', 'priority' => 4, 'is_active' => true]);

    swapMbaAbove();

    expect($department->programs()->pluck('priority', 'degree')['MBA'])->toBe(1);
});
