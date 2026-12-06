<?php

/**
 * Seven dead things, found by asking the repository what nothing points at.
 *
 * Six Blade components — ui.button, ui.stat, ui.badge, ui.card, brand.motif
 * and cards.program-card — plus brand.logo, which drew the crest at a size
 * nothing asked for. Not one of them was written in a single template. They
 * are the ordinary silt of a rebuild: a component made early, replaced by a
 * better one later, and never deleted because deleting feels riskier than
 * leaving. It is not. Every one of them is a thing a future editor can read,
 * copy, and spread a pattern the site stopped using.
 *
 * And four font packages. @fontsource/hind-siliguri, inter, source-serif-4
 * and space-grotesk were in package.json and imported nowhere, so they were
 * downloaded by every install and shipped in nothing. Removing them produced
 * a byte-identical build: the same 121 assets, the same content hashes, the
 * same manifest. That is the proof they contributed nothing — the only proof
 * worth having, and one this container could actually run.
 *
 * 'Inter' had left one trace. The standalone error page named it first in its
 * font stack, so 500, 503 and 419 asked for a face that was never loaded and
 * could not have been, since that page fetches no stylesheet at all. See
 * TheErrorPageSpeaksTheSameColourTest.
 */
it('leaves no Blade component that nothing uses', function () {
    $unused = [];

    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator(resource_path('views/components'), FilesystemIterator::SKIP_DOTS)
    );

    foreach ($iterator as $file) {
        if (! str_ends_with($file->getFilename(), '.blade.php')) {
            continue;
        }

        // resources/views/components/ui/field.blade.php -> ui.field -> <x-ui.field
        $name = str_replace(
            ['/', '.blade.php'],
            ['.', ''],
            str_replace(resource_path('views/components').'/', '', $file->getPathname())
        );

        $used = false;

        foreach (everyTemplateForComponents() as $source) {
            if (preg_match('/<x-'.preg_quote($name, '/').'\b/', $source)) {
                $used = true;
                break;
            }
        }

        if (! $used) {
            $unused[] = $name;
        }
    }

    expect($unused)->toBe([]);
});

/** @return list<string> the source of every .blade.php under resources/views */
function everyTemplateForComponents(): array
{
    static $sources = null;

    if ($sources !== null) {
        return $sources;
    }

    $sources = [];

    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator(resource_path('views'), FilesystemIterator::SKIP_DOTS)
    );

    foreach ($iterator as $file) {
        if (str_ends_with($file->getFilename(), '.blade.php')) {
            $sources[] = file_get_contents($file->getPathname());
        }
    }

    return $sources;
}

it('keeps the seven deleted components deleted', function () {
    foreach ([
        'ui/button', 'ui/stat', 'ui/badge', 'ui/card',
        'brand/motif', 'brand/logo', 'cards/program-card',
    ] as $path) {
        expect(file_exists(resource_path("views/components/{$path}.blade.php")))
            ->toBeFalse("components/{$path}.blade.php is back");
    }
});

it('declares no font it does not import', function () {
    $declared = array_keys(
        json_decode(file_get_contents(base_path('package.json')), true)['dependencies'] ?? []
    );
    // Both scopes: Newsreader comes from @fontsource-variable, because the
    // optical-size axis that gives the hero its display cut is only in the
    // variable files.
    $declared = array_values(array_filter(
        $declared,
        fn ($p) => str_starts_with($p, '@fontsource/') || str_starts_with($p, '@fontsource-variable/')
    ));

    $js = file_get_contents(resource_path('js/app.js'));

    $neverImported = array_values(array_filter(
        $declared,
        fn ($package) => ! str_contains($js, "import '{$package}/")
    ));

    expect($neverImported)->toBe([])
        // Three families, which is the whole typographic system: Newsreader and
        // Public Sans for Latin, a serif and a sans, and Tiro Bangla covering
        // both roles in Bangla.
        //
        // It was four, a serif and a sans in each script. Tiro Bangla ships
        // one weight, so there is no second Bangla face to be the sans — and
        // nothing is lost by that, because a second one would have been the
        // same single weight under another name. body sets font-synthesis so
        // the missing weights are drawn rather than faked.
        ->and($declared)->toHaveCount(3);
});
