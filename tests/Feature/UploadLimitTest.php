<?php

use App\Support\UploadLimit;

// No upload field declared a size limit, so the panel accepted a file of any
// size and handed it to PHP. PHP enforces upload_max_filesize and post_max_size
// itself, and a request over either is discarded before Laravel runs — no
// exception, nothing in the log, and in the browser only "There was an error
// while attempting to load this page". A photograph from a phone is commonly
// several megabytes and shared hosting commonly allows two.

function limitBytes(string $value): ?int
{
    $method = new ReflectionMethod(UploadLimit::class, 'bytes');
    $method->setAccessible(true);

    return $method->invoke(null, $value);
}

it('reads the sizes PHP writes', function () {
    expect(limitBytes('2M'))->toBe(2 * 1024 * 1024)
        ->and(limitBytes('512K'))->toBe(512 * 1024)
        ->and(limitBytes('1G'))->toBe(1024 * 1024 * 1024)
        ->and(limitBytes('8m'))->toBe(8 * 1024 * 1024)
        ->and(limitBytes('4096'))->toBe(4096);
});

it('treats PHP\'s "no limit" as no limit, not as zero', function () {
    // PHP writes an absent limit as 0 or -1. Reading either as a size would
    // cap every upload at nothing and reject every file.
    expect(limitBytes('0'))->toBeNull()
        ->and(limitBytes('-1'))->toBeNull()
        ->and(limitBytes(''))->toBeNull();
});

it('never promises more than the server accepts', function () {
    $limit = UploadLimit::kilobytes() * 1024;

    foreach (['upload_max_filesize', 'post_max_size'] as $setting) {
        $configured = limitBytes((string) ini_get($setting));

        if ($configured !== null) {
            expect($limit)->toBeLessThanOrEqual($configured);
        }
    }
});

it('leaves a usable limit whatever the server says', function () {
    // A limit under a quarter of a megabyte would refuse every photograph,
    // which is its own kind of broken.
    expect(UploadLimit::kilobytes())->toBeGreaterThanOrEqual(256);
});

it('says the limit in words somebody can act on', function () {
    expect(UploadLimit::label())->toMatch('/^[\d.]+ (KB|MB)$/');
});

it('puts a limit on every upload field in the panel', function () {
    // The fix is only a fix where it is applied, and these fields are spread
    // over a dozen forms.
    $missing = [];

    $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(app_path('Filament')));

    foreach ($files as $file) {
        if ($file->getExtension() !== 'php') {
            continue;
        }

        $source = file_get_contents($file->getPathname());
        $uploads = substr_count($source, 'FileUpload::make(');

        if ($uploads === 0) {
            continue;
        }

        // Either the field sets the limit itself, or it goes through
        // ImageGuidance, which sets that same limit along with the minimum
        // width and the sentence explaining both. A picture field is better
        // off in the second group; this check only cares that no field is in
        // neither.
        $covered = substr_count($source, 'UploadLimit::kilobytes()')
            + substr_count($source, 'ImageGuidance::apply(');

        if ($covered < $uploads) {
            $missing[] = $file->getFilename();
        }
    }

    expect($missing)->toBe([]);
});
