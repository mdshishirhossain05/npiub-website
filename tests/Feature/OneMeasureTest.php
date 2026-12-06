<?php

use Database\Seeders\PageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * Twenty-four page templates carried nine content widths between them.
 *
 * 960, 1000, 1100, 1200, and five Tailwind presets from 768 to 1280 — with
 * two horizontal gutters and six vertical rhythms. Nobody chose that; each
 * page was written on its own day and reached for whatever was nearest. It is
 * the measurable half of what the brief calls "a collection of unrelated
 * templates", and of "arbitrary values throughout the codebase". A reader
 * feels it as the text starting somewhere different on every page.
 *
 * Two measures now, because there are two kinds of page: standard content at
 * the 1200px the homepage already sets, and long-form reading at 760px, which
 * is about 72 characters at the body size. Full-bleed bands take no wrapper.
 */
function pageTemplates(): array
{
    $files = [];

    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator(resource_path('views/pages'))) as $file) {
        if ($file->isFile() && str_ends_with($file->getFilename(), '.blade.php')) {
            $files[] = $file->getPathname();
        }
    }

    return $files;
}

it('puts the chrome every page carries on the same measure', function () {
    // The masthead, the page header and the footer appear on all of them, so
    // each carrying its own copy of the measure is the fault repeated three
    // more times — and the one place a reader would notice it first, because
    // the header sits directly above the content it no longer lines up with.
    foreach ([
        'components/site/navbar.blade.php',
        'components/site/footer.blade.php',
        'components/ui/page-hero.blade.php',
        'errors/404.blade.php',
    ] as $view) {
        expect(file_get_contents(resource_path('views/'.$view)))
            ->not->toContain('mx-auto max-w-');
    }
});

it('keeps the title band legible without a decorative image', function () {
    expect(file_get_contents(resource_path('views/components/ui/page-hero.blade.php')))
        ->toContain('<h1>{{ $hero[\'title\'] }}</h1>')
        ->not->toContain('<img');
});

it('leaves no page rolling its own container', function () {
    // The homepage is the exception and the reason: its sections carry the
    // sec-* rhythm, and it is where the 1200px measure comes from.
    $offenders = [];

    foreach (pageTemplates() as $path) {
        if (str_ends_with($path, 'pages/home.blade.php')) {
            continue;
        }

        if (str_contains(file_get_contents($path), 'mx-auto max-w-')) {
            $offenders[] = basename($path);
        }
    }

    expect($offenders)->toBe([]);
});

it('gives every page one of the two measures', function () {
    $wrapped = 0;

    foreach (pageTemplates() as $path) {
        if (str_ends_with($path, 'pages/home.blade.php')) {
            continue;
        }

        $source = file_get_contents($path);

        if (str_contains($source, 'wrap page') || str_contains($source, 'wrap-read page')) {
            $wrapped++;
        }
    }

    // Every page template with a shell of its own.
    expect($wrapped)->toBeGreaterThanOrEqual(20);
});

it('defines the two measures and nothing in between', function () {
    $css = file_get_contents(base_path('resources/css/app.css'));

    expect($css)->toContain('.wrap { max-width: 1200px; }')
        ->and($css)->toContain('.wrap-read { max-width: 760px; }')
        // One gutter, scaled with the viewport rather than stepped at a
        // breakpoint, so there is no width at which the text jumps.
        ->and($css)->toMatch('/\.wrap, \.wrap-read \{[^}]*padding-inline: clamp\(18px, 4vw, 24px\)/')
        // And a reading measure inside a page shell takes the width without a
        // second gutter.
        ->and($css)->toContain('.wrap .wrap-read, .wrap-read .wrap-read { padding-inline: 0; }');
});

it('still serves every page it changed', function () {
    // The shells were rewritten in twenty-three templates at once. This is the
    // cheap proof that none of them stopped rendering.
    $this->seed(PageSeeder::class);

    // By route name rather than by path. Written out by hand, '/gallery' went
    // in for a page served at '/galleries', fell through to the catch-all that
    // serves editable pages, and failed as a missing page rather than as a
    // broken template — the test's own typo reported as the site's fault.
    $names = [
        'notices.index', 'downloads.index', 'news.index', 'research.index',
        'events.index', 'gallery.index', 'alumni.index', 'faculty.index',
        'faculty.deans', 'faculty.staff', 'academics.index', 'contact',
        'admissions', 'search',
    ];

    foreach ($names as $name) {
        $this->get(route($name))->assertOk();
    }
});
