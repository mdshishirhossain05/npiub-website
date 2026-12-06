<?php

namespace App\Support;

/**
 * The university's crest, at a size suited to where it is shown.
 *
 * One file was served everywhere: 1,606 pixels wide and 331 KB, to be drawn
 * at 74px in the masthead and 44px in the footer — on every page of the site,
 * and twice over, since the footer carries it too. The watermarks behind the
 * page headers and the deans' cards loaded the same file to draw it at 150.
 *
 * Three sizes exist on disk now. This picks the smallest that still covers
 * twice the width it will be drawn at, which is what a dense screen needs.
 */
final class Crest
{
    /** The widths generated from the original, smallest first. */
    private const SIZES = [160, 640];

    public static function at(int $drawnAt): string
    {
        $wanted = $drawnAt * 2;

        foreach (self::SIZES as $size) {
            if ($size >= $wanted && file_exists(public_path("images/logo-{$size}.png"))) {
                return asset("images/logo-{$size}.png");
            }
        }

        return self::full();
    }

    /**
     * The original, for a share card.
     *
     * A link preview wants a large image and is fetched once by the service
     * that renders it, not by every reader.
     */
    public static function full(): string
    {
        return asset(file_exists(public_path('images/logo.png'))
            ? 'images/logo.png'
            : 'images/logo.svg');
    }
}
