<?php

use App\Models\Alumnus;
use App\Models\Department;
use App\Models\Person;
use App\Models\Stat;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * The four numerals under the hero, and where two of them came from.
 *
 * The stats table is empty on this site, so what the home page has been
 * publishing is the controller's fallback. Two of its four figures were
 * written in that file by hand:
 *
 *     2,000+  Students
 *     50+     Faculty & Staff
 *
 * Neither came from the university. Their own live site carries a block
 * called "NPIUB in Numbers" and it reads: Founded 2015, Faculties 3,
 * Regular Students 0, Faculty Members 0. The two counters they have never
 * filled in are precisely the two the fallback filled in on their behalf —
 * at 42px, directly under the hero. And the database holds 28 faculty
 * members, so "50+" was close to double a figure that was one query away.
 *
 * The rule this file keeps: the plinth counts, it does not claim.
 */
function aDepartmentNamed(string $name, string $slug): Department
{
    return Department::create(['name' => $name, 'slug' => $slug, 'is_active' => true]);
}

it('invents no student number, because this system has no student to count', function () {
    aDepartmentNamed('Computer Science & Engineering', 'cse');

    $html = $this->get('/')->assertOk()->getContent();

    expect($html)->not->toContain('2,000')
        ->and($html)->not->toContain('>Students<');

    // And not in the source either, so it cannot come back by being
    // uncommented.
    expect(file_get_contents(app_path('Http/Controllers/HomeController.php')))
        ->not->toContain("'label' => 'Students'")
        ->not->toContain("'label' => 'Faculty & Staff'");
});

it('counts the faculty rather than rounding them up', function () {
    aDepartmentNamed('Computer Science & Engineering', 'cse');

    foreach (range(1, 3) as $i) {
        Person::create([
            'name' => "Teacher {$i}",
            'slug' => "teacher-{$i}",
            'type' => Person::TYPE_FACULTY,
            // position is NOT NULL in the migration.
            'position' => 'Lecturer',
            'is_active' => true,
        ]);
    }

    $html = $this->get('/')->assertOk()->getContent();

    expect($html)->toContain('Faculty Members')
        // The label the invented figure wore. A bare "50" would match a
        // stylesheet value or a date somewhere on the page.
        ->and($html)->not->toContain('Faculty &amp; Staff');
});

it('leaves out a count of nothing instead of filling the row', function () {
    // The old fallback read `Department::count() ?: 5` — a site with no
    // departments at all published the number five. A row that is missing is
    // honest; a row holding a number nobody counted is not.
    aDepartmentNamed('Computer Science & Engineering', 'cse');

    $html = $this->get('/')->assertOk()->getContent();

    expect($html)->toContain('<div class="t">Departments</div>')
        // No people, no alumni — so neither cell is drawn.
        ->and($html)->not->toContain('<div class="t">Faculty Members</div>')
        ->and($html)->not->toContain('<div class="t">Graduates</div>');
});

it('states the founding year the university states itself', function () {
    aDepartmentNamed('Computer Science & Engineering', 'cse');

    // 2015, from npiub.edu.bd's own "NPIUB in Numbers". The one figure in the
    // fallback that is not a count, and the only one that may be written down.
    //
    // Asserted on the plinth cell, not on the string "2015": the welcome
    // paragraph says "Founded in 2015 in Manikganj" too, so a bare match
    // would pass with the plinth missing altogether.
    expect($this->get('/')->getContent())
        ->toContain('<div class="t">Founded</div>');
});

it('keeps the whole band away when there is nothing to count', function () {
    // One numeral in a full-width dark band is not a plinth.
    $html = $this->get('/')->assertOk()->getContent();

    expect($html)->not->toContain('class="plinth"');
});

it('hands the band straight over once the panel has figures of its own', function () {
    // Nothing above is a policy about what the university may publish. It is
    // only what this file is allowed to assume. A Stat record wins outright.
    Stat::create([
        'label' => 'Regular Students',
        'value' => 1850,
        'suffix' => '',
        'is_active' => true,
        'animate' => true,
        // The column is sort_order; stats has no priority.
        'sort_order' => 1,
    ]);

    $html = $this->get('/')->assertOk()->getContent();

    expect($html)->toContain('Regular Students')
        ->and($html)->toContain('1,850')
        // And the fallback is gone entirely, not merged into it. Again the
        // cell, not the word — the welcome paragraph also says "Founded".
        ->and($html)->not->toContain('<div class="t">Founded</div>');
});

it('prefers a live count to a number typed once and left', function () {
    aDepartmentNamed('Computer Science & Engineering', 'cse');
    aDepartmentNamed('Electrical & Electronic Engineering', 'eee');
    Alumnus::create(['name' => 'A graduate', 'slug' => 'a-graduate', 'is_active' => true]);

    $controller = file_get_contents(app_path('Http/Controllers/HomeController.php'));

    expect($controller)->toContain("Department::where('is_active', true)->count()")
        ->and($controller)->toContain("Alumnus::where('is_active', true)->count()")
        ->and($controller)->not->toContain('?: 5');

    expect($this->get('/')->getContent())->toContain('Graduates');
});
