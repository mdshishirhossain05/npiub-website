<?php

/**
 * The footer's text was five hand-written blue-greys.
 *
 * They date from a navy chrome. The chrome is the crest green now — that
 * change was made so the site would stop reading as two colour families
 * stapled together — and the footer was still speaking the old one, in
 * values typed into the markup where nothing would ever check them.
 *
 * Four of the five were under 4.5:1 on the light scheme's footer: the column
 * headings and the copyright line at 4.02, the sub-name under the crest at
 * 4.35, the credit at 4.40. All of it small text, so 4.5 is the line.
 *
 * The sweep in PaletteContrastTest could not see any of it, because those
 * rules set a colour and inherit the background from the footer above them.
 * This file is that blind spot, closed where it actually bit — and it uses
 * that file's own luminance maths rather than writing a third copy.
 */

/** color-mix(in srgb, $a $percent%, $b), which is how the chrome text is made. */
function srgbMix(string $a, int $percent, string $b): string
{
    $channel = fn (string $hex, int $offset): int => (int) hexdec(substr(ltrim($hex, '#'), $offset, 2));

    $out = '#';

    foreach ([0, 2, 4] as $offset) {
        $value = $channel($a, $offset) * ($percent / 100)
            + $channel($b, $offset) * (1 - $percent / 100);

        $out .= str_pad(dechex((int) round($value)), 2, '0', STR_PAD_LEFT);
    }

    return $out;
}

it('writes no colour into the footer that the stylesheet has not defined', function () {
    // This is the whole fault in one line. A hex typed into the markup is a
    // colour nothing checks and nothing updates when the chrome changes.
    $footer = file_get_contents(resource_path('views/components/site/footer.blade.php'));

    expect($footer)->not->toMatch('/#[0-9a-fA-F]{6}/')
        ->and($footer)->toContain('text-[color:var(--on-chrome)]')
        ->and($footer)->toContain('text-[color:var(--on-chrome-soft)]');
});

it('gives the column headings a colour that clears the line', function () {
    // .site-foot h2 was #7e8ab0: 4.02:1 on the light footer, at .72rem.
    $css = file_get_contents(base_path('resources/css/app.css'));

    expect($css)->toMatch('/\.site-foot h2 \{[^}]*color: var\(--on-chrome-soft\)/')
        ->and($css)->not->toContain('color: #7e8ab0');
});

it('keeps the text on the chrome readable, in both schemes', function () {
    // The two tokens are mixed from the chrome itself, so they follow it —
    // including a colour an administrator picks in the panel. The mix is
    // recomputed here rather than trusted: 20% for --on-chrome, 32% for
    // --on-chrome-soft, as :root defines them.
    foreach ([paletteTokens(), paletteTokensDark()] as $tokens) {
        $ground = $tokens['navy-deep'];

        foreach ([20, 32] as $percent) {
            expect(contrast(srgbMix($ground, $percent, '#ffffff'), $ground))
                ->toBeGreaterThanOrEqual(4.5);
        }
    }
});

it('still names every group the footer is meant to have', function () {
    // Identity, academic links, offices, contact, and the policy line. The
    // colours changed; the structure was already right and must stay.
    $footer = file_get_contents(resource_path('views/components/site/footer.blade.php'));

    foreach (['Explore', 'Offices', 'Contact', 'All rights reserved', 'Privacy', 'Terms'] as $group) {
        expect($footer)->toContain($group);
    }
});
