<?php

use App\Models\Department;
use App\Models\Faculty;
use App\Models\Notice;
use App\Models\Program;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('keeps expired pins in the archive and highlights through the final day', function () {
    $expired = new Notice(['is_important' => true, 'pin_until' => today()->subDay()]);
    $current = new Notice(['is_important' => true, 'pin_until' => today()]);
    $legacy = new Notice(['is_important' => true]);
    expect($expired->isPinned())->toBeFalse()
        ->and($current->isPinned())->toBeTrue()
        ->and($legacy->isPinned())->toBeTrue();
});

it('links the former gallery address to the current index', function () {
    $this->get('/gallery')->assertRedirect('/galleries')->assertStatus(301);
});

it('finds a degree by its department code and renders fractional pathway credits', function () {
    $faculty = Faculty::create(['name' => 'Engineering', 'slug' => 'engineering', 'is_active' => true]);
    $department = Department::create(['name' => 'Computing', 'short_name' => 'CSE', 'slug' => 'computing', 'faculty_id' => $faculty->id, 'is_active' => true]);
    $program = Program::create([
        'name' => 'Computing degree', 'slug' => 'computing-degree', 'department_id' => $department->id,
        'level' => 'undergraduate', 'is_active' => true,
        'entry_routes' => [['qualification' => 'Example diploma', 'duration' => 'Seven semesters', 'credits' => '140.50']],
    ]);
    $this->get('/academics?q=CSE&level=undergraduate')->assertOk()->assertSee($program->name);
    $this->get('/academics?q=CSE&level=graduate')->assertOk()->assertSee('0 matching');
    $this->get(route('programs.show', $program))->assertOk()->assertSee('Example diploma')->assertSee('140.50');
});
