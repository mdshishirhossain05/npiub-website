<?php

// The palette was lightened because the site read as dull, and the dullest
// thing in it was the gold — which had been darkened in the first place so that
// gold *text* would meet the contrast rules. That darkening worked: the old
// gold reached 4.66:1 on the old band and was perfectly readable. It was ugly,
// not illegible, and the case for changing it is aesthetic.
//
// Which is exactly why brightening it needed care rather than confidence. The
// new metallic gold reaches 2.16:1 as text — it would have been a real
// regression, traded for a prettier page, and nothing in the build would have
// said so. So the gold split in two: ornament, which nobody reads, and the
// labels, which moved to the deep green at 5.90:1.
//
// Every pair that ends up as text on a background is checked here against the
// 4.5:1 that normal-sized text is meant to meet, so the next person to brighten
// something is told what it costs.

/** The light-theme tokens, read from the stylesheet rather than copied here. */
function paletteTokens(): array
{
    $css = file_get_contents(base_path('resources/css/app.css'));

    // The first :root block is the light theme; the dark ones come after it.
    $start = strpos($css, ':root {');
    $block = substr($css, $start, strpos($css, '}', $start) - $start);

    preg_match_all('/--([a-z0-9-]+):\s*(#[0-9a-fA-F]{6})/', $block, $matches, PREG_SET_ORDER);

    $tokens = [];
    foreach ($matches as $match) {
        $tokens[$match[1]] = $match[2];
    }

    return $tokens;
}

/**
 * The dark-theme tokens, over the light ones it does not redefine.
 *
 * The pairs below were written for the light theme, which was the whole of
 * the site when they were written. A token can pass in one scheme and fail in
 * the other — --green does exactly that — so both are read now.
 */
function paletteTokensDark(): array
{
    $css = file_get_contents(base_path('resources/css/app.css'));

    $start = strpos($css, ":root[data-theme='dark']");
    $block = substr($css, $start, strpos($css, '}', $start) - $start);

    preg_match_all('/--([a-z0-9-]+):\s*(#[0-9a-fA-F]{6})/', $block, $matches, PREG_SET_ORDER);

    $tokens = [];
    foreach ($matches as $match) {
        $tokens[$match[1]] = $match[2];
    }

    return array_merge(paletteTokens(), $tokens);
}

/** Relative luminance, as the contrast rules define it. */
function luminance(string $hex): float
{
    $channels = array_map(
        function (int $value): float {
            $c = $value / 255;

            return $c <= 0.03928 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4;
        },
        [
            hexdec(substr($hex, 1, 2)),
            hexdec(substr($hex, 3, 2)),
            hexdec(substr($hex, 5, 2)),
        ]
    );

    return 0.2126 * $channels[0] + 0.7152 * $channels[1] + 0.0722 * $channels[2];
}

function contrast(string $foreground, string $background): float
{
    $a = luminance($foreground);
    $b = luminance($background);

    return (max($a, $b) + 0.05) / (min($a, $b) + 0.05);
}

it('reads the palette out of the stylesheet', function () {
    // If this stops finding the tokens, every assertion below is passing on an
    // empty array and proving nothing.
    $tokens = paletteTokens();

    expect($tokens)->toHaveKeys([
        'ground', 'ground-2', 'surface', 'ink', 'ink-soft', 'muted', 'line',
        'green', 'gold', 'gold-ink', 'action',
    ]);
});

it('keeps every colour that carries text readable', function (string $text, string $behind, float $least) {
    // In both schemes. These pairs were written when the light theme was the
    // whole of the site, and a token can pass in one and fail in the other.
    foreach ([paletteTokens(), paletteTokensDark()] as $tokens) {
        expect(contrast($tokens[$text], $tokens[$behind]))->toBeGreaterThanOrEqual($least);
    }
})->with([
    // Body copy and headings, on both the page ground and the banded ground.
    ['ink', 'ground', 4.5],
    ['ink', 'ground-2', 4.5],
    ['ink-soft', 'ground', 4.5],
    ['ink-soft', 'ground-2', 4.5],
    ['muted', 'ground', 4.5],
    ['muted', 'surface', 4.5],
    // The small-caps labels — the line above every page heading among them.
    // The pair that would have broken had the labels kept the brighter gold.
    ['gold-ink', 'ground', 4.5],
    ['gold-ink', 'ground-2', 4.5],
    ['gold-ink', 'surface', 4.5],
    // Links.
    ['green', 'ground', 4.5],
    ['green', 'surface', 4.5],
]);

it('keeps white legible on the chrome', function (string $chrome) {
    // The masthead, the ticker, the utility strip and the footer all carry
    // text on it. The token is still called --navy; what it holds is the
    // crest green now, because a chrome in one family with the pages below it
    // is what stopped the site reading as two colour schemes stapled
    // together. The check is the same either way, and a lighter chrome is the
    // change somebody will eventually want.
    foreach ([paletteTokens(), paletteTokensDark()] as $tokens) {
        expect(contrast('#ffffff', $tokens[$chrome]))->toBeGreaterThanOrEqual(4.5);
    }
})->with(['navy', 'navy-deep']);

it('keeps the Apply button legible now that it is brighter', function () {
    // White on the action green. Brightening the button spent some of its
    // margin — 5.4:1 before, and it must still clear the line.
    foreach ([paletteTokens(), paletteTokensDark()] as $tokens) {
        expect(contrast('#ffffff', $tokens['action']))->toBeGreaterThanOrEqual(4.5);
    }
});

it('does not let the ornamental gold be used as text', function () {
    // --gold is now bright enough to be a real gold and too bright to read.
    // The split only holds while the labels keep taking --gold-ink, so the
    // most visible one is checked by name: the line above every page heading.
    $css = file_get_contents(base_path('resources/css/app.css'));

    $start = strpos($css, '.glabel {');
    $rule = substr($css, $start, strpos($css, '}', $start) - $start);

    expect($rule)->toContain('var(--gold-ink)')
        ->and($rule)->not->toContain('color: var(--gold);');
});

it('leaves the page ground lighter than the band it sits beside', function () {
    // The band is a tint of the page, not a different material. If they ever
    // cross over, every hero on the site inverts.
    $tokens = paletteTokens();

    expect(luminance($tokens['ground']))->toBeGreaterThan(luminance($tokens['ground-2']))
        ->and(luminance($tokens['surface']))->toBeGreaterThan(luminance($tokens['ground']));
});

it('keeps every rule that sets a colour on a background readable, in both schemes', function () {
    // The list above is the pairs somebody thought of. This is every rule in
    // the file, resolved in both schemes — so a new rule that pairs white
    // with a token that goes light in the dark fails here rather than on
    // somebody's screen. It found three that did.
    //
    // It reaches the rules at the top level of the file, which is where the
    // colours are set. A rule nested in an @media block is layout at almost
    // every occurrence, and all three faults were top-level.
    $css = file_get_contents(base_path('resources/css/app.css'));

    $schemes = ['light' => paletteTokens(), 'dark' => paletteTokensDark()];

    $resolve = function (string $value, array $tokens): ?string {
        $value = trim($value);

        if (preg_match('/^var\(--([a-z0-9-]+)\)$/', $value, $m)) {
            return $tokens[$m[1]] ?? null;
        }

        if (preg_match('/^#[0-9a-fA-F]{6}$/', $value)) {
            return $value;
        }

        return match ($value) {
            '#fff', 'white' => '#ffffff',
            '#000', 'black' => '#000000',
            default => null,
        };
    };

    $failures = [];

    preg_match_all('/([^{}]+)\{([^{}]*)\}/', $css, $rules, PREG_SET_ORDER);

    foreach ($rules as [, $selector, $body]) {
        $selector = trim(preg_replace('/\s+/', ' ', $selector) ?? '');

        if (str_starts_with($selector, '@') || str_starts_with($selector, ':root')) {
            continue;
        }

        if (! preg_match('/(?:^|;)\s*background(?:-color)?:\s*([^;]+)/', $body, $bg)) {
            continue;
        }

        if (! preg_match('/(?:^|;)\s*color:\s*([^;]+)/', $body, $fg)) {
            continue;
        }

        foreach ($schemes as $scheme => $tokens) {
            $background = $resolve($bg[1], $tokens);
            $foreground = $resolve($fg[1], $tokens);

            if (! $background || ! $foreground) {
                continue;
            }

            $ratio = contrast($foreground, $background);

            if ($ratio < 4.5) {
                $failures[] = sprintf('%s [%s] %.2f:1', $selector, $scheme, $ratio);
            }
        }
    }

    expect($failures)->toBe([]);
});

it('does not fill a surface with the token that goes light in the dark', function () {
    // --green is a dark green on a light page and a light green on a dark
    // one: right for text, wrong for a filled surface. White on it is 6.59:1
    // in the light scheme and 2.54:1 in the dark one, and three rules filled
    // something with it. --action is dark in both.
    $css = file_get_contents(base_path('resources/css/app.css'));

    expect($css)->not->toContain('background: var(--green); color: #fff')
        ->and($css)->toContain('.ofc-member:hover .ofc-member-btn { background: var(--action);')
        // The one exception: a white pill floating over a photograph rather
        // than over the page, so it keeps the white and takes a green that is
        // the same value in both schemes.
        ->and($css)->toContain('background: #fff; color: var(--green-deep);');
});
