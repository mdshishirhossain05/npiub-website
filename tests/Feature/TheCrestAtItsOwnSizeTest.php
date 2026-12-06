<?php

use App\Support\Crest;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * One file was served everywhere: the crest at 1,606 pixels and 331 KB, to
 * be drawn at 74px in the masthead and 44px in the footer — on every page of
 * the site, and twice over, since the footer carries it too.
 *
 * It was also every missing photograph's placeholder, the watermark behind
 * every page header, the seal in the hero, the mark on four admin tables and
 * the panel's own brand. Thirty-four places, all loading the same 331 KB.
 *
 * The brief asks for appropriate image dimensions. This is the clearest case
 * of the opposite on the site, and it is on the first paint of every page.
 */
it('serves the crest at a size suited to where it is drawn', function () {
    // The smallest file that still covers twice the drawn width, which is
    // what a dense screen needs.
    expect(Crest::at(44))->toContain('logo-160.png')
        ->and(Crest::at(74))->toContain('logo-160.png')
        ->and(Crest::at(80))->toContain('logo-160.png')
        ->and(Crest::at(81))->toContain('logo-640.png')
        ->and(Crest::at(300))->toContain('logo-640.png');
});

it('keeps the original for a share card', function () {
    // A link preview wants a large image, and it is fetched once by the
    // service that renders the card rather than by every reader.
    expect(Crest::full())->toContain('images/logo.png')
        ->and(Crest::full())->not->toContain('logo-160')
        ->and(Crest::full())->not->toContain('logo-640');
});

it('falls back to the original when a size is beyond what exists', function () {
    expect(Crest::at(2000))->toContain('images/logo.png');
});

it('has the sized files on disk, and they are far smaller', function () {
    $full = filesize(public_path('images/logo.png'));

    expect(file_exists(public_path('images/logo-160.png')))->toBeTrue()
        ->and(file_exists(public_path('images/logo-640.png')))->toBeTrue()
        // The masthead's copy was 331 KB for a 74px mark.
        ->and(filesize(public_path('images/logo-160.png')))->toBeLessThan($full / 10)
        ->and(filesize(public_path('images/logo-640.png')))->toBeLessThan($full / 2);
});

it('no longer asks any page for the full-size crest', function () {
    // Except the share card, which goes through Crest::full().
    $offenders = [];

    foreach (['resources/views', 'app/Filament', 'app/Providers'] as $dir) {
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator(base_path($dir), FilesystemIterator::SKIP_DOTS)
        );

        foreach ($iterator as $file) {
            if (! preg_match('/\.(php|blade\.php)$/', $file->getFilename())) {
                continue;
            }

            if (str_contains(file_get_contents($file->getPathname()), "asset('images/logo.png')")) {
                $offenders[] = $file->getFilename();
            }
        }
    }

    expect($offenders)->toBe([]);
});

it('still shows a crest on the page', function () {
    // The point is the size of the file, not the absence of the mark.
    expect($this->get('/')->assertOk()->getContent())->toContain('logo-160.png');
});
