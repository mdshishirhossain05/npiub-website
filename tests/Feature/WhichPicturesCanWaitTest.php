<?php

/**
 * Thirty-eight of the site's forty-seven images were fetched before first
 * paint, including portraits most readers never scroll to. A department page
 * spent its opening connections on photographs of staff three screens down.
 *
 * Nine carried loading="lazy" already, which is how this was missed for so
 * long: the number looked deliberate. It was not — it was whichever templates
 * happened to be written after the habit started.
 *
 * Seventeen more now wait: portraits in rosters, grids and cards, related
 * article thumbnails, alumni avatars, news thumbnails, the gallery tiles' own
 * fallback crest, and the two decorative crest watermarks nobody is meant to
 * look at directly.
 *
 * The other half of this test is the more important half. loading="lazy" on
 * the image a page is *about* delays the thing the reader came for, and a
 * browser measures a page's speed by exactly that image. So the images that
 * must stay eager are named here too, and the test fails if anybody lazies
 * them later — which is a much easier mistake to make than the first one,
 * because it looks like consistency.
 */
/** @return array<string, string> template path => its full source */
function pictureTemplates(): array
{
    $sources = [];

    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator(resource_path('views'), FilesystemIterator::SKIP_DOTS)
    );

    foreach ($iterator as $file) {
        if (str_ends_with($file->getFilename(), '.blade.php')) {
            $sources[str_replace(resource_path('views').'/', '', $file->getPathname())]
                = file_get_contents($file->getPathname());
        }
    }

    return $sources;
}

/**
 * Every <img> in one template.
 *
 * The obvious pattern, <img[^>]*>, is wrong in a Blade file: it stops at the
 * ">" in "$person->name" and reports half a tag. Two counts in an earlier
 * audit of mine were wrong for exactly that reason. So: the shortest match
 * ending at a ">" that is not the ">" of an arrow.
 *
 * @return list<string>
 */
function imageTags(string $source): array
{
    $source = preg_replace('/\{\{--.*?--\}\}/s', '', $source) ?? $source;

    return preg_match_all('/<img\b.*?(?<!-)>/s', $source, $matches) ? $matches[0] : [];
}

it('lets the pictures below the fold wait', function (string $template) {
    $eager = array_values(array_filter(
        imageTags(pictureTemplates()[$template] ?? ''),
        fn ($tag) => ! str_contains($tag, 'loading=')
    ));

    expect($eager)->toBe([]);
})->with([
    'components/cards/faculty-card.blade.php',
    'components/cards/roster-card.blade.php',
    'components/site/people-grid.blade.php',
    'components/site/office-holders.blade.php',
    'livewire/faculty-directory.blade.php',
    'pages/faculty-overview.blade.php',
    'pages/gallery/index.blade.php',
]);

it('keeps the picture a page is about eager', function (string $template) {
    // The LCP candidates: the hero slides, the lead photograph on an article
    // or an event, the featured cover at the top of a listing, and the
    // portrait at the top of somebody's profile. Lazy-loading any of these
    // delays the thing the page is for.
    foreach (imageTags(pictureTemplates()[$template] ?? '') as $tag) {
        expect($tag)->not->toContain('loading="lazy"');
    }
})->with([
    'components/ui/article-head.blade.php',
    'pages/events/show.blade.php',
    'pages/news/index.blade.php',
    'pages/research/index.blade.php',
    'pages/alumni/show.blade.php',
    'pages/faculty/show.blade.php',
]);

it('tells the hero slide apart from its thumbnails', function () {
    // The hero is the one file holding both kinds, so a blanket rule over it
    // would be wrong in one direction or the other. The slide itself is the
    // largest image on the site and the one that decides how fast the page
    // appears to load; the little pictures in the deck that picks between
    // slides are secondary and should wait.
    $hero = pictureTemplates()['components/hero.blade.php'];

    foreach (imageTags($hero) as $tag) {
        if (str_contains($tag, 'fh-pic') || str_contains($tag, 'fh-seal')) {
            expect($tag)->not->toContain('loading=');
        }
    }

    // And the deck's thumbnail does wait, which is what makes the distinction
    // worth asserting rather than assuming.
    $deferred = array_filter(imageTags($hero), fn ($tag) => str_contains($tag, 'loading="lazy"'));

    expect($deferred)->toHaveCount(1);
});

it('never defers an image whose source arrives from script', function () {
    // The lightbox <img> ships with src="" and is filled in when somebody
    // opens a photograph. Deferring an image that is not in the document's
    // layout yet is at best meaningless and at worst a picture that never
    // loads.
    foreach (pictureTemplates() as $path => $source) {
        foreach (imageTags($source) as $tag) {
            if (str_contains($tag, 'data-glb-img')) {
                expect($tag)->not->toContain('loading=', "in {$path}");
            }
        }
    }
});

it('counts what it claims to count', function () {
    // The numbers in docs/NPIUB_Visual_UX_Remediation_Report.md are only worth
    // having if they are still true, and two earlier versions of them were not.
    $total = 0;
    $lazy = 0;

    foreach (pictureTemplates() as $source) {
        foreach (imageTags($source) as $tag) {
            $total++;

            if (str_contains($tag, 'loading=')) {
                $lazy++;
            }
        }
    }

    // 45, not the 47 this audit started from. Two components have been
    // deleted since, each holding one <img>, and both of those were lazy:
    // brand/logo.blade.php with the seven dead components, and
    // site/advisor-card.blade.php when the adviser came off the deans page.
    // The editorial title band removed the decorative crest.
    expect($total)->toBe(44)
        ->and($lazy)->toBe(25);
});
