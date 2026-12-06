<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;

/**
 * The disk uploaded files must land on: one the website can actually serve.
 *
 * Nothing in the panel said where to put an upload, so each field fell back to
 * Filament's default, which is the application's default disk — and that is
 * `local`, which roots at storage/app/private and is reachable from nowhere.
 * The upload then succeeded in every visible way: no error, a row in the media
 * table, the file on disk, a toast saying it was saved. Only the website
 * disagreed, because the one thing the file was not was public.
 *
 * That is the worst shape a bug can take. A failure that announces itself gets
 * fixed in a minute; this one looked like success and was found by somebody
 * refreshing the front page wondering why the photograph they had just uploaded
 * was not there.
 *
 * So the disk is stated, not inherited, and stated as a property rather than a
 * name: whichever disk is configured for media, it has to be one that has a URL
 * — that is what makes a file reachable over the web. If it is not, this falls
 * back to `public`, the disk the storage symlink serves.
 */
class MediaDisk
{
    /** The disk every upload field writes to. */
    public static function name(): string
    {
        $configured = config('media-library.disk_name');

        return self::isServedToTheWeb($configured) ? (string) $configured : 'public';
    }

    /**
     * Whether files on this disk can be fetched by a browser.
     *
     * A disk with no URL has no address to hand out, so anything stored on it
     * can be read by the application and by nobody else.
     */
    public static function isServedToTheWeb(mixed $disk): bool
    {
        if (! is_string($disk) || $disk === '') {
            return false;
        }

        return filled(config("filesystems.disks.{$disk}.url"));
    }

    /**
     * The disks configured for this application that a browser cannot reach.
     *
     * Used to find media stored where the website will never show it.
     *
     * @return array<int, string>
     */
    public static function unreachableDisks(): array
    {
        $disks = array_keys((array) config('filesystems.disks', []));

        return array_values(array_filter($disks, fn (string $disk) => ! self::isServedToTheWeb($disk)));
    }

    /** Whether a path really exists on a disk — false for an unknown disk. */
    public static function fileExists(string $disk, string $path): bool
    {
        if (! array_key_exists($disk, (array) config('filesystems.disks', []))) {
            return false;
        }

        return Storage::disk($disk)->exists($path);
    }
}
