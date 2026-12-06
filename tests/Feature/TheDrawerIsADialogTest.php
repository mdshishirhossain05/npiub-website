<?php

use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * The mobile drawer had four of the five things a dialog needs and was missing
 * the one that matters most to a keyboard.
 *
 * It closed on Escape, it closed on the backdrop, it told a screen reader
 * whether it was open through aria-expanded, and it locked the page behind it
 * from scrolling. What it never did was hold focus. Tab from the open drawer
 * went past the close button, into the masthead, and then into every link on
 * the page underneath — a page the drawer was covering. On a phone with a
 * keyboard, or with a screen reader, you were reading a page you could not see
 * and could not get back out of except by guessing at Escape.
 *
 * aria-modal is the other half. x-trap stops the Tab key leaving; it does not
 * stop a screen reader's own reading cursor, which walks the accessibility
 * tree rather than the focus order. aria-modal takes everything outside the
 * dialog out of that tree.
 */
it('holds focus inside the open drawer and gives it back on close', function () {
    $navbar = file_get_contents(resource_path('views/components/site/navbar.blade.php'));

    // x-trap does three jobs at once: focus in on open, Tab contained while
    // open, focus back to the trigger on close.
    expect($navbar)->toContain('x-trap="open"');
});

it('says the drawer is a dialog, not a panel the page shows through', function () {
    $navbar = file_get_contents(resource_path('views/components/site/navbar.blade.php'));

    expect($navbar)->toContain('role="dialog"')
        ->and($navbar)->toContain('aria-modal="true"')
        // A dialog needs a name of its own once role="dialog" has taken the
        // navigation landmark's place.
        ->and($navbar)->toContain('aria-label="Mobile menu"');
});

it('points the burger at the thing it opens', function () {
    $navbar = file_get_contents(resource_path('views/components/site/navbar.blade.php'));

    // aria-expanded said open or shut; it never said open or shut *what*.
    expect($navbar)->toContain('aria-controls="mobile-nav"')
        ->and($navbar)->toContain('id="mobile-nav"');
});

it('keeps the ways out that already worked', function () {
    // These were right before this change and are the reason the drawer was
    // usable at all. A regression here would be worse than the fault fixed.
    $navbar = file_get_contents(resource_path('views/components/site/navbar.blade.php'));

    expect($navbar)->toContain('@keydown.escape.window="open = false"')
        ->and($navbar)->toContain('class="mnav-backdrop" @click="open = false"')
        ->and($navbar)->toContain("x-effect=\"document.documentElement.classList.toggle('mnav-lock', open)\"");
});

it('renders all of it on a real page', function () {
    // The attributes are no use sitting in a component nobody includes.
    $html = $this->get('/contact')->assertOk()->getContent();

    expect($html)->toContain('aria-controls="mobile-nav"')
        ->and($html)->toContain('id="mobile-nav"')
        ->and($html)->toContain('aria-modal="true"')
        ->and($html)->toContain('x-trap="open"');
});
