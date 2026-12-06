<?php

/**
 * A pass over the site against WCAG 2.2 AA, done by measuring rather than by
 * reading: every form control in every template, every heading sequence,
 * every image, and the targets that have to be big enough to hit.
 *
 * The colours are next door, in PaletteContrastTest, which already owned
 * that question and now asks it of every rule rather than of a list.
 */
/** @return list<string> every .blade.php under resources/views */
function everyTemplate(): array
{
    $files = [];

    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator(resource_path('views'), FilesystemIterator::SKIP_DOTS)
    );

    foreach ($iterator as $file) {
        if (str_ends_with($file->getFilename(), '.blade.php')) {
            $files[] = $file->getPathname();
        }
    }

    sort($files);

    return $files;
}

it('gives every form control a name that is not a placeholder', function () {
    // A placeholder is gone the moment somebody types, and is not reliably
    // announced before that. Two search fields had nothing else.
    $unnamed = [];

    foreach (everyTemplate() as $path) {
        $source = file_get_contents($path);

        preg_match_all('/<label\b[^>]*\bfor=["\']([^"\']+)/', $source, $labels);
        $labelled = $labels[1];

        // The field component renders <label for="{{ $name }}"> for its slot.
        preg_match_all('/<x-ui\.field\b[^>]*\bname=["\']([^"\']+)/', $source, $fields);
        $labelled = array_merge($labelled, $fields[1]);

        preg_match_all('/<(input|select|textarea)\b([^>]*)>/s', $source, $controls, PREG_SET_ORDER);

        foreach ($controls as [$tag, , $attributes]) {
            if (preg_match('/type=["\'](hidden|submit|button|reset)["\']/', $attributes)) {
                continue;
            }

            if (str_contains($attributes, 'aria-hidden="true"')) {
                continue;
            }

            $named = str_contains($attributes, 'aria-label')
                || str_contains($attributes, 'aria-labelledby')
                || (preg_match('/\bid=["\']([^"\']+)/', $attributes, $id) && in_array($id[1], $labelled, true));

            if (! $named) {
                $unnamed[] = basename($path).': '.trim(preg_replace('/\s+/', ' ', $tag) ?? '');
            }
        }
    }

    expect($unnamed)->toBe([]);
});

it('hides the robot trap from a screen reader as well as from the eye', function () {
    // A field nobody should fill, with no label, announced to somebody who
    // cannot see that it is hidden.
    foreach ([
        resource_path('views/pages/contact.blade.php'),
        resource_path('views/livewire/admission-inquiry-form.blade.php'),
    ] as $path) {
        expect(file_get_contents($path))
            ->toMatch('/name=["\']website["\'][^>]*aria-hidden="true"|wire:model="website"[^>]*aria-hidden="true"/');
    }
});

it('puts a search field in a search landmark', function () {
    foreach ([
        resource_path('views/livewire/site-search.blade.php'),
        resource_path('views/livewire/faculty-directory.blade.php'),
        resource_path('views/components/ui/filter-search.blade.php'),
    ] as $path) {
        expect(file_get_contents($path))->toContain('role="search"');
    }
});

it('gives every image an alt attribute, even an empty one', function () {
    $missing = [];

    foreach (everyTemplate() as $path) {
        $source = file_get_contents($path);

        // Blade comments first: one of them discusses <img> in prose.
        $source = preg_replace('/\{\{--.*?--\}\}/s', '', $source) ?? $source;

        // Not <img[^>]*>: that stops at the ">" in "{{ $g->photo }}" and
        // reports half a tag, so an alt written after the first Blade arrow
        // looks missing. The shortest match ending at a ">" that is not an
        // arrow's. This fired as a false alarm the first time the home page
        // put a Blade arrow before an alt.
        foreach (preg_match_all('/<img\b.*?(?<!-)>/s', $source, $tags) ? $tags[0] : [] as $tag) {
            if (! str_contains($tag, 'alt=')) {
                $missing[] = basename($path).': '.substr(trim(preg_replace('/\s+/', ' ', $tag) ?? ''), 0, 80);
            }
        }
    }

    expect($missing)->toBe([]);
});

it('never skips a heading level inside a page', function () {
    $skips = [];

    foreach (everyTemplate() as $path) {
        if (! str_contains($path, '/pages/')) {
            continue;
        }

        preg_match_all('/<h([1-6])\b/', file_get_contents($path), $headings);

        $previous = null;

        foreach ($headings[1] as $level) {
            $level = (int) $level;

            if ($previous !== null && $level > $previous + 1) {
                $skips[] = basename($path).": h{$previous} to h{$level}";
            }

            $previous = $level;
        }
    }

    expect($skips)->toBe([]);
});

it('keeps a target big enough to hit', function () {
    // 2.5.8 asks for 24 by 24. The article's way back was a line of text
    // 21px tall. Padded out and margined back, the way the breadcrumbs
    // already do it, so the target grows and nothing moves.
    $css = file_get_contents(base_path('resources/css/app.css'));

    expect($css)->toMatch('/\.art-back a \{[^}]*padding: 6px 2px; margin: -6px -2px/')
        ->and($css)->toContain('.crumbs a { display: inline-block; padding: 9px 0; margin: -9px 0; }');
});

it('gives the strip a way to stop it, and animates nothing on it', function () {
    // 2.2.2 is a Level A rule: content that starts moving on its own and
    // runs for more than five seconds needs a way to pause it. The strip
    // took the crawl out and stood still for a while; it takes turns again
    // now, at the owner's request, so the rule applies and is met: a pause
    // button, a hold while a pointer or focus rests on it, and no turning at
    // all for somebody who asked for less motion.
    $home = file_get_contents(resource_path('views/pages/home.blade.php'));
    $css = file_get_contents(base_path('resources/css/app.css'));

    expect($home)->toContain('class="tk-pause"')
        ->and($home)->toContain('aria-label="Pause notices"')
        ->and($home)->toContain('x-on:focusin="hold()"')
        ->and($css)->not->toContain('tickermove')
        ->and($css)->not->toContain('tkpulse')
        ->and($css)->not->toContain('.ticker-move');

    // The turn is a fade by transition. No rule starts an animation on the
    // strip: nothing travels and nothing blinks. toContain() is variadic in
    // Pest, so the offenders are collected and asserted as a list.
    preg_match_all('/^\.(?:ticker|tk-)[^{\n]*\{([^}]*)\}/m', $css, $rules);

    $animated = array_values(array_filter(
        $rules[0],
        fn (string $rule) => str_contains($rule, 'animation')
    ));

    expect($animated)->toBe([]);
});

it('stops every animation for somebody who has asked for less motion', function () {
    // The hero, the reveals and the gallery badge already stopped. The
    // announcement strip and two pulsing dots did not.
    //
    // Two names have come off this list since: .ticker-move and .tk-dot.
    // Neither was fixed by being stopped harder — the crawl was deleted and
    // the strip's dot stopped blinking for everybody, which is the better
    // answer than motion that only some visitors escape.
    $css = file_get_contents(base_path('resources/css/app.css'));

    // Every rule that stops an animation inside a reduced-motion block.
    preg_match_all('/@media \(prefers-reduced-motion: reduce\)\s*\{(.*?)\n\}/s', $css, $blocks);
    $stopped = implode(' ', $blocks[1]);

    foreach (['.acal-pill-dot', '.galx-badge-dot', '.fh-pic.live', '.fh-words'] as $moving) {
        expect($stopped)->toContain($moving);
    }
});

it('leaves no page template carrying a width of its own', function () {
    // The two measures replaced nine. Two were missed: the masthead's
    // utility strip, which kept mx-auto max-w-[1200px], and Laravel's own
    // starter page, which nothing routed to and which carried the
    // framework's orange brand colours into this repository.
    //
    // What may remain is a `ch` measure — a width stated in characters is a
    // reading decision, not a layout one.
    $offenders = [];

    foreach (everyTemplate() as $path) {
        preg_match_all('/max-w-\[([^\]]+)\]/', file_get_contents($path), $matches);

        foreach ($matches[1] as $width) {
            if (! str_ends_with($width, 'ch')) {
                $offenders[] = basename($path).": max-w-[{$width}]";
            }
        }
    }

    expect($offenders)->toBe([])
        ->and(file_exists(resource_path('views/welcome.blade.php')))->toBeFalse();
});
