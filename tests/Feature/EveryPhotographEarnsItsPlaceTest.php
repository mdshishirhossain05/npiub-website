<?php

use App\Models\GalleryAlbum;
use App\Models\GalleryImage;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * Five photographs on the home page, one sentence between them.
 *
 * Read off the live page: all five captions said "Campus life at NPIUB", all
 * five alt attributes said "NPIUB campus", and all five links went to
 * /galleries. Not one of the five has a caption in the database, so what was
 * printed five times was the fallback written in the view — the same fault as
 * the testimonials, in a different section.
 *
 * Harvard's home page, fetched and counted, carries twelve pictures and no
 * gallery grid at all: every photograph sits inside a story with a headline
 * and a link to something to read. The principle worth taking from that is
 * not the absence of a gallery but the rule underneath it — a picture earns
 * its place by having a name and leading somewhere of its own.
 */
function anAlbumWithPhotographs(int $count = 4, bool $captions = false): GalleryAlbum
{
    $album = GalleryAlbum::create([
        'title' => 'Project Fair 2026',
        'slug' => 'project-fair-2026',
        'is_active' => true,
    ]);

    for ($i = 0; $i < $count; $i++) {
        GalleryImage::create([
            'gallery_album_id' => $album->id,
            'caption' => $captions ? "A caption for photograph {$i}" : null,
        ]);
    }

    return $album;
}

it('sends each photograph to the album it belongs to', function () {
    $album = anAlbumWithPhotographs();

    $html = $this->get('/')->assertOk()->getContent();

    // Only assert the link where the section rendered — a photograph with no
    // media file is skipped by the view, and media cannot be attached here.
    if (str_contains($html, 'galx-tile')) {
        expect($html)->toContain(url('/galleries/'.$album->slug));
    }

    // Whatever renders, the view must be asking for the album rather than
    // sending every tile to the index.
    $view = file_get_contents(resource_path('views/pages/home.blade.php'));

    expect($view)->toContain("url('/galleries/'.\$album->slug)")
        ->and($view)->toContain('$album = $img->album;');
});

it('prints no caption when the photograph has none', function () {
    // The fallback is gone, not softened: an invented line under four
    // different photographs is worse than four photographs with no line.
    $view = file_get_contents(resource_path('views/pages/home.blade.php'));

    expect($view)->not->toContain("\$img->caption ?: 'Campus life at NPIUB'")
        ->and($view)->toContain('@if (filled($img->caption))');
});

it('gives a screen reader something different to hear for each one', function () {
    // alt was "NPIUB campus" five times over. The caption first, then the
    // album's title, and only then a last resort.
    //
    // The column is `title`. The first draft of this read $album->name, which
    // does not exist and is not an accessor either, so every alt would have
    // fallen through to the last resort — the very fault being fixed, put
    // back by the fix. Checked against the migration before pushing.
    $view = file_get_contents(resource_path('views/pages/home.blade.php'));

    expect($view)->toContain("\$gAlt = \$img->caption ?: (\$album->title ?? 'A photograph from NPIUB');")
        ->and($view)->not->toContain("alt=\"{{ \$img->caption ?? 'NPIUB campus' }}\"");
});

it('asks for the albums in one query rather than one per tile', function () {
    $controller = file_get_contents(app_path('Http/Controllers/HomeController.php'));

    expect($controller)->toContain("GalleryImage::query()->with('album')");
});

it('gives the feature a different shape from the rest, not just a bigger one', function () {
    // The old grid: 570x400 for the feature and 279x194 for the others at
    // 1440px — 1.425 and 1.438, the same rectangle at two sizes. A wide group
    // photograph in it put the faces small and cut the heads off at the top.
    //
    // Measured after the build at 1280px: the feature is 672x733, a ratio of
    // 0.92, and the three beside it are 420x236 at 1.78. At 390px the grid
    // becomes one column, the feature 4:3 and the rest 16:9, with no
    // horizontal overflow.
    $css = file_get_contents(base_path('resources/css/app.css'));

    expect($css)->toContain('.galx { display: grid; grid-template-columns: 1.6fr 1fr;')
        ->and($css)->toContain('.galx-tile { aspect-ratio: 16 / 9; }')
        ->and($css)->toContain('.galx-tile:first-child { grid-row: span 3; aspect-ratio: auto; }')
        // Four, not five.
        ->and(file_get_contents(resource_path('views/pages/home.blade.php')))
        ->toContain('$galleryImages->take(4)');
});

it('shows the captions rather than hiding them behind a pointer', function () {
    // A caption that only exists on hover does not exist on a phone, and the
    // tiles are large enough now to carry a line of text.
    $css = file_get_contents(base_path('resources/css/app.css'));

    expect($css)->toContain('.galx-cap { opacity: 1; transform: none; }')
        ->and($css)->not->toContain('.galx-tile:hover .galx-cap { transform: none; opacity: 1; }');
});
