<?php

use App\Models\Person;
use App\Support\MediaDisk;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

uses(RefreshDatabase::class);

// No upload field said which disk to write to, so each one inherited the
// application's default — `local`, which roots at storage/app/private and has
// no URL. The upload then succeeded in every visible way and the website still
// could not show the file, because there was no address to fetch it from.
//
// The property being defended here is not "the disk is called public". It is
// that whatever disk an upload lands on is one a browser can reach.

function personWithFileOn(string $disk): Media
{
    $person = Person::create([
        'type' => Person::TYPE_FACULTY,
        'name' => 'Shirin Akter',
        'slug' => 'shirin-akter',
        'position' => 'Lecturer',
        'is_active' => true,
    ]);

    // A text file on purpose: it needs no image conversion, so this tests the
    // disk the file lands on rather than whichever image driver is installed.
    return $person->addMediaFromString('a curriculum vitae')
        ->usingFileName('cv.txt')
        ->toMediaCollection('cv', $disk);
}

it('never hands uploads to a disk the browser cannot reach', function () {
    expect(MediaDisk::isServedToTheWeb(MediaDisk::name()))->toBeTrue();
});

it('knows a disk with no URL is a disk nobody can fetch from', function () {
    // This is the one that was chosen by default, and the whole of the bug.
    expect(MediaDisk::isServedToTheWeb('local'))->toBeFalse()
        ->and(MediaDisk::isServedToTheWeb('public'))->toBeTrue()
        ->and(MediaDisk::isServedToTheWeb('a-disk-that-does-not-exist'))->toBeFalse()
        ->and(MediaDisk::isServedToTheWeb(null))->toBeFalse();
});

it('falls back to the served disk when the configured one has no URL', function () {
    config(['media-library.disk_name' => 'local']);

    expect(MediaDisk::name())->toBe('public');
});

it('keeps the configured disk when that disk is served', function () {
    config(['filesystems.disks.cdn' => ['driver' => 'local', 'root' => '/tmp', 'url' => 'https://cdn.example']]);
    config(['media-library.disk_name' => 'cdn']);

    expect(MediaDisk::name())->toBe('cdn');
});

it('lists the disks the website cannot serve', function () {
    expect(MediaDisk::unreachableDisks())->toContain('local')
        ->and(MediaDisk::unreachableDisks())->not->toContain('public');
});

it('makes every upload field in the panel state its disk', function () {
    // The fix is only a fix where it is applied, and these fields are spread
    // over a dozen forms. A new one added without it inherits the old fault
    // silently — and silently is exactly how this one was found.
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

        if (substr_count($source, 'MediaDisk::name()') < $uploads) {
            $missing[] = $file->getFilename();
        }
    }

    expect($missing)->toBe([]);
});

it('puts rich-text attachments on the same reachable disk', function () {
    // A picture dropped into a rich editor is stored by the editor, not by an
    // upload field, and it was inheriting the same unreachable default: saved
    // without complaint, and a broken image in the middle of the paragraph.
    $missing = [];

    $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(app_path('Filament')));

    foreach ($files as $file) {
        if ($file->getExtension() !== 'php') {
            continue;
        }

        $source = file_get_contents($file->getPathname());
        $editors = substr_count($source, 'RichEditor::make(');

        if ($editors === 0) {
            continue;
        }

        if (substr_count($source, 'fileAttachmentsDisk(MediaDisk::name())') < $editors) {
            $missing[] = $file->getFilename();
        }
    }

    expect($missing)->toBe([]);
});

// npiub:fix-media is for the files uploaded before the fields were pinned:
// they exist, the panel lists them as saved, and no URL reaches them.

it('reports stranded files without moving anything until told to', function () {
    Storage::fake('local');
    Storage::fake('public', ['url' => config('filesystems.disks.public.url'), 'visibility' => 'public']);

    $media = personWithFileOn('local');

    $this->artisan('npiub:fix-media')
        ->expectsOutputToContain('cv.txt')
        ->assertSuccessful();

    expect($media->fresh()->disk)->toBe('local')
        ->and(Storage::disk('local')->exists($media->id.'/cv.txt'))->toBeTrue()
        ->and(Storage::disk('public')->exists($media->id.'/cv.txt'))->toBeFalse();
});

it('moves a stranded file onto the disk the website serves', function () {
    Storage::fake('local');
    Storage::fake('public', ['url' => config('filesystems.disks.public.url'), 'visibility' => 'public']);

    $media = personWithFileOn('local');

    $this->artisan('npiub:fix-media', ['--apply' => true])->assertSuccessful();

    $media = $media->fresh();

    expect($media->disk)->toBe('public')
        ->and($media->conversions_disk)->toBe('public')
        ->and(Storage::disk('public')->get($media->id.'/cv.txt'))->toBe('a curriculum vitae')
        // The old copy is cleared only once the new one is in place, so the
        // file is never the thing that gets lost.
        ->and(Storage::disk('local')->exists($media->id.'/cv.txt'))->toBeFalse();
});

it('leaves nothing to do on a second run', function () {
    Storage::fake('local');
    Storage::fake('public', ['url' => config('filesystems.disks.public.url'), 'visibility' => 'public']);

    personWithFileOn('local');

    $this->artisan('npiub:fix-media', ['--apply' => true])->assertSuccessful();

    $this->artisan('npiub:fix-media', ['--apply' => true])
        ->expectsOutputToContain('Nothing to move')
        ->assertSuccessful();
});

it('says nothing needs moving when every file is already reachable', function () {
    Storage::fake('public', ['url' => config('filesystems.disks.public.url'), 'visibility' => 'public']);

    personWithFileOn('public');

    $this->artisan('npiub:fix-media')
        ->expectsOutputToContain('Nothing to move')
        ->assertSuccessful();
});

it('is reported by preflight, because a missing photo looks like no photo', function () {
    // A page walk cannot catch this: the page loads and shows initials, which
    // is also what somebody without a photograph looks like.
    Storage::fake('local');
    Storage::fake('public', ['url' => config('filesystems.disks.public.url'), 'visibility' => 'public']);

    personWithFileOn('local');

    $this->artisan('npiub:preflight')
        ->expectsOutputToContain('npiub:fix-media')
        ->assertFailed();
});

it('reports a file that has gone missing from a disk it should be on', function () {
    Storage::fake('public', ['url' => config('filesystems.disks.public.url'), 'visibility' => 'public']);

    $media = personWithFileOn('public');

    Storage::disk('public')->delete($media->id.'/cv.txt');

    $this->artisan('npiub:preflight')
        ->expectsOutputToContain('cv.txt is missing')
        ->assertFailed();
});
