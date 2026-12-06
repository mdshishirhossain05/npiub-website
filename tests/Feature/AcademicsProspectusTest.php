<?php

use App\Models\Department;
use App\Models\Faculty;
use App\Models\Page;
use App\Models\Program;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

/**
 * The Academics page was five departments in a three-column grid of cards.
 *
 * It left a ragged row of two, it said nothing a list would not have said,
 * and — the part that mattered — it printed the six programmes as plain text.
 * Every one of them has a page of its own, with the curriculum, the fees and
 * the admission requirements on it, and the page that exists to send a reader
 * to those pages linked to none of them.
 *
 * So it is a prospectus: the department on the left, its programmes on the
 * right, each one a link, with its degree, level, length and credits beside
 * it. The whole academic offer of the university on one screen.
 */
function prospectus(string $suffix = ''): Department
{
    $faculty = Faculty::create([
        'name' => 'Faculty of Engineering',
        'slug' => 'prosp-eng'.$suffix,
        'priority' => 1,
        'is_active' => true,
    ]);

    return Department::create([
        'name' => 'Computer Science & Engineering',
        'slug' => 'prosp-cse'.$suffix,
        'short_name' => 'CSE',
        'faculty_id' => $faculty->id,
        'accent_color' => '#1c2a63',
        'tagline' => 'Software, systems and computing.',
        'is_active' => true,
    ]);
}

it('sends a reader to the programme page, which nothing on it used to do', function () {
    $department = prospectus();

    $program = Program::create([
        'name' => 'Bachelor of Science in Computer Science & Engineering',
        'slug' => 'prosp-bsc-cse',
        'department_id' => $department->id,
        'level' => Program::LEVEL_UNDERGRADUATE,
        'degree' => 'B.Sc. in CSE',
        'duration' => '4 years',
        'credit_hours' => 150,
        'is_active' => true,
    ]);

    $html = $this->get('/academics')->assertOk()->getContent();

    // e(), because the real programme names carry an ampersand and the page
    // is quite right to escape it.
    expect($html)->toContain('href="'.route('programs.show', $program->slug).'"')
        ->and($html)->toContain('B.Sc. in CSE')
        ->and($html)->toContain(e($program->name));
});

it('says the level, the length and the credits beside the degree', function () {
    // The three things somebody choosing between two programmes compares, and
    // all three are already in the data.
    $department = prospectus();

    Program::create([
        'name' => 'Master of Business Administration (MBA)',
        'slug' => 'prosp-mba',
        'department_id' => $department->id,
        'level' => Program::LEVEL_GRADUATE,
        'degree' => 'MBA',
        'duration' => '2 years',
        'credit_hours' => 60,
        'is_active' => true,
    ]);

    expect($this->get('/academics')->getContent())
        ->toContain('Graduate · 2 years · 60 credits');
});

it('leaves out a piece of metadata it does not have, rather than a gap', function () {
    $department = prospectus();

    Program::create([
        'name' => 'Bachelor of Arts in English',
        'slug' => 'prosp-ba',
        'department_id' => $department->id,
        'level' => Program::LEVEL_UNDERGRADUATE,
        'degree' => 'B.A. in English',
        'is_active' => true,
    ]);

    $html = $this->get('/academics')->getContent();

    // Matched with the number, because the page's own introduction now uses
    // the word: "…its length and the credits it carries".
    expect($html)->toContain('>Undergraduate<')
        ->and($html)->not->toContain('Undergraduate · ')
        ->and($html)->not->toMatch('/\d+ credits/');
});

it('is a list rather than a grid of cards', function () {
    // The cards are gone from the page and from the stylesheet both: a rule
    // nothing uses is the next person's mystery.
    $view = file_get_contents(resource_path('views/pages/academics.blade.php'));
    $css = file_get_contents(base_path('resources/css/app.css'));

    expect($view)->not->toContain('acard')
        ->and($view)->not->toContain('lg:grid-cols-3')
        ->and($css)->not->toContain('.acard')
        ->and($css)->toContain('.acad-dept');
});

it('gives each department its own colour on the rail', function () {
    prospectus();

    expect($this->get('/academics')->getContent())->toContain('--accent: #1c2a63');
});

it('stops counting the faculties out loud in a sentence an editor owns', function () {
    // "…through three faculties" went wrong by itself the moment a fourth was
    // added from the panel. The sentence is a row in `pages`, not a constant
    // in the template, so the fix is there and in the fallback both. The row
    // itself comes from the migration that seeds the section pages, which
    // RefreshDatabase has already run.
    $html = $this->get('/academics')->assertOk()->getContent();

    expect($html)->not->toContain('three faculties')
        ->and($html)->toContain('the degree it leads to');
});

it('leaves an introduction the university has rewritten alone', function () {
    // The migration moves the sentence we shipped. Anything else on that row
    // was somebody's own writing and is not ours to replace.
    $theirs = 'Our faculties, in their own words.';
    DB::table('pages')->where('slug', 'academics')->update(['excerpt' => $theirs]);

    $migration = require database_path('migrations/2026_10_27_000001_the_academics_page_stops_counting_faculties_out_loud.php');
    $migration->up();

    expect(Page::where('slug', 'academics')->value('excerpt'))->toBe($theirs);
});

it('does not leave an empty column where a department has no programmes', function () {
    prospectus();

    expect($this->get('/academics')->getContent())->toContain('is-solo');
});

it('capitalises the level in one place rather than four', function () {
    $program = new Program(['level' => Program::LEVEL_UNDERGRADUATE]);

    expect($program->levelLabel())->toBe('Undergraduate');

    foreach (['academics', 'program', 'department'] as $page) {
        expect(file_get_contents(resource_path("views/pages/{$page}.blade.php")))
            ->not->toContain('ucfirst($program->level)');
    }
});

it('keeps the arrow on the same line as the department it points at', function () {
    // The preflight makes every svg display:block, so the arrow after the
    // name dropped onto a line of its own and read as a stray mark.
    expect(file_get_contents(base_path('resources/css/app.css')))
        ->toMatch('/\.acad-name svg \{[^}]*display: inline-block/');
});
