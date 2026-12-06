<?php

/**
 * A text token used as a surface.
 *
 * The scrim over a gallery photograph on hover carries a white magnifier — the
 * one control the cell has. It was mixed from --ink, which is a *text* token:
 * near-black on paper, near-white in the dark scheme. So in dark mode it
 * painted a white wash over the photograph and left a white icon on it,
 * invisible, in the scheme where somebody is most likely to be looking at
 * photographs in the first place.
 *
 * This is a whole class of fault rather than one slip, and it is quiet: every
 * such rule looks right in the scheme it was written in. The second test here
 * is the one that matters — it fails on the next one somebody writes.
 */
function scrimCss(): string
{
    return file_get_contents(base_path('resources/css/app.css'));
}

it('darkens the photograph in both schemes, not just the light one', function () {
    // A token was the wrong shape of answer here, not merely the wrong token.
    // A photograph is as light or as dark as it happens to be whichever scheme
    // the page is in; the scrim's job is to darken it enough for white to
    // read, and that job does not change with the theme. Checked in a browser
    // in both: the gradient and the icon come out identical.
    $css = scrimCss();

    expect($css)->toMatch('/\.gal-zoom \{[^}]*background: linear-gradient\(0deg, rgba\(6,18,12,\.58\), rgba\(6,18,12,\.08\)\)/')
        ->and($css)->not->toMatch('/\.gal-zoom \{[^}]*background:[^;]*var\(--ink\)/');
});

it('never paints a surface with a token meant for text', function () {
    // --ink, --ink-soft and --muted invert between the schemes, because text
    // has to. Anything that uses one as a background inverts with them, and
    // whatever sits on it was coloured for the other scheme.
    //
    // Surfaces have their own tokens — --surface, --ground, --ground-2,
    // --navy — which stay surfaces in both. A scrim over a photograph takes a
    // literal instead, as every other scrim in this file does.
    $offenders = [];

    foreach (explode("\n", scrimCss()) as $number => $line) {
        if (! preg_match('/background(-color)?:[^;]*var\(--(ink|ink-soft|muted)\b/', $line)) {
            continue;
        }

        $offenders[] = ($number + 1).': '.trim(substr($line, 0, 90));
    }

    expect($offenders)->toBe([]);
});
