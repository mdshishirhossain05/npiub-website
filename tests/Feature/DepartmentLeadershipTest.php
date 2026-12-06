<?php

use App\Models\Department;
use App\Models\Faculty;
use App\Models\Person;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * A department page is opened to find out who runs the department, and the
 * people who do were in the same four-column grid as everybody who teaches
 * there. Fourteen equal cards say a department has fourteen equal members,
 * which is the one thing that page should not say.
 *
 * The dean stands above the grid now. The head stood up there beside them for
 * a while, and the university was blunt about it: these are not two of a kind.
 * A dean leads the faculty this department belongs to; the head is of this
 * department, among the people on this page. Side by side they read as a
 * two-person committee at the top of a department that has one person in
 * charge. The head is in the grid, first, wearing a badge.
 *
 * And the dean is in a card. Loose on the page — a circle, a line of small
 * caps, a name — the most senior person on the page was the plainest element
 * on it, while every lecturer below sat in a bordered card with a button. The
 * eye reads that order whatever the words say.
 */
function leadDept(string $slug): Department
{
    $faculty = Faculty::create([
        'name' => 'Faculty of Engineering',
        'slug' => 'lead-eng-'.$slug,
        'is_active' => true,
    ]);

    return Department::create([
        'name' => 'Civil Engineering',
        'slug' => $slug,
        'faculty_id' => $faculty->id,
        'is_active' => true,
    ]);
}

function leadPerson(string $name, string $slug, Department $department, int $priority = 0): Person
{
    // department_id, because the model attaches the pivot from it on save and
    // the page reads the pivot.
    return Person::create([
        'name' => $name,
        'slug' => $slug,
        'type' => Person::TYPE_FACULTY,
        'position' => 'Professor',
        'department_id' => $department->id,
        'priority' => $priority,
        'is_active' => true,
    ]);
}

it('lifts the dean out of the grid and leaves the head in it', function () {
    $department = leadDept('lead-both');

    $dean = leadPerson('Prof. Dr. A Dean', 'lead-dean', $department);
    $head = leadPerson('Prof. Dr. A Head', 'lead-head', $department);
    leadPerson('Prof. Dr. A Teacher', 'lead-teacher', $department);

    $department->faculty->update(['dean_person_id' => $dean->id]);
    $department->update(['head_person_id' => $head->id]);

    $html = $this->get('/departments/lead-both')->assertOk()->getContent();

    // The dean above, named by the post rather than only by the person: on
    // this page the office is what the reader came for.
    expect($html)->toContain('dlead-card')
        ->and($html)->toContain('Dean, Faculty of Engineering')
        ->and(substr_count($html, 'dlead-card'))->toBe(1);

    // The head below, in the grid, marked — not standing beside the dean.
    expect($html)->toContain('dfac is-head')
        ->and($html)->toContain('dfac-head">Head of Department')
        ->and($html)->toContain('dfac-name">Prof. Dr. A Head');

    // And the dean is not in the grid as well. A name on one page twice is
    // the fault being fixed, not a detail of it.
    expect($html)->not->toContain('dfac-name">Prof. Dr. A Dean')
        ->and($html)->toContain('Prof. Dr. A Teacher');
});

it('puts the head first in the grid, whatever the ordering says', function () {
    // `priority` is the university's own ordering and the head is not always
    // first in it — but on this page, of the people in the grid, the head is
    // the one somebody is looking for.
    $department = leadDept('lead-order');

    leadPerson('Prof. Dr. First By Priority', 'lead-first', $department, priority: 1);
    $head = leadPerson('Prof. Dr. The Head', 'lead-the-head', $department, priority: 9);

    $department->update(['head_person_id' => $head->id]);

    $html = $this->get('/departments/lead-order')->assertOk()->getContent();

    expect(strpos($html, 'Prof. Dr. The Head'))
        ->toBeLessThan(strpos($html, 'Prof. Dr. First By Priority'));
});

it('shows one person once when they hold both posts', function () {
    // In a university this size one person holding both is ordinary, and the
    // same face above the grid and first in it is worse than either alone.
    $department = leadDept('lead-one');

    $both = leadPerson('Prof. Dr. Both Posts', 'lead-both-posts', $department);

    $department->faculty->update(['dean_person_id' => $both->id]);
    $department->update(['head_person_id' => $both->id]);

    $html = $this->get('/departments/lead-one')->assertOk()->getContent();

    expect(substr_count($html, 'dlead-card'))->toBe(1)
        // The senior of the two posts is the one named, and the badge that
        // would have marked them in the grid has nothing to mark.
        ->and($html)->toContain('Dean, Faculty of Engineering')
        ->and($html)->not->toContain('dfac is-head')
        ->and($html)->not->toContain('dfac-name">Prof. Dr. Both Posts');
});

it('gives the dean a card rather than leaving them loose on the page', function () {
    // This is the whole complaint, in one assertion. Every lecturer below sits
    // in a bordered card with a button; the dean had a circle and two lines of
    // text. Whatever the labels said, the page ranked them the other way up.
    $css = file_get_contents(base_path('resources/css/app.css'));

    expect($css)->toMatch('/\.dlead-card \{[^}]*border: 1px solid var\(--line\)/')
        // On the radius scale now, rather than a value of its own.
        ->and($css)->toMatch('/\.dlead-card \{[^}]*border-radius: var\(--r-xl\)/')
        ->and($css)->toMatch('/\.dlead-card \{[^}]*background: radial-gradient/')
        // The gold rule across the top, as on the Deans page, so the two
        // pages read as one hand.
        ->and($css)->toContain('.dlead-card::before')
        ->and($css)->toMatch('/\.dlead-card::before \{[^}]*var\(--gold\)/')
        // An arched portrait, not a circle: a framed photograph rather than an
        // avatar, and the same shape the Deans page uses.
        ->and($css)->toMatch('/\.dlead-photo \{[^}]*border-radius: var\(--r-pill\) var\(--r-pill\) var\(--r-lg\) var\(--r-lg\)/');
});

it('centres the dean rather than aligning them to a grid they are not in', function () {
    // One card aligned left against a four-column grid reads as the start of
    // a row that never arrives.
    $css = file_get_contents(base_path('resources/css/app.css'));

    expect($css)->toMatch('/\.dlead \{[^}]*justify-content: center/')
        ->and($css)->toMatch('/\.dlead \{[^}]*border-bottom: 1px solid var\(--line\)/');
});

it('offers the dean a quote only when one has been written', function () {
    // An empty rule and an opening quote mark with nothing after them is
    // worse than no quote at all.
    $department = leadDept('lead-quiet');

    $dean = leadPerson('Prof. Dr. Quiet Dean', 'lead-quiet-dean', $department);
    $department->faculty->update(['dean_person_id' => $dean->id]);

    expect($this->get('/departments/lead-quiet')->getContent())->not->toContain('dlead-quote');

    $dean->update(['home_quote' => 'Rigorous in knowledge, generous in values.']);

    expect($this->get('/departments/lead-quiet')->getContent())
        ->toContain('dlead-quote')
        ->toContain('Rigorous in knowledge');
});

it('drops the rule under the dean when there is nobody below it', function () {
    // A rule that separates nothing reads as a section that failed to load,
    // and an empty four-column grid is a row of nothing rather than nothing.
    $department = leadDept('lead-alone');

    $dean = leadPerson('Prof. Dr. Only Dean', 'lead-only-dean', $department);
    $department->faculty->update(['dean_person_id' => $dean->id]);

    $html = $this->get('/departments/lead-alone')->assertOk()->getContent();

    expect($html)->toContain('dlead-only')
        ->and($html)->not->toContain('dfac-name');
});

it('keeps the section away entirely when there is nobody to put in it', function () {
    leadDept('lead-empty');

    $html = $this->get('/departments/lead-empty')->assertOk()->getContent();

    expect($html)->not->toContain('dlead-card')
        ->and($html)->not->toContain('Faculty Members');
});

it('shows the deans in colour on the page that is all deans', function () {
    // They were grey until hovered. On a good portrait that reads as
    // restraint; on the photographs the university actually has — a phone, a
    // fluorescent office — it reads as a faded photocopy.
    $css = file_get_contents(base_path('resources/css/app.css'));

    expect($css)->not->toMatch('/\.deanx-portrait \.fac-img \{[^}]*filter: grayscale\(1\)/')
        ->and($css)->toMatch('/\.deanx-portrait \.fac-img \{[^}]*saturate/');
});

it('greys the crest behind the card, which was tinting it pink', function () {
    // At five per cent a full-colour crest still throws a cast across the
    // card. Faint, but the eye reads it as ink bleeding through rather than
    // as a watermark.
    $css = file_get_contents(base_path('resources/css/app.css'));

    expect($css)->toMatch('/\.deanx-crest \{[^}]*filter: grayscale\(1\)/');
});
