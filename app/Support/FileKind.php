<?php

namespace App\Support;

/**
 * What kind of file something is, for a reader rather than for a parser.
 *
 * Every row on the downloads page carried the same outline of a page, which
 * told nobody anything: a prospectus, a form and a result sheet looked
 * identical until the eye reached the small grey "PDF" three lines down. The
 * tile shows the extension itself now, so the thing that distinguishes one
 * row from another is the thing the reader is looking for.
 */
final class FileKind
{
    /**
     * The extension in capitals, or null when there is nothing to show.
     *
     * Clipped to four characters, which covers every office format the
     * university publishes and stops a contrived name from stretching the
     * tile out of its row.
     */
    public static function label(?string $fileName): ?string
    {
        $extension = strtolower(pathinfo((string) $fileName, PATHINFO_EXTENSION));

        if ($extension === '') {
            return null;
        }

        return strtoupper(substr($extension, 0, 4));
    }

    /** Whether this is the format most of the university's documents are in. */
    public static function isPdf(?string $fileName): bool
    {
        return self::label($fileName) === 'PDF';
    }
}
