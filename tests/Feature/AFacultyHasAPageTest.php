<?php

use App\Models\Department;
use App\Models\Faculty;
use App\Models\Person;
use App\Models\Program;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;

uses(RefreshDatabase::class);

/**
 * A faculty could be given a summary, a vision, a mission and a cover
 * photograph from the admin panel — two of them in a rich editor — and not
 * one of those four reached a page on the site. There was no faculty page.
 *
 * Whoever wrote them was writing into a drawer, and had no way to find that
 * out: the field saved, the form said so, and nothing ever appeared.
 *
 * The page lives at /academics/{slug}, under the index that lists the
 * faculties, because /faculties/{slug} already belongs to a person's profile.
 */
function facultyWith(array $attributes = []): Faculty
{
    return Faculty::create(array_merge([
        'name' => 'Faculty of Engineering',
        'slug' => 'facx-engineering',
        'short_name' => 'Engineering',
        'priority' => 1,
        'is_active' => true,
    ], $attributes));
}

it('gives a faculty a page of its own', function () {
    $faculty = facultyWith();

    $this->get(route('faculty.show', $faculty->slug))
        ->assertOk()
        ->assertSee($faculty->name);
});

it('shows the vision and the mission somebody wrote into the panel', function () {
    $faculty = facultyWith([
        'vision' => '<p>To be a faculty whose graduates are sought for their judgement.</p>',
        'mission' => '<p>To teach engineering from first principles and from local conditions.</p>',
    ]);

    $html = $this->get(route('faculty.show', $faculty->slug))->getContent();

    expect($html)->toContain('sought for their judgement')
        ->and($html)->toContain('from first principles')
        ->and($html)->toContain('>Vision<')
        ->and($html)->toContain('>Mission<');
});

it('leaves the block out entirely when neither has been written', function () {
    // An empty heading over nothing is worse than no heading.
    $faculty = facultyWith();

    expect($this->get(route('faculty.show', $faculty->slug))->getContent())
        ->not->toContain('facx-aims');
});

it('lists the departments and their programmes, each one a link', function () {
    $faculty = facultyWith();

    $department = Department::create([
        'name' => 'Computer Science & Engineering',
        'slug' => 'facx-cse',
        'short_name' => 'CSE',
        'faculty_id' => $faculty->id,
        'is_active' => true,
    ]);

    $program = Program::create([
        'name' => 'Bachelor of Science in Computer Science & Engineering',
        'slug' => 'facx-bsc-cse',
        'department_id' => $department->id,
        'level' => Program::LEVEL_UNDERGRADUATE,
        'degree' => 'B.Sc. in CSE',
        'duration' => '4 years',
        'credit_hours' => 150,
        'is_active' => true,
    ]);

    $html = $this->get(route('faculty.show', $faculty->slug))->getContent();

    expect($html)->toContain('href="'.route('departments.show', $department->slug).'"')
        ->and($html)->toContain('href="'.route('programs.show', $program->slug).'"')
        // The same rows the Academics page uses, so the two pages read alike.
        ->and($html)->toContain('acad-dept')
        ->and($html)->toContain('Undergraduate · 4 years · 150 credits');
});

it('leaves out a department that is not active', function () {
    $faculty = facultyWith();

    Department::create([
        'name' => 'A Retired Department',
        'slug' => 'facx-retired',
        'faculty_id' => $faculty->id,
        'is_active' => false,
    ]);

    expect($this->get(route('faculty.show', $faculty->slug))->getContent())
        ->not->toContain('A Retired Department');
});

it('names the dean, where the faculty has one', function () {
    $dean = Person::create([
        'type' => Person::TYPE_FACULTY,
        'name' => 'Prof. Dr. A Dean',
        'slug' => 'facx-dean',
        'position' => 'Professor',
        'is_active' => true,
    ]);

    $faculty = facultyWith([
        'dean_person_id' => $dean->id,
        'dean_quote' => 'Rigorous in knowledge, generous in values.',
    ]);

    $html = $this->get(route('faculty.show', $faculty->slug))->getContent();

    expect($html)->toContain('Prof. Dr. A Dean')
        ->and($html)->toContain('Rigorous in knowledge')
        ->and($html)->toContain('dlead-card');
});

it('is not served for a faculty that has been switched off', function () {
    $faculty = facultyWith(['is_active' => false]);

    $this->get(route('faculty.show', $faculty->slug))->assertNotFound();
});

it('is reachable from the page that lists the faculties', function () {
    // The page is no use if nothing points at it.
    $faculty = facultyWith();

    expect($this->get('/academics')->assertOk()->getContent())
        ->toContain('href="'.route('faculty.show', $faculty->slug).'"');
});

it('is in the sitemap, like every other page that can be reached', function () {
    $faculty = facultyWith();

    // The sitemap is cached for six hours, and the array cache outlives a
    // single test — so without this it can be read from a run that happened
    // before this faculty existed.
    Cache::forget('sitemap.xml');

    expect($this->get('/sitemap.xml')->assertOk()->getContent())
        ->toContain(url('/academics/'.$faculty->slug));
});

it('does not draw two rules where the list meets the way back', function () {
    $css = file_get_contents(base_path('resources/css/app.css'));

    expect($css)->toContain('.acad-dept + .art-back { border-top: 0; }');
});
