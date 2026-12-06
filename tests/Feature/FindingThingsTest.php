<?php

use App\Models\Download;
use App\Models\Notice;
use App\Support\FileKind;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;

uses(RefreshDatabase::class);

/**
 * Two pages whose whole job is finding one thing in a list of many.
 *
 * Downloads gave every row the same outline of a page. A prospectus, an
 * application form and a result sheet looked identical until the eye reached
 * a small grey "PDF" three lines down, and the rows sat inside a bordered box
 * that a list of six documents does not need to be read as a list.
 *
 * The notice board was a clean list already, but an unbroken run of dated
 * rows gives the eye nothing to hold on to — and its attachment marker said
 * "File", which tells a reader nothing they can act on. Whether it is a
 * 2 MB scan or a 40 KB form decides whether to open it on a phone.
 */
function filed(string $title, string $slug, string $fileName, ?string $category = null): Download
{
    $download = Download::create([
        'title' => $title,
        'slug' => $slug,
        'category' => $category,
        'is_active' => true,
    ]);

    $download->addMedia(UploadedFile::fake()->create($fileName, 64))
        ->preservingOriginal()
        ->toMediaCollection('file');

    return $download;
}

function posted(string $title, string $slug, string $date, bool $important = false): Notice
{
    return Notice::create([
        'title' => $title,
        'slug' => $slug,
        'description' => 'The body of the notice, which this page does not show.',
        'category' => 'academic',
        'notice_date' => $date,
        'is_important' => $important,
        'status' => 'published',
    ]);
}

it('shows what kind of file each document is, in type', function () {
    filed('NPIUB Prospectus 2026', 'finding-prospectus', 'prospectus.pdf');
    filed('Result Sheet', 'finding-results', 'results.xlsx');

    $html = $this->get('/downloads')->assertOk()->getContent();

    expect($html)->toContain('data-kind="PDF"')
        ->and($html)->toContain('data-kind="XLSX"')
        // And the outline of a page that every row used to carry is gone.
        ->and($html)->not->toContain('M7 3h7l5 5v13H7z');
});

it('gives the format once rather than in the tile and the line below it', function () {
    filed('NPIUB Prospectus 2026', 'finding-once', 'prospectus.pdf');

    $html = $this->get('/downloads')->getContent();

    expect($html)->not->toContain('PDF document')
        // The tile is read aloud, since it is now the only place it is said.
        ->and($html)->not->toContain('dl-ext" data-kind="PDF" aria-hidden');
});

it('says how big a document is and when it arrived', function () {
    // The two questions somebody on a phone with a data cap actually has.
    filed('NPIUB Prospectus 2026', 'finding-size', 'prospectus.pdf');

    expect($this->get('/downloads')->getContent())
        ->toContain('dl-meta')
        ->toContain('Added ');
});

it('drops the box that was drawn around every group', function () {
    $view = file_get_contents(resource_path('views/pages/downloads/index.blade.php'));

    expect($view)->not->toContain('overflow-hidden rounded border')
        ->and($view)->toContain('dl-row');
});

it('marks the year each time the notice board crosses one', function () {
    posted('A notice from this year', 'finding-2026', '2026-03-18');
    posted('A notice from last year', 'finding-2025', '2025-10-05');
    posted('Another from last year', 'finding-2025-b', '2025-04-02');

    $html = $this->get('/notices')->assertOk()->getContent();

    expect(substr_count($html, 'class="nyear"'))->toBe(2)
        ->and($html)->toContain('>2026<')
        ->and($html)->toContain('>2025<');
});

it('heads the important run instead of dating it out of order', function () {
    // The board is sorted important-first and then by date, so the important
    // ones are a run at the top that is not in chronological order. Giving
    // them a year heading would have printed the same year twice.
    posted('An old but important notice', 'finding-pinned', '2024-01-09', important: true);
    posted('Something from this year', 'finding-recent', '2026-03-18');

    $html = $this->get('/notices')->getContent();

    expect($html)->toContain('nyear nyear--pin')
        // No year heading for it — the heading it has is "Important".
        ->and($html)->not->toContain('class="nyear">2024<')
        ->and(strpos($html, 'Important'))->toBeLessThan(strpos($html, 'class="nyear">2026<'));
});

it('keeps the year on an important notice, which has no heading to carry it', function () {
    posted('An old but important notice', 'finding-year-kept', '2024-01-09', important: true);

    expect($this->get('/notices')->getContent())->toContain('2024');
});

it('says what the attachment is rather than that there is one', function () {
    $notice = posted('A notice with a form attached', 'finding-attached', '2026-03-18');
    $notice->addMedia(UploadedFile::fake()->create('form.pdf', 64))
        ->preservingOriginal()
        ->toMediaCollection('attachment');

    $html = $this->get('/notices')->getContent();

    // The format and the size, where the marker used to read "File". The
    // size is read back off the media rather than written out here, so the
    // assertion is about the row showing it, not about how it is formatted.
    $size = $notice->getFirstMedia('attachment')?->humanReadableSize;

    expect($size)->not->toBeNull()
        ->and($html)->toContain('PDF')
        ->and($html)->toContain($size);
});

it('lets the notice metadata wrap, so a narrow screen is not dragged sideways', function () {
    // The category, the importance mark and the attachment together run past
    // a 320px screen, and a row that cannot wrap takes the page with it.
    expect(file_get_contents(resource_path('views/components/cards/notice-item.blade.php')))
        ->toContain('flex flex-wrap items-center');
});

it('reads an extension the way a reader would write it', function () {
    expect(FileKind::label('prospectus.pdf'))->toBe('PDF')
        ->and(FileKind::label('Result Sheet.XLSX'))->toBe('XLSX')
        ->and(FileKind::label('archive.tar.gz'))->toBe('GZ')
        // Clipped, so a contrived name cannot stretch the tile out of its row.
        ->and(FileKind::label('thing.descriptionofformat'))->toBe('DESC')
        ->and(FileKind::label('no-extension'))->toBeNull()
        ->and(FileKind::label(null))->toBeNull();
});

it('knows the format most of the university publishes in', function () {
    expect(FileKind::isPdf('prospectus.pdf'))->toBeTrue()
        ->and(FileKind::isPdf('PROSPECTUS.PDF'))->toBeTrue()
        ->and(FileKind::isPdf('results.xlsx'))->toBeFalse()
        ->and(FileKind::isPdf(null))->toBeFalse();
});

it('gives the PDF tile a colour of its own and the rest a quiet one', function () {
    // One meaningful distinction rather than six: a colour per format is a
    // legend nobody reads, and PDF is what people arrive looking for.
    $css = file_get_contents(base_path('resources/css/app.css'));

    expect($css)->toMatch("/\\.dl-ext\\[data-kind='PDF'\\] \\{[^}]*var\\(--crimson\\)/")
        ->and($css)->toMatch('/\.dl-ext \{[^}]*color: var\(--ink-soft\)/');
});
