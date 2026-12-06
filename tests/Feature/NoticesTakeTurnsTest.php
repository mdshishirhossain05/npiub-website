<?php

use App\Models\Notice;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * The strip under the masthead, and how it got here.
 *
 * It was a marquee: six titles crawling at 56px a second through a window
 * 252px wide on a phone, narrower than the shortest title, so no notice was
 * ever wholly on screen. It became one notice standing still, then only when
 * something was flagged Important. The owner found that stuck and asked for
 * notices to take turns.
 *
 * So three notices take turns, each shown whole with its date, fading rather
 * than travelling; it waits under a pointer or focus, has a pause button,
 * does not start for anybody who asked for less motion, and without script
 * is the still strip it used to be. The board below starts after the three,
 * so no notice is printed twice.
 */
function sixNotices(): Notice
{
    $newest = null;

    foreach ([
        ['Admission open for the Spring 2026 semester — apply now', 'admission-spring-2026', '2026-01-04', true],
        ['Final examination routine published for all departments', 'final-exam-routine', '2025-12-18', false],
        ['Reminder: tuition fee payment deadline for the current semester', 'tuition-deadline', '2025-12-02', false],
        ['Merit and need-based scholarship applications are now open', 'scholarship-applications', '2025-11-20', false],
        ['Central library extended hours during examination week', 'library-hours', '2025-11-11', false],
        ['Registration open for the upcoming convocation ceremony', 'convocation-registration', '2025-10-30', false],
    ] as [$title, $slug, $date, $important]) {
        $notice = Notice::create([
            'title' => $title,
            'slug' => $slug,
            'description' => 'x',
            'category' => 'general',
            'notice_date' => $date,
            'is_important' => $important,
            'status' => 'published',
        ]);

        $newest ??= $notice;
    }

    // The controller orders by is_important, then notice_date — so the one
    // the strip must show is the important one, not simply the latest.
    return $newest;
}

/** The strip's own markup, from its opening tag to the end of its index link. */
function theStrip(string $html): string
{
    // '<div class="ticker' without the closing quote: the element carries a
    // modifier class when the first notice is flagged, and an exact match on
    // class="ticker" would slice from position zero and assert against the
    // whole page.
    $strip = substr($html, strpos($html, '<div class="ticker'));

    return substr($strip, 0, strpos($strip, '</div>', strpos($strip, 'ticker-all')));
}

function theBoard(string $html): string
{
    $board = substr($html, strpos($html, 'nb-grid'));

    return substr($board, 0, strpos($board, '</section>'));
}

it('opens on the notice the university marked most important, and takes turns through three', function () {
    $lead = sixNotices();

    $html = $this->get('/')->assertOk()->getContent();
    $strip = theStrip($html);

    // The link points at the notice on screen, which is the flagged one
    // until the first turn.
    expect($strip)->toContain('href="'.url('/notices/'.$lead->slug).'"')
        ->and($strip)->toContain($lead->title)
        // The next two by date take their turns after it.
        ->and($strip)->toContain('Final examination routine published for all departments')
        ->and($strip)->toContain('Reminder: tuition fee payment deadline for the current semester')
        // Three, not six: the fourth is on the board.
        ->and($strip)->not->toContain('Merit and need-based scholarship applications are now open')
        // Matched whole, so the wrapper (tk-slides) is not counted as one.
        ->and(preg_match_all('/class="tk-slide(?: is-current)?"/', $strip))->toBe(3)
        // Only the first is on screen without script.
        ->and(substr_count($strip, 'tk-slide is-current'))->toBe(1)
        ->and($strip)->toContain('ticker-all');
});

it('makes the whole strip the link, and keeps the door to the index', function () {
    sixNotices();

    $html = $this->get('/')->assertOk()->getContent();

    expect($html)->toContain('class="ticker-now"')
        ->and($html)->toContain('class="ticker-all"')
        ->and($html)->toContain(url('/notices'));

    // The door stays open on a phone. It was display: none below 940px,
    // which left the crawl as the only way in.
    $css = file_get_contents(base_path('resources/css/app.css'));

    expect($css)->not->toContain('.ticker-all { display: none; }');
});

it('prints the date, which the crawl never found room for', function () {
    $lead = sixNotices();

    $html = $this->get('/')->assertOk()->getContent();

    expect($html)->toContain('datetime="'.$lead->notice_date->toDateString().'"')
        // d M Y: the same format the notices index prints, so the strip and
        // the page it opens agree.
        ->and($html)->toContain($lead->notice_date->format('d M Y'));
});

it('does not fall over when a notice has no date', function () {
    // notice_date is NOT NULL in the migration, so this cannot be reached
    // through the admin today. The <time> element is still guarded, because
    // a nullable column one migration from now would otherwise print
    // datetime="" — which is invalid, and which a screen reader announces.
    $view = file_get_contents(resource_path('views/pages/home.blade.php'));

    expect($view)->toContain('@if ($latest->notice_date)');
});

it('lets the title shrink, which is what makes the ellipsis fire', function () {
    // A flex item will not shrink below the width of its own content without
    // min-width: 0. Every box between the strip and the title needs it: the
    // link, the stack of notices, each notice, and the title itself.
    $css = file_get_contents(base_path('resources/css/app.css'));

    expect($css)->toContain('.ticker-now { flex: 1 1 auto; min-width: 0;')
        ->and($css)->toContain('.tk-slides { flex: 1 1 auto; min-width: 0;')
        ->and($css)->toContain('.tk-title { min-width: 0;')
        ->and($css)->toContain('text-overflow: ellipsis');
});

it('gives the title the whole width of a phone rather than a quarter of it', function () {
    // One row was tried first and measured: at 390px it left the title
    // 199px — about 25 characters a line — and at 360px a 54-character
    // notice was cut off mid-word, which is the complaint that got the
    // crawl removed, reached by another route.
    //
    // Stacked, the tag and the index link share the first row and the title
    // takes the second, with the full 366px at 390px. The clamp only fires
    // when it has to, so a short notice still sits on one line.
    $css = file_get_contents(base_path('resources/css/app.css'));

    expect($css)->toContain('@media (max-width: 680px) {')
        ->and($css)->toMatch('/@media \(max-width: 680px\) \{\s*\.ticker \{ flex-wrap: wrap; \}/')
        ->and($css)->toMatch('/\.ticker-now \{ order: 3; flex: 1 0 100%;/')
        ->and($css)->toContain('-webkit-line-clamp: 2');
});

/**
 * Important still means something. The flag the university sets leads the
 * strip, wears a gold chip and a gold rule, and the label follows each turn.
 */
it('wears the flag the university set, on the notice that carries it', function () {
    $lead = sixNotices();

    expect($lead->is_important)->toBeTrue();

    $strip = theStrip($this->get('/')->assertOk()->getContent());

    // The strip opens flagged, with the word Important showing; the label
    // and the gold rule follow the turn, from the list of flags it carries.
    expect($strip)->toContain('ticker is-important')
        ->and($strip)->toContain('tk-word is-current" x-bind:class="{ \'is-current\': imp[i] }">Important')
        ->and($strip)->toContain("x-bind:class=\"{ 'is-important': imp[i] }\"");
});

it('still runs when nothing is flagged, saying Latest', function () {
    // It was silent unless something was flagged, which the owner found
    // stuck. Unflagged notices take turns too, under the quiet label.
    Notice::create([
        'title' => 'Central library extended hours during examination week',
        'slug' => 'library-hours-only',
        'description' => 'x',
        'category' => 'general',
        'notice_date' => '2026-01-04',
        'is_important' => false,
        'status' => 'published',
    ]);

    $strip = theStrip($this->get('/')->assertOk()->getContent());

    expect($strip)->toContain('library-hours-only')
        ->and($strip)->not->toContain('ticker is-important')
        // One notice has nothing to take turns with: no rotation, no button.
        ->and($strip)->toContain('Latest')
        ->and($strip)->not->toContain('x-data')
        ->and($strip)->not->toContain('tk-pause');
});

it('prints no notice twice on one page', function () {
    // The rule from the alert-bar round: the strip and the board never show
    // the same notice. Six notices: three take turns in the strip, three are
    // on the board.
    sixNotices();

    $html = $this->get('/')->assertOk()->getContent();
    $strip = theStrip($html);
    $board = theBoard($html);

    expect(substr_count($board, '/notices/'))->toBe(3);

    foreach (Notice::pluck('slug', 'title') as $title => $slug) {
        $inStrip = str_contains($strip, $title);
        $onBoard = str_contains($board, '/notices/'.$slug);

        expect($inStrip xor $onBoard)->toBeTrue("{$slug} should be in exactly one of the two");
    }
});

it('still fills the board with six when there are enough notices', function () {
    sixNotices();

    // Three more, so the three the strip takes cost the board nothing.
    foreach (['seventh', 'eighth', 'ninth'] as $k => $word) {
        Notice::create([
            'title' => ucfirst($word).' notice, to fill the board',
            'slug' => "a-{$word}-notice",
            'description' => 'x',
            'category' => 'general',
            'notice_date' => '2025-10-0'.(3 - $k),
            'is_important' => false,
            'status' => 'published',
        ]);
    }

    expect(substr_count(theBoard($this->get('/')->assertOk()->getContent()), '/notices/'))->toBe(6);
});

it('takes turns quietly: waits for a reader, can be stopped, and stays still for less motion', function () {
    sixNotices();

    $strip = theStrip($this->get('/')->assertOk()->getContent());
    $view = file_get_contents(resource_path('views/pages/home.blade.php'));
    $css = file_get_contents(base_path('resources/css/app.css'));

    // Waits while a pointer or focus is on it, so nothing changes under a
    // reader.
    expect($strip)->toContain('x-on:mouseenter="hold()"')
        ->and($strip)->toContain('x-on:focusin="hold()"')
        // WCAG 2.2.2: content that moves on its own past five seconds needs
        // a way to stop it. A real button, a fixed name, aria-pressed.
        ->and($strip)->toContain('<button type="button" class="tk-pause" hidden x-bind:hidden="false"')
        ->and($strip)->toContain('aria-label="Pause notices"')
        ->and($strip)->toContain('x-bind:aria-pressed=')
        // Does not start for somebody who asked for less motion.
        ->and($view)->toContain("matchMedia('(prefers-reduced-motion: reduce)')")
        ->and($css)->toContain('@media (prefers-reduced-motion: reduce) { .tk-slide, .tk-slide.is-current { transition: none; } }')
        // Six seconds a turn.
        ->and($strip)->toContain('}, 6000);');

    // A notice off screen is out of the tab order and out of what a screen
    // reader reads, and all three share one cell so the strip does not jump.
    expect($css)->toContain('.tk-slide { grid-area: 1 / 1; min-width: 0; display: flex; align-items: center; gap: 14px; visibility: hidden;')
        ->and($css)->toContain('.tk-slide.is-current { visibility: visible; opacity: 1;');
});

it('raises the strip without changing its height', function () {
    // Drawn rather than bordered. A 3px border-top would make the strip 3px
    // taller whenever a notice happened to be important, and shift
    // everything under it. Measured on the built page: 43px in both states
    // at 1440px, 90px in both at 390px.
    $css = file_get_contents(base_path('resources/css/app.css'));

    expect($css)->toContain(".ticker.is-important::before { content: ''; position: absolute; inset: 0 0 auto; height: 3px; background: var(--gold);")
        ->and($css)->not->toMatch('/\.ticker\.is-important \{[^}]*border-top:/');
});

it('writes the label in a colour that survives the dark scheme', function () {
    // --gold-ink was the obvious choice and would have shipped: in the light
    // scheme it is a dark green on gold at 4.57:1, which passes. In the dark
    // scheme --gold-ink is a *light* gold, and gold on gold measures 1.2:1 —
    // the word "Important" would have disappeared for anybody reading in
    // dark mode. --navy-deep is the same value in both: 5.32:1 and 6.61:1.
    $css = file_get_contents(base_path('resources/css/app.css'));

    expect($css)->toContain('.ticker.is-important .ticker-tag { background: var(--gold); color: var(--navy-deep); }')
        ->and($css)->not->toContain('.ticker.is-important .ticker-tag { background: var(--gold); color: var(--gold-ink); }')
        // The gold dot would vanish into a gold tag.
        ->and($css)->toContain('.ticker.is-important .ticker-tag .tk-dot { background: var(--navy-deep); }');
});
