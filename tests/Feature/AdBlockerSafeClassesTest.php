<?php

/**
 * The Adviser's panel rendered perfectly and showed as an empty white box.
 *
 * It took three attempts to find, because it is not a fault the server can
 * see: the HTML was correct, and the browser had the words — it reported them
 * from `innerText` — while giving `.adv-text` and `.adv-label` `display: none`.
 * Nothing in this stylesheet says that. An ad blocker did, because those class
 * names read as advertising, and a very large share of visitors run one.
 *
 * Note which ones survived: `.adv-panel`, `.adv-portrait`, `.adv-name`,
 * `.adv-role`, `.adv-foot`. The filters go after the names advertising
 * actually uses — "text" and "label" on something called "adv" — so a whole
 * component can be gutted while its wrapper stands, which is exactly what
 * makes it look like a rendering bug rather than a blocked element.
 *
 * The class names are the fix. Nobody can ask a visitor to turn their blocker
 * off, and a site that needs them to is broken.
 */
it('gives nothing a class name that reads as advertising', function () {
    $offenders = [];

    $roots = [resource_path('views'), resource_path('css')];

    foreach ($roots as $root) {
        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root));

        foreach ($iterator as $file) {
            if (! $file->isFile() || ! preg_match('/\.(blade\.php|css)$/', $file->getFilename())) {
                continue;
            }

            $contents = file_get_contents($file->getPathname());

            // Class names, in markup and in stylesheets alike, that begin with
            // the tokens the filter lists are built around.
            preg_match_all('/[."\s](ad|ads|adv|advert|advertisement|banner|sponsor|promo)[-_][a-z0-9-]+/i', $contents, $matches);

            foreach ($matches[0] as $match) {
                $offenders[] = str_replace(resource_path().'/', '', $file->getPathname()).': '.trim($match, '." ');
            }
        }
    }

    expect(array_unique($offenders))->toBe([], implode("\n", array_unique($offenders))
        ."\n\nThese are eaten by ad blockers. Rename them — the Adviser's panel was invisible "
        .'to every visitor running one, and looked like a rendering fault.');
});

it('keeps the names the Adviser panel was renamed to out of the stylesheet', function () {
    // The panel itself is gone — it drew the adviser card above the deans,
    // and that card was taken off at the owner's request. Its classes went
    // with it, which is the outcome this test wanted anyway.
    //
    // Worth keeping as a tombstone: "adv-" is a prefix every filter list
    // eats, the panel was invisible to anyone running a blocker and looked
    // like a rendering fault, and the next person to name something in this
    // area should not reach for it again.
    $css = file_get_contents(base_path('resources/css/app.css'));

    foreach (['adv-text', 'adv-label', 'adv-panel', 'adv-name', 'adv-portrait'] as $gone) {
        expect($css)->not->toContain($gone);
    }

    expect(file_exists(resource_path('views/components/site/advisor-card.blade.php')))->toBeFalse();
});
