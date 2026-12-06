<?php

use App\Models\Department;
use App\Models\Faculty;
use App\Models\Menu;
use App\Models\MenuItem;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function academicMenuLabels(): array
{
    $menu = Menu::firstOrCreate(['location' => 'primary'], ['name' => 'Primary']);

    $top = MenuItem::create([
        'menu_id' => $menu->id, 'type' => MenuItem::TYPE_LINK,
        'label' => 'Academic', 'url' => '/academics', 'sort_order' => 0, 'is_active' => true,
    ]);

    MenuItem::create([
        'menu_id' => $menu->id, 'parent_id' => $top->id, 'type' => MenuItem::TYPE_ACADEMIC,
        'sort_order' => 0, 'is_active' => true,
    ]);

    $academic = collect(MenuItem::tree('primary'))->firstWhere('label', 'Academic');

    return collect($academic['items'] ?? [])->pluck('label')->filter()->all();
}

it('names a department as a department in the menu', function () {
    $faculty = Faculty::create(['name' => 'Faculty of Engineering', 'slug' => 'eng-menu', 'is_active' => true]);

    Department::create([
        'name' => 'Civil Engineering', 'slug' => 'civil-menu',
        'faculty_id' => $faculty->id, 'is_active' => true,
    ]);

    expect(academicMenuLabels())->toContain('Department of Civil Engineering');
});

it('does not say it twice where the university already did', function () {
    // A department the university named "Department of Pharmacy" must not
    // become "Department of Department of Pharmacy".
    $faculty = Faculty::create(['name' => 'Faculty of Science', 'slug' => 'sci-menu', 'is_active' => true]);

    Department::create([
        'name' => 'Department of Pharmacy', 'slug' => 'pharmacy-menu',
        'faculty_id' => $faculty->id, 'is_active' => true,
    ]);

    $labels = academicMenuLabels();

    expect($labels)->toContain('Department of Pharmacy')
        ->and($labels)->not->toContain('Department of Department of Pharmacy');
});

it('leaves the department’s own name as the university typed it', function () {
    // The prefix is how a menu names a department, not a rename: the heading on
    // the page, the card on the home page and the tab title all stay as typed.
    $faculty = Faculty::create(['name' => 'Faculty of Arts', 'slug' => 'arts-menu', 'is_active' => true]);

    $department = Department::create([
        'name' => 'English', 'slug' => 'english-menu',
        'faculty_id' => $faculty->id, 'is_active' => true,
    ]);

    expect($department->fresh()->name)->toBe('English');

    $this->get('/departments/english-menu')->assertOk()->assertSee('English');
});
