<?php

use App\Models\Alumnus;
use App\Models\Department;
use App\Models\Person;
use App\Models\Stat;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;

uses(RefreshDatabase::class);

/*
 * The statistics band moves from a fallback written in code into Stat rows
 * the panel can edit. The day it runs, the band must look exactly as it did:
 * same figures, same icons, same order, counts still live.
 */
function runPlinthMigration(): void
{
    (require database_path('migrations/2026_11_19_000003_the_plinth_figures_live_in_the_panel.php'))->up();
}

function aSiteWithSomethingToCount(): void
{
    Department::create(['name' => 'Computer Science & Engineering', 'slug' => 'cse', 'is_active' => true]);
    Person::create(['name' => 'Teacher One', 'slug' => 'teacher-one', 'type' => Person::TYPE_FACULTY, 'position' => 'Lecturer', 'is_active' => true]);
    Alumnus::create(['name' => 'Graduate One', 'slug' => 'graduate-one', 'is_active' => true]);
}

it('writes the band the fallback drew, as rows the panel can edit', function () {
    aSiteWithSomethingToCount();

    runPlinthMigration();

    $rows = Stat::orderBy('sort_order')->get();

    expect($rows->pluck('label')->all())->toBe(['Founded', 'Departments', 'Students', 'Faculty Members', 'Graduates'])
        ->and($rows->pluck('icon')->all())->toBe(['flag', 'building-library', 'users', 'academic-cap', 'user-group'])
        ->and($rows->firstWhere('label', 'Founded')->value)->toBe('2015')
        // A year does not count up, or it prints "2,015".
        ->and($rows->firstWhere('label', 'Founded')->animate)->toBeFalse()
        ->and($rows->firstWhere('label', 'Departments')->source)->toBe('departments')
        ->and($rows->firstWhere('label', 'Faculty Members')->source)->toBe('faculty')
        ->and($rows->firstWhere('label', 'Graduates')->source)->toBe('alumni');
});

it('shows the same four figures afterwards, and no student number', function () {
    aSiteWithSomethingToCount();

    runPlinthMigration();

    $html = $this->get('/')->assertOk()->getContent();

    expect($html)->toContain('<div class="t">Founded</div>')
        ->and($html)->toContain('<div class="t">Departments</div>')
        ->and($html)->toContain('<div class="t">Faculty Members</div>')
        ->and($html)->toContain('<div class="t">Graduates</div>')
        ->and($html)->toContain('style="--cols:4"')
        // The Students row waits, switched off, for a figure nobody has given.
        ->and($html)->not->toContain('<div class="t">Students</div>');

    expect(Stat::where('label', 'Students')->first())
        ->is_active->toBeFalse()
        ->value->toBeNull();
});

it('keeps the counts live once they are rows', function () {
    aSiteWithSomethingToCount();
    runPlinthMigration();

    Department::create(['name' => 'English', 'slug' => 'english', 'is_active' => true]);

    expect(Stat::where('label', 'Departments')->first()->resolvedValue())->toBe(2);
});

it('starts a count of nothing hidden, as the fallback left it out', function () {
    Department::create(['name' => 'Computer Science & Engineering', 'slug' => 'cse', 'is_active' => true]);

    runPlinthMigration();

    expect(Stat::where('label', 'Faculty Members')->first()->is_active)->toBeFalse()
        ->and(Stat::where('label', 'Graduates')->first()->is_active)->toBeFalse();
});

it('leaves a band somebody already set up in the panel alone', function () {
    aSiteWithSomethingToCount();
    Stat::create(['label' => 'Regular Students', 'value' => 1850, 'is_active' => true, 'sort_order' => 1]);

    runPlinthMigration();

    expect(Stat::pluck('label')->all())->toBe(['Regular Students']);
});

it('writes nothing on an install with nothing to count', function () {
    runPlinthMigration();

    expect(Stat::count())->toBe(0);
});

it('clears the cached band so the rows show without waiting', function () {
    aSiteWithSomethingToCount();
    Cache::forever('stats.active', collect());

    runPlinthMigration();

    expect(Cache::has('stats.active'))->toBeFalse();
});
