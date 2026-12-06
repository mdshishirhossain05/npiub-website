<?php

/**
 * The header hides by scrolling away, and the menu stays because it is the
 * last row of a sticky box parked above the window.
 *
 * Two versions came before this one. The first collapsed the name row from
 * max-height: 200px to 0 — on a row 105px tall, so half of every 420ms
 * transition moved nothing and then the rest dropped. The second translated
 * the whole header up by the height of the rows that go, which was smooth
 * going down and left a white hole coming back up.
 *
 * That hole is a property of the approach, not a slip in it. A sticky header
 * is pinned to the top, so the page below it sits at (header height − scrollY)
 * from the top of the window; a transform moves the header and nothing else.
 * Coming back up, the content rises at the speed of the finger while the
 * header comes down on a 460ms timer, and the background shows through the
 * difference — measured at up to 120px. No threshold fixes it, because a fast
 * flick crosses any threshold mid-animation.
 *
 * So nothing is animated and nothing is displaced. Measured in Chromium at
 * four widths and seventeen scroll positions each, and through a flick to the
 * top: no gap anywhere, and the row that stays lands on exactly 0px.
 */
function scrollCss(): string
{
    return file_get_contents(base_path('resources/css/app.css'));
}

function scrollJs(): string
{
    return file_get_contents(resource_path('js/app.js'));
}

function scrollView(): string
{
    return file_get_contents(resource_path('views/components/site/navbar.blade.php'));
}

it('parks the header above the window instead of moving it', function () {
    $css = scrollCss();

    expect($css)->toContain('.site-mast { position: sticky; top: calc(-1 * var(--mast-hide, 147px)); z-index: 40; }')
        // Scoped to the rules rather than the file: the numbers still appear
        // in the comment above them, which records what was tried and why it
        // left a hole.
        ->and($css)->not->toMatch('/\.site-mast[^{]*\{[^}]*transform:/')
        ->and($css)->not->toMatch('/\.site-mast[^{]*\{[^}]*transition:/')
        ->and($css)->not->toMatch('/\.site-mast\.is-scrolled[^{]*\{/');
});

it('leaves no motion of ours to reduce', function () {
    // The reduced-motion rule turned off a transition this header no longer
    // has. Scrolling is the user's own motion; a sticky header does not
    // animate it, so there is nothing to opt out of.
    expect(scrollCss())->not->toContain('@media (prefers-reduced-motion: reduce) { .site-mast');
});

it('measures the row that stays, not the rows that go', function () {
    // Below 940px the menu row is display:none and the name row carries the
    // burger. Adding up the strip and the name row by name — which is what the
    // previous version did — parks the whole header above the window on a
    // phone and leaves nothing to tap.
    $js = scrollJs();

    expect($js)->toContain('const stay = band && band.offsetHeight ? band : head;')
        ->and($js)->toContain('const next = mast.offsetHeight - (stay ? stay.offsetHeight : 0);')
        ->and($js)->toContain("mast.style.setProperty('--mast-hide', hide + 'px')")
        ->and($js)->toContain('.mast-nav-band')
        ->and($js)->toContain('.mast-head');
});

it('re-measures when the rows can have changed height', function () {
    // The strip drops links below 940px, the menu row disappears, and webfonts
    // land after first paint and move both rows. A header parked at a stale
    // height is wrong by a visible few pixels.
    $js = scrollJs();

    expect($js)->toContain('document.fonts.ready')
        ->and($js)->toContain("addEventListener('resize'");
});

it('no longer drives the header from JavaScript', function () {
    // The class that is left carries a shadow. If it were ever wrong, the
    // shadow would appear a frame early; nothing would move.
    $js = scrollJs();

    expect($js)->toContain("mast.classList.toggle('is-pinned', window.scrollY >= hide)")
        ->and($js)->not->toContain('is-scrolled')
        ->and($js)->not->toContain('y > hide + 40')
        ->and($js)->not->toContain('y < hide - 20');
});

it('hangs the shadow on the class the script still sets', function () {
    expect(scrollCss())->toContain('.site-mast.is-pinned .mast-nav-band { box-shadow:')
        ->and(scrollCss())->not->toContain('.site-mast.is-scrolled .mast-nav-band');
});

it('keeps the strip inside the header, so the three bars go together', function () {
    $view = scrollView();

    $header = strpos($view, '<header class="site-mast" data-mast>');
    $strip = strpos($view, '<div class="u-bar">');
    $close = strpos($view, '</header>');

    expect($header)->not->toBeFalse()
        ->and($strip)->toBeGreaterThan($header)
        ->and($strip)->toBeLessThan($close);
});

it('gives the Alpine scope no box of its own', function () {
    // A sticky element only sticks inside its own parent's box. A wrapper with
    // a box — exactly as tall as the header — carries the header off the
    // screen the moment the page scrolls past it.
    $css = scrollCss();
    $view = scrollView();

    expect($css)->toContain('.mast-scope { display: contents; }')
        ->and($view)->toContain('<div class="mast-scope" x-data="{ open: false }"');
});

it('keeps the drawer a sibling of the header', function () {
    // It was moved out when the header carried a transform, because a
    // transformed ancestor turns a position:fixed descendant into an
    // absolutely positioned one. The transform is gone, but the drawer has no
    // reason to go back inside, and leaving it out keeps the header's contents
    // to the three bars it draws.
    $view = scrollView();

    expect(strpos($view, '{{-- Mobile slide-in drawer'))
        ->toBeGreaterThan(strpos($view, '</header>'));
});
