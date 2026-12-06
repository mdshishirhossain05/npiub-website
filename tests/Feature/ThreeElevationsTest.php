<?php

/**
 * Fifty-two box-shadows, forty-four of them distinct, and the one token the
 * file already had — --shadow — used twice.
 *
 * Sorted by how far they lifted, the twenty-five drop shadows were plainly
 * three heights with the numbers jittered: 0 24px 48px -28px on one card,
 * 0 24px 50px -30px on the next, 0 26px 56px -38px on a third. Nobody chose
 * those differences. "Excessive shadows" is on the brief's list of the tells
 * of a template, and so is the absence of a shadow token.
 *
 * Three elevations now, and a tint that follows the page: inside a
 * department it becomes that department's own colour, the way --accent-ink
 * already does, so a card lifts in the colour of the page it is on.
 *
 * Rings, inset hairlines, and the shadows that sit on top of a photograph
 * are not elevation. They keep their own values and are not counted here.
 */
function elevationCss(): string
{
    return file_get_contents(base_path('resources/css/app.css'));
}

it('defines three elevations and a tint that follows the page', function () {
    $css = elevationCss();

    expect($css)->toContain('--e-tint: color-mix(in srgb, var(--green) 50%, transparent);')
        ->and($css)->toContain('--e-1: 0 16px 38px -26px var(--e-tint);')
        ->and($css)->toContain('--e-2: 0 24px 50px -30px var(--e-tint);')
        ->and($css)->toContain('--e-3: 0 32px 62px -38px var(--e-tint);')
        // A department's cards lift in its own colour.
        ->and($css)->toMatch('/\.dept \{[^}]*--e-tint: color-mix\(in srgb, var\(--accent\) 52%, transparent\)/');
});

it('leaves no hand-mixed lift on a page surface', function () {
    // What may still be written out: a ring, an inset hairline, the chrome,
    // and anything sitting on a photograph, where the shadow is dark rather
    // than tinted to the page.
    $loose = [];

    preg_match_all('/box-shadow:\s*([^;}]+)/', elevationCss(), $matches);

    foreach ($matches[1] as $value) {
        $value = trim($value);

        // "none" takes a shadow away. Removing one is not mixing one, and a
        // disabled control is entitled to lose its lift.
        $isToken = str_contains($value, 'var(--e-') || $value === 'var(--shadow)' || $value === 'none';
        $isRing = str_starts_with($value, 'inset') || preg_match('/^0 0 0 /', $value);
        // A shadow over a photograph is mixed from black, not from the page.
        $isOnPhoto = (bool) preg_match('/rgba\(\s*(0|9|6|20|15)\s*,/', $value);

        if (! $isToken && ! $isRing && ! $isOnPhoto) {
            $loose[] = $value;
        }
    }

    // The Apply button keeps a lift mixed from its own colour, which is what
    // makes it the one button on the page that looks pressable.
    expect(array_values(array_filter($loose, fn ($v) => ! str_contains($v, '--action'))))->toBe([]);
});

it('keeps a hover a step above its resting state', function () {
    // The point of an elevation scale is the difference between two steps.
    // Flattening a card and its hover onto one token would have lost it.
    //
    // This was written against .counsel-panel, which rested on --e-2 and
    // rose to --e-3. That panel has been deleted with the adviser card it
    // drew, so the example moved to the two cards that still do this: both
    // rest flat and rise to --e-2, and both say so in a transition, which is
    // what makes the step deliberate rather than incidental.
    $css = elevationCss();

    expect($css)->toMatch('/\.rcard:hover \{[^}]*box-shadow: var\(--e-2\)/')
        ->and($css)->toContain('.tchair:hover { box-shadow: var(--e-2); }')
        // Neither rests on one, so the hover is the whole of the lift.
        ->and($css)->not->toMatch('/\.rcard \{[^}]*box-shadow:/')
        ->and($css)->toMatch('/\.tchair \{[^}]*transition: box-shadow/');
});
