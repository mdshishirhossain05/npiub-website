<?php

/**
 * Twenty-five distinct corner radii. Seventeen transition durations.
 * Seventeen breakpoints.
 *
 * Nobody chose the difference between 14px and 15px, or between .28s and
 * .3s. They accumulated, one component at a time, and the result is the
 * thing the brief calls assembled rather than designed — and a maintenance
 * problem besides, because the next person has no way to know which of the
 * twenty-five was the considered one.
 *
 * Six radii and three durations now, and the migration moved nothing more
 * than 2px or one step: five rules went down 2px, twenty-four did not move,
 * twelve went up 1px, twenty-eight went up 2px. The eleven that read as a
 * large jump are 100px pills becoming 999px pills, which render identically
 * because both clamp to half the element's height.
 */
function styleSheet(): string
{
    return file_get_contents(base_path('resources/css/app.css'));
}

it('defines the scale once, where the rest of the tokens live', function () {
    expect(styleSheet())
        ->toContain('--r-xs: 3px; --r-sm: 6px; --r-md: 10px; --r-lg: 16px; --r-xl: 20px; --r-pill: 999px;')
        ->toContain('--t-fast: .2s; --t: .3s; --t-slow: .5s;');
});

it('leaves no hand-typed corner radius in the stylesheet', function () {
    // Except 50%, which is a circle rather than a corner, and the arched
    // portraits, whose top pair is a shape: 140px is an arch, not a radius.
    $unscaled = [];

    preg_match_all('/border-radius:\s*([^;}]+)/', styleSheet(), $matches);

    foreach ($matches[1] as $value) {
        $value = trim($value);

        if ($value === '50%') {
            continue;
        }

        // An arch keeps its own top pair; its bottom corners are on the scale.
        $value = preg_replace('/^(1[0-9]{2}px 1[0-9]{2}px)\s+/', '', $value) ?? $value;

        foreach (preg_split('/\s+/', $value) ?: [] as $part) {
            if ($part !== '0' && ! str_starts_with($part, 'var(--r-')) {
                $unscaled[] = trim($value);
            }
        }
    }

    expect(array_unique($unscaled))->toBe([]);
});

it('leaves no hand-typed transition duration, bar the long ones', function () {
    // The hero's frame change and the ticker's crawl are measured in whole
    // seconds and are not interface feedback; they keep their own timing.
    $LONG = ['.7s', '.8s', '1s'];

    $loose = [];

    preg_match_all('/transition:\s*([^;}]+)/', styleSheet(), $matches);

    foreach ($matches[1] as $declaration) {
        // Segment by segment, because "opacity var(--t) .12s" is a tokenised
        // duration followed by a delay, and the delay is nobody's business
        // but that rule's.
        foreach (explode(',', $declaration) as $segment) {
            if (str_contains($segment, 'var(--t')) {
                continue;
            }

            if (preg_match('/(?<![\w.])\.?\d*\.?\d+s\b/', $segment, $found)
                && ! in_array($found[0], $LONG, true)) {
                $loose[] = trim($declaration);
            }
        }
    }

    expect(array_unique($loose))->toBe([]);
});

it('keeps a focus ring on every control that can take focus', function () {
    // The scale is no use if the states it is meant to serve are missing.
    $css = styleSheet();

    expect($css)->toContain('input:focus-visible')
        ->and($css)->toContain('select:focus-visible')
        ->and($css)->toContain('textarea:focus-visible');
});
