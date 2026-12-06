<?php

use App\Models\Department;
use App\Models\Faculty;
use App\Models\SiteSetting;
use App\Support\AcademicsIndex;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * SiteSetting has a reader and no writer — every caller builds the row — so
 * this does what the rest of the suite does rather than inventing a helper
 * the application does not have.
 */
function academicsStyle(string $value): void
{
    SiteSetting::updateOrCreate(
        ['group' => AcademicsIndex::GROUP, 'key' => AcademicsIndex::KEY],
        ['value' => $value, 'type' => 'text'],
    );
}

/**
 * The section only exists when there is something to list.
 *
 * Its view is wrapped in @if ($faculties->isNotEmpty()), and a fresh test
 * database has no faculties, so the first draft of these tests was asserting
 * against a page that had skipped the whole block — three failures that all
 * looked like the markup was wrong when nothing had rendered at all.
 */
function aFacultyWithADepartment(): void
{
    $faculty = Faculty::create([
        'name' => 'Faculty of Engineering',
        'slug' => 'engineering-'.uniqid(),
        'is_active' => true,
    ]);

    Department::create([
        'name' => 'Computer Science & Engineering',
        'slug' => 'cse-'.uniqid(),
        'short_name' => 'CSE',
        'faculty_id' => $faculty->id,
        'is_active' => true,
    ]);
}

/**
 * Which arrangement is right for this section depends on something no
 * stylesheet can know: whether the university has photographs of its own
 * departments.
 *
 * The accordion is better when it does. Closed, its panels are 146px wide
 * against 440px tall at 1440px — a 1:3 slot, where measured on the live page
 * the pictures showed banner lettering cut mid-word. The index is better when
 * it does not: every department at once, degrees beside the name, nothing to
 * hover over, which is also all a phone can offer.
 *
 * So it is a setting, and the default is what the site already did.
 */
it('ships the accordion, so choosing nothing changes nothing', function () {
    aFacultyWithADepartment();

    expect(AcademicsIndex::DEFAULT)->toBe('accordion')
        ->and(AcademicsIndex::current())->toBe('accordion');

    $html = $this->get('/')->assertOk()->getContent();

    expect($html)->toContain('class="facac"')
        ->and($html)->not->toContain('class="facx"')
        ->and($html)->not->toContain('class="faccard-grid"');
});

it('lays the departments out as cards when the panel says so', function () {
    aFacultyWithADepartment();
    academicsStyle('cards');

    expect(AcademicsIndex::current())->toBe('cards');

    $html = $this->get('/')->assertOk()->getContent();

    expect($html)->toContain('class="faccard-grid"')
        ->and($html)->not->toContain('class="facac"')
        ->and($html)->not->toContain('class="facx"');
});

it('gives a department with no picture a band of its own instead of a hole', function () {
    // Pictures arrive one department at a time. A grid where two cards carry a
    // photograph and three carry an empty grey box looks broken, so a
    // department with none draws its colour with its short name across it.
    aFacultyWithADepartment();
    academicsStyle('cards');

    $html = $this->get('/')->assertOk()->getContent();

    expect($html)->toContain('faccard-pic--none')
        // The short name is what it carries, not the slug or a placeholder.
        ->and($html)->toContain('>CSE</span>');
});

it('swaps to the index when the panel says so', function () {
    aFacultyWithADepartment();
    academicsStyle('index');

    expect(AcademicsIndex::current())->toBe('index');

    $html = $this->get('/')->assertOk()->getContent();

    expect($html)->toContain('class="facx"')
        ->and($html)->not->toContain('class="facac"')
        // The faculty is named above its departments, and the degrees sit
        // beside each name rather than behind a hover.
        ->and($html)->toContain('facx-faclabel')
        ->and($html)->toContain('facx-prog');
});

it('falls back rather than printing a style that does not exist', function () {
    // A value typed into the database by hand, or left behind by a style that
    // was removed later. Neither should empty the section.
    aFacultyWithADepartment();
    academicsStyle('carousel-of-doom');

    expect(AcademicsIndex::current())->toBe('accordion');

    $this->get('/')->assertOk()->assertSee('facac', false);
});

it('offers every arrangement to the panel, each with its reasoning', function () {
    expect(array_keys(AcademicsIndex::STYLES))->toBe(['accordion', 'cards', 'index'])
        ->and(AcademicsIndex::options())->toHaveKeys(['accordion', 'cards', 'index']);

    // The note is what an editor reads before choosing, so an empty one makes
    // the choice a guess.
    foreach (AcademicsIndex::notes() as $style => $note) {
        expect(strlen($note))->toBeGreaterThan(80, "the note for {$style} is too short to decide on");
    }
});

it('keeps the index legible where the accordion cannot go', function () {
    // The phone case. The accordion opens on hover and a phone has no pointer,
    // so below the breakpoint the index drops its second column rather than
    // squeezing the degree pills to one word a line, and the accent bar runs
    // the height of the row instead of sitting beside the name.
    //
    // Rendered and measured at 1280 and 390 against the built stylesheet: four
    // grid columns at 1280 and three at 390, no horizontal overflow at either,
    // and the arrow flush with the right margin of the row in both. Checked in
    // the dark scheme too, where the names take --ink at #eef3ec.
    $css = file_get_contents(base_path('resources/css/app.css'));

    expect($css)->toContain('.facx { margin-top: 36px; border-top: 2px solid var(--ink); }')
        ->and($css)->toMatch('/\.facx-row \{[^}]*grid-template-columns: 3px minmax\(0, 1\.1fr\) minmax\(0, 1fr\) 22px/')
        ->and($css)->toMatch('/@media \(max-width: 760px\) \{\s*\/\*[^*]*(\*(?!\/)[^*]*)*\*\/\s*\.facx-row \{[^}]*grid-template-columns: 3px minmax\(0, 1fr\) 22px/')
        // The row is the link, so it carries the focus ring.
        ->and($css)->toMatch('/\.facx-row:focus-visible \{[^}]*outline: 3px solid var\(--gold\)/');
});
