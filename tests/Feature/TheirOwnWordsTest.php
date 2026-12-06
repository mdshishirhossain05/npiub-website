<?php

use App\Models\Alumnus;
use App\Support\OwnWords;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * Seven of the eight graduates on the live home page were saying the same
 * sentence, word for word, under seven different faces:
 *
 *   "My time at NPI University of Bangladesh gave me the foundation and
 *    confidence to build a career as Asst. Manager (Production), Flex Foils
 *    Bangladesh Private Ltd."
 *
 * None of them wrote it. DemoContentSeeder did, into every alumnus record
 * whose testimonial was empty, so an editor could see the design filled in.
 * The same pass narrated a biography for each of them — "Since then {name} has
 * been working as…" — and credited each with the same three achievements. An
 * alumnus whose employer the university had not entered was assigned one from
 * a list of eight real companies by position in the loop.
 *
 * This is the second time on this site. The home page once printed invented
 * messages under the Chairman's and the Vice-Chancellor's names and
 * photographs, and that is what NobodySpeaksForThemTest guards. Same fault,
 * different table.
 *
 * So the seeder stops writing it, and nothing prints what it already wrote.
 */
it('does not print a sentence the seeder wrote', function () {
    $seeded = 'My time at NPI University of Bangladesh gave me the foundation and confidence to build a career as Lecturer.';

    expect(OwnWords::quote($seeded, 'A Graduate'))->toBe('');
});

it('prints a sentence the graduate wrote, even one that starts the same way', function () {
    // The match is on the seeder's exact opening. A real person who happens to
    // begin "My time at NPI University of Bangladesh was..." is saying
    // something of their own, and it is shown.
    $real = 'My time at NPI University of Bangladesh was the making of me, mostly because of one teacher.';

    expect(OwnWords::quote($real, 'A Graduate'))->toBe($real);
});

it('still drops a quote that is only the person\'s own name', function () {
    // How some legacy rows arrived.
    expect(OwnWords::quote('A Graduate', 'A Graduate'))->toBe('')
        ->and(OwnWords::quote('a graduate', 'A Graduate'))->toBe('');
});

it('does not print the biography or the achievements it invented', function () {
    $bio = '<p>A Graduate graduated from eee at NPI University of Bangladesh in 2022. Since then A Graduate has '
        .'been working as Lecturer at Walton, applying the practical, values-driven education gained at NPIUB '
        .'to real-world challenges.</p>';
    $achievements = '<ul><li>Built a strong professional foundation through NPIUB’s practical, project-based learning.</li></ul>';

    expect(OwnWords::prose($bio))->toBe('')
        ->and(OwnWords::prose($achievements))->toBe('')
        // And leaves real prose alone.
        ->and(OwnWords::prose('<p>She led the robotics team for two years.</p>'))
        ->toBe('<p>She led the robotics team for two years.</p>');
});

it('shows no quotation marks on a card with nothing to quote', function () {
    // The fallback was "Proud to be a graduate of NPI University of
    // Bangladesh." — another sentence nobody wrote, set in quotation marks
    // under their photograph.
    $home = file_get_contents(resource_path('views/pages/home.blade.php'));

    // The quotation marks are gone from the markup entirely now: that section
    // is no longer a grid of cards each built around a quote, so there is no
    // mark to guard. What must stay gone is the invented sentence.
    // The card and its quotation mark are back — the home page's own design is
    // the one the university chose, and this fix was never about the layout.
    // What must stay gone is the invented sentence, and the mark must appear
    // only when there is something to quote.
    expect($home)->not->toContain('Proud to be a graduate')
        ->and($home)->toContain('@if ($quote)')
        ->and($home)->toContain('\App\Support\OwnWords::quote($alum->testimonial');
});

it('leaves the page clean when the words were never theirs', function () {
    $alumnus = Alumnus::create([
        'name' => 'A Graduate',
        'slug' => 'own-words-graduate',
        'testimonial' => 'My time at NPI University of Bangladesh gave me the foundation and confidence to build a career as Lecturer.',
        'bio' => '<p>Since then A Graduate has been working as Lecturer at Walton, applying the practical, '
            .'values-driven education gained at NPIUB to real-world challenges.</p>',
        'is_active' => true,
    ]);

    $html = $this->get('/alumni/'.$alumnus->slug)->assertOk()->getContent();

    expect($html)->toContain('A Graduate')
        ->and($html)->not->toContain('foundation and confidence')
        ->and($html)->not->toContain('values-driven education');
});

/**
 * The seeder's code without its comments.
 *
 * The comments in that file quote the very strings these tests forbid, which
 * is the point of writing them down — the next person needs to know what was
 * removed and why. Asking the question of the whole file would fail on its own
 * documentation, which is a mistake I have already made once on this project.
 */
function seederCode(): string
{
    $code = '';

    foreach (token_get_all(file_get_contents(database_path('seeders/DemoContentSeeder.php'))) as $token) {
        if (is_array($token) && in_array($token[0], [T_COMMENT, T_DOC_COMMENT], true)) {
            continue;
        }

        $code .= is_array($token) ? $token[1] : $token;
    }

    return $code;
}

it('stops the seeder inventing a career for a real person', function () {
    $code = seederCode();

    // The eight real companies it handed out by position in the loop.
    foreach (['Grameenphone', 'BRAC', 'Robi Axiata', 'Square Group', 'ACI Limited', 'Walton', 'bKash', 'DataSoft'] as $employer) {
        expect($code)->not->toContain("'{$employer}'");
    }

    expect($code)->not->toContain("'testimonial' =>")
        ->and($code)->not->toContain("'bio' =>")
        ->and($code)->not->toContain("'achievements' =>");
});

it('stops the seeder inventing a telephone number for a member of staff', function () {
    // "01700-" and the person's database id, an email built from their name,
    // and a room number from id % 4. None of it true, and once written none of
    // it distinguishable from contact details the university entered itself.
    $code = seederCode();

    expect($code)->not->toContain("'01700-'")
        ->and($code)->not->toContain('@npiub.edu.bd')
        ->and($code)->not->toContain('Academic Building');
});
