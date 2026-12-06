<?php

/**
 * Eleven sections, and almost all of them the same shape: an eyebrow, a serif
 * heading, "All X →" on the right, a row of cards. Six of them literally so,
 * eight of them carrying the same py-24 — the same 96px above and below, eight
 * times. A reader feels that as sameness a long time before noticing why, and
 * it is a large part of why a carefully built page can read as a template.
 *
 * This takes the duplicated section out and gives the rest a cadence. Neither
 * is invention: one removes something the page was saying twice, the other
 * replaces a number repeated with a number chosen.
 */
function homeView(): string
{
    return file_get_contents(resource_path('views/pages/home.blade.php'));
}

function rhythmCss(): string
{
    return file_get_contents(base_path('resources/css/app.css'));
}

it('drops the row of four that repeated the header', function () {
    // Apply Now, Notices, Academic Calendar, i-EMS Portal. Apply is the button
    // in the masthead, the other three are links in the utility strip, and the
    // search field reaches all of them by name. A row of four boxes repeating
    // the navigation directly above it is the most recognisable furniture a
    // free template has.
    $home = homeView();

    expect($home)->not->toContain('quickbar')
        ->and($home)->not->toContain('QUICK ACCESS')
        // The reason is recorded where the row was, so nobody puts it back
        // without meeting the argument.
        ->and($home)->toContain('Every one of them is in the header now');
});

it('leaves no styles behind for a thing that is gone', function () {
    // Nine lines of it, which would have sat in every visitor's stylesheet
    // forever, styling nothing.
    expect(rhythmCss())->not->toContain('.quickbar');
});

it('gives the page three measures instead of one repeated eight times', function () {
    $css = rhythmCss();

    expect($css)->toContain('.sec-say { padding-block: clamp(80px, 8vw, 128px); }')
        ->and($css)->toContain('.sec-list { padding-block: clamp(56px, 5.6vw, 80px); }')
        ->and($css)->toContain('.sec-end { padding-block: clamp(48px, 4.6vw, 68px); }');
});

it('chooses each measure by what the section is', function () {
    $home = homeView();

    // The two places the university speaks in its own voice rather than
    // listing things: the welcome, and the messages from the chairman and the
    // vice-chancellor. Room around text is what says it is worth reading.
    // Counted against .wrap, which is what carries the measure now: the home
    // page kept nine copies of mx-auto max-w-[1200px] px-6 after the page
    // templates moved, and they are the same 1200 with a flat gutter.
    expect(substr_count($home, 'wrap sec-say'))->toBe(2)
        // News, programmes, research, alumni, gallery.
        ->and(substr_count($home, 'wrap sec-list'))->toBe(5)
        // The closing band, which is dense already.
        ->and(substr_count($home, 'wrap sec-end'))->toBe(1)
        // And nothing left on a measure of its own.
        ->and($home)->not->toContain('px-6 py-24')
        ->and($home)->not->toContain('max-w-[1200px]');
});

it('ends the page sooner than it did, which the first numbers did not', function () {
    // The first set of values for this made the page 120px *longer* while the
    // comment beside them claimed the opposite. The arithmetic belongs in the
    // stylesheet where the numbers are, so the next person to change them has
    // to meet it: eight sections at 96px top and bottom is 1536px of padding;
    // two at 128, five at 80 and one at 68 is 1448.
    $css = rhythmCss();

    expect(2 * 2 * 128 + 5 * 2 * 80 + 1 * 2 * 68)->toBe(1448)
        ->and(8 * 2 * 96)->toBe(1536)
        ->and($css)->toContain('is 1448 — 88px less');
});

it('keeps every section that carries something of its own', function () {
    // The cut is one duplicated row, not a cull. Everything that holds content
    // the page does not otherwise show is still here.
    $home = homeView();

    // Two of these are renamed rather than removed, and the names are the
    // point of the change in both cases. "ANNOUNCEMENT TICKER" became
    // "LATEST NOTICE" when the strip stopped crawling and started stating one
    // notice. "NEWS MOSAIC" became "NEWS, NOTICES & EVENTS" when the notice
    // board moved in beside the mosaic. A marker that still said ticker and
    // mosaic would send the next reader to the wrong part of the file.
    foreach (['LATEST NOTICE', 'PLINTH (stats)', 'IDENTITY / WELCOME',
        'LEADERSHIP MESSAGES', 'NEWS, NOTICES & EVENTS', 'NOTICE BOARD',
        'ACADEMICS INDEX', 'RESEARCH',
        'NOTABLE ALUMNI', 'GALLERY', 'CTA'] as $section) {
        expect($home)->toContain($section);
    }
});
