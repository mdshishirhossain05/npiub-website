<?php

namespace App\Support;

/**
 * The largest file this server will actually accept, read from the server
 * rather than written down.
 *
 * No upload field declared a limit, so the panel accepted a file of any size
 * and handed it to PHP. PHP enforces upload_max_filesize and post_max_size
 * itself, and when a request exceeds them it discards the body before Laravel
 * ever runs — no exception, nothing in the log, and in the browser only
 * "There was an error while attempting to load this page". A photograph from a
 * phone is commonly several megabytes and shared hosting commonly allows two,
 * so this is a failure people meet on an ordinary day with an ordinary file.
 *
 * Reading the limits at runtime matters: a number typed into the forms would
 * be wrong the moment the hosting plan changed, and wrong in the dangerous
 * direction — promising more than the server takes.
 */
class UploadLimit
{
    /** Left for the rest of the request: post_max_size covers the whole form. */
    private const HEADROOM = 0.9;

    /** Where PHP sets no limit of its own, this is still a sensible ceiling. */
    private const FALLBACK_KILOBYTES = 12 * 1024;

    /** What to pass to Filament's maxSize(), which counts in kilobytes. */
    public static function kilobytes(): int
    {
        $limits = array_filter([
            self::bytes((string) ini_get('upload_max_filesize')),
            self::bytes((string) ini_get('post_max_size')),
        ]);

        if ($limits === []) {
            return self::FALLBACK_KILOBYTES;
        }

        $bytes = (int) (min($limits) * self::HEADROOM);

        // Never report a limit so small that no usable image could pass.
        return max(256, intdiv($bytes, 1024));
    }

    /** The same limit in words, for telling somebody before they pick a file. */
    public static function label(): string
    {
        $kilobytes = self::kilobytes();

        return $kilobytes >= 1024
            ? round($kilobytes / 1024, 1).' MB'
            : $kilobytes.' KB';
    }

    /**
     * A PHP ini size — "2M", "512K", "1G", or a plain byte count — in bytes.
     *
     * Returns null for the values that mean "no limit": PHP writes those as 0
     * or -1, and treating either as a real size would cap every upload at
     * nothing.
     */
    private static function bytes(string $value): ?int
    {
        $value = trim($value);

        if ($value === '') {
            return null;
        }

        $number = (float) $value;

        if ($number <= 0) {
            return null;
        }

        return (int) match (strtolower(substr($value, -1))) {
            'g' => $number * 1024 ** 3,
            'm' => $number * 1024 ** 2,
            'k' => $number * 1024,
            default => $number,
        };
    }
}
