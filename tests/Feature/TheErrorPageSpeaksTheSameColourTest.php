<?php

/**
 * 500, 503 and 419 are rendered by a page that loads no stylesheet. That is
 * deliberate and right: those codes mean something is already broken, and
 * asking for menus and settings at that moment turns an error page into a
 * second error. The cost is that its colours are written out by hand, and a
 * page nobody sees until something has gone wrong is exactly the page that
 * drifts.
 *
 * It had drifted on every value it held:
 *
 *   --ink    #0a0a0a   where the site's is #14201a, a black warmed to green
 *   --green  #0f8550   where the site's is #0d6b3c
 *   --muted  #64748b   which is Tailwind's slate-500 — a *blue* grey, in a
 *                      site whose greys all lean green
 *
 * and the background was flat #fff against the site's #f7faf6. One default
 * colour out of a framework's palette is the whole tell the brief is about.
 *
 * The font stack led with 'Inter', which could never arrive: @fontsource/inter
 * is declared in package.json and imported nowhere, and this page would not
 * load it if it were.
 *
 * So the values are the site's own now, and this test reads them out of
 * app.css rather than repeating them, so that changing the site's palette and
 * forgetting this page fails here instead of on somebody's 500.
 */
/** @return array<string, string> token => value, from one block of app.css */
function paletteBlock(string $opener): array
{
    $css = file_get_contents(base_path('resources/css/app.css'));

    $start = strpos($css, $opener);
    $block = substr($css, $start, strpos($css, '}', $start) - $start);

    $tokens = [];

    foreach (['ground', 'ink', 'muted', 'green', 'action', 'action-hover'] as $name) {
        // "--action:" must not match "--action-hover:", hence the colon.
        preg_match('/--'.preg_quote($name, '/').':\s*([^;]+);/', $block, $match);
        $tokens[$name] = trim($match[1] ?? '');
    }

    return $tokens;
}

function errorLayout(): string
{
    return file_get_contents(resource_path('views/errors/layout.blade.php'));
}

/**
 * Only what the browser is served.
 *
 * The Blade comment above that <style> block names the four wrong colours it
 * replaced, which is the point of writing it down — and it made the first
 * version of this test fail on its own documentation. The question is what the
 * page paints with, so the question is asked of the stylesheet alone.
 */
function errorStyles(): string
{
    preg_match('/<style>(.*?)<\/style>/s', errorLayout(), $match);

    return $match[1] ?? '';
}

it('paints the error page in the site\'s own colours', function () {
    $layout = errorStyles();

    foreach (paletteBlock(':root {') as $name => $value) {
        expect($value)->not->toBe('', "app.css has no --{$name}");
        expect($layout)->toContain("--{$name}:{$value};");
    }
});

it('does not leave a dark-themed reader a sheet of white', function () {
    $layout = errorStyles();

    expect($layout)->toContain('@media (prefers-color-scheme: dark)');

    foreach (paletteBlock(":root[data-theme='dark'] {") as $name => $value) {
        expect($layout)->toContain("--{$name}:{$value};");
    }
});

it('names no font it cannot load', function () {
    // Nothing is fetched by this page, so the stack has to be fonts the
    // machine already has.
    $layout = errorStyles();

    expect($layout)->not->toContain("'Inter'")
        ->and($layout)->toContain('font-family: system-ui');
});

it('keeps the colours that were wrong from coming back', function () {
    $layout = errorStyles();

    foreach (['#0a0a0a', '#0f8550', '#64748b', '#0c6b41'] as $wrong) {
        expect($layout)->not->toContain($wrong);
    }
});

it('is used by the three codes that cannot trust the real layout', function () {
    foreach (['419', '500', '503'] as $code) {
        expect(file_get_contents(resource_path("views/errors/{$code}.blade.php")))
            ->toContain('errors.layout');
    }

    // 403 and 404 happen while the site is healthy and keep the real layout,
    // with the real menus. That difference is the point of this file.
    foreach (['403', '404'] as $code) {
        expect(file_get_contents(resource_path("views/errors/{$code}.blade.php")))
            ->not->toContain('errors.layout');
    }
});
