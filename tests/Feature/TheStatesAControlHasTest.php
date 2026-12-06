<?php

use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * A hundred and forty-five :hover rules against eleven :focus-visible.
 *
 * So somebody working the site with a keyboard was told thirteen times less
 * than somebody with a mouse — on every link, on every button, and on the
 * Apply button, which is the most important control there is here. The form
 * fields had a ring; nothing else did.
 *
 * And nothing in the file said what a disabled control looks like, while the
 * contact form had no loading state at all: on a slow connection the same
 * message could be sent three times and arrive three times in the office's
 * inbox.
 */
function statesCss(): string
{
    return file_get_contents(base_path('resources/css/app.css'));
}

it('gives a keyboard the same ring a mouse gets a hover', function () {
    $css = statesCss();

    expect($css)->toContain('a:focus-visible,')
        ->and($css)->toContain('button:focus-visible,')
        ->and($css)->toContain('summary:focus-visible,')
        ->and($css)->toMatch('/\[role=.button.\]:focus-visible/');
});

it('changes the ring where green would vanish into the background', function () {
    // The chrome is green and the hero is a photograph.
    $css = statesCss();

    expect($css)->toContain('.site-mast button:focus-visible,')
        ->and($css)->toContain('.site-foot a:focus-visible,')
        ->and($css)->toMatch('/outline-color: var\(--gold-soft\)/');
});

it('says what a disabled control looks like', function () {
    $css = statesCss();

    expect($css)->toMatch('/button:disabled,\s*\n\s*button\[disabled\],/')
        ->and($css)->toMatch('/button:disabled,[^{]*\{[^}]*cursor: not-allowed/')
        // And it must not keep brightening under the pointer.
        ->and($css)->toContain('button:disabled:hover,');
});

it('stops the contact form being sent twice', function () {
    $view = file_get_contents(resource_path('views/pages/contact.blade.php'));

    expect($view)->toContain('x-data="{ sending: false }"')
        ->and($view)->toContain('@submit="sending = true"')
        ->and($view)->toContain(':disabled="sending"')
        // And it says what it is doing while it does it.
        ->and($view)->toContain('Sending…');
});

it('still renders the contact form', function () {
    $html = $this->get('/contact')->assertOk()->getContent();

    expect($html)->toContain('Send message')
        ->and($html)->toContain('sending');
});

it('leaves no interactive element pointing nowhere', function () {
    // The brief is explicit: no decorative buttons that lead nowhere. This
    // passed when it was written; it is here so it keeps passing.
    $dead = [];

    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator(resource_path('views'), FilesystemIterator::SKIP_DOTS)
    );

    foreach ($iterator as $file) {
        if (! str_ends_with($file->getFilename(), '.blade.php')) {
            continue;
        }

        if (preg_match('/<a\b[^>]*href=["\']#["\']/', file_get_contents($file->getPathname()))) {
            $dead[] = $file->getFilename();
        }
    }

    expect($dead)->toBe([]);
});
