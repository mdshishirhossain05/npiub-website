<?php

/**
 * Ninety-eight distinct font sizes across three hundred and twenty-one
 * declarations, and no token for any of them.
 *
 * Between .72rem and .88rem there were ten of them — .72, .74, .76, .78,
 * .80, .82, .84, .85, .86, .88 — inside a sixth of a rem. Nobody chose
 * those differences. It was a continuum rather than a scale, and the brief
 * opens its typography section by calling this the most important area of
 * the work.
 *
 * Ten steps now, from a small-caps label to a heading, and 266 declarations
 * fold onto them. The migration moved almost nothing: 154 of 270 uses moved
 * less than half a pixel at a 16px root, and seven moved a pixel or more.
 *
 * Nothing above 1.95rem is on the scale. Those are the display sizes,
 * chosen one at a time for the place they sit, which is what art direction
 * is — and the twenty-seven responsive clamp() headings with them.
 */
function typeCss(): string
{
    return file_get_contents(base_path('resources/css/app.css'));
}

it('defines a scale rather than a continuum', function () {
    expect(typeCss())
        ->toContain('--fs-3xs: .6rem; --fs-2xs: .68rem; --fs-xs: .76rem; --fs-sm: .86rem;')
        ->toContain('--fs-base: .95rem; --fs-md: 1.06rem; --fs-lg: 1.2rem; --fs-xl: 1.35rem;')
        ->toContain('--fs-2xl: 1.55rem; --fs-3xl: 1.9rem;');
});

it('leaves no hand-typed size in the range the scale covers', function () {
    // Above 1.95rem a size is a display choice, not interface text, and
    // clamp() carries its own responsive behaviour.
    $OFF_SCALE_ON_PURPOSE = ['1.97rem', '1.125rem', '1.02rem'];

    $loose = [];

    preg_match_all('/font-size:\s*([^;}]+)/', typeCss(), $matches);

    foreach ($matches[1] as $value) {
        $value = trim($value);

        if (str_starts_with($value, 'var(--fs-') || str_starts_with($value, 'clamp')) {
            continue;
        }

        if (! preg_match('/^([\d.]+)rem$/', $value, $m) || (float) $m[1] > 1.95) {
            continue;
        }

        if (! in_array($value, $OFF_SCALE_ON_PURPOSE, true)) {
            $loose[] = $value;
        }
    }

    expect(array_unique($loose))->toBe([]);
});

it('keeps the two sizes that were decided rather than inherited', function () {
    // The university's name in the masthead is the most identity-bearing
    // piece of type on the site, and the reading size was measured at 67
    // characters a line. A scale governs what nobody chose; it does not get
    // to overrule what somebody did.
    $css = typeCss();

    // 1.97rem, up from 1.72rem when the face became Newsreader. Held on
    // .mast-title as --wm rather than written into the rule, because the second line of the name is sized as a fraction of
    // it and the number has to live in one place for that to stay true.
    expect($css)->toMatch('/\.mast-title \{[^}]*--wm: 1\.97rem/')
        ->and($css)->toMatch('/\.mast-title \.wm \{[^}]*font-size: var\(--wm\)/')
        ->and($css)->toContain('.prose.prose-reading { font-size: 1.125rem; line-height: 1.75; }')
        // And each says so where it is set, so the next person does not
        // "tidy" it onto the scale.
        ->and($css)->toContain("Off the scale on purpose: this is the university's name")
        ->and($css)->toContain('Off the scale on purpose: 18px, measured at 67 characters');
});

it('sizes the masthead subtitle to the name above it rather than to the scale', function () {
    // It used to take --fs-xs, which is where it belonged while it was an
    // ordinary small line. It is not one: "North Pacific International
    // University of Bangladesh" is the name above written out in full, and it
    // is set to end exactly where the short name ends.
    //
    // That was done by justifying it to the width — text-align-last, the only
    // thing that stretches a line with no line after it — and justification
    // buys the alignment by opening the word gaps, so the line read as a
    // caption stretched to fit. It is sized to fit instead: a fraction of the
    // name's own size, which is a number the scale has no opinion about
    // because it is not a choice about reading size at all, it is a fitting.
    //
    // So this asserts the fitting, not a token: the size is derived from --wm,
    // and the stretching is gone.
    $css = typeCss();

    expect($css)->toMatch('/\.mast-title \.wm-sub \{[^}]*font-size: calc\(var\(--wm\) \* \.4824\)/')
        ->and($css)->not->toMatch('/\.mast-title \.wm-sub \{[^}]*text-align-last: justify/')
        // And the reasoning is written where the number is, because a bare
        // .4824 is exactly the kind of thing a later reader rounds off.
        ->and($css)->toContain('.4824 is measured, not guessed');
});
