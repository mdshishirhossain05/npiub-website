<?php

namespace App\Support;

/**
 * Tells a person's own words apart from words a seeder wrote for them.
 *
 * DemoContentSeeder used to fill every empty alumnus field so the design could
 * be seen complete. The records it filled are real graduates, named and
 * photographed, so what it produced was published prose in their name that
 * they never said — the same sentence, word for word, under seven different
 * faces on the home page.
 *
 * The seeder no longer writes any of it. This is the other half: the text it
 * already wrote is sitting in the database on a live site, and until somebody
 * replaces or clears it, no page should repeat it. Matching is on the seeder's
 * exact wording, so the moment a graduate writes a real sentence — even one
 * that begins the same way — it is theirs and it is shown.
 *
 * Deliberately not a general profanity-style filter. It knows three strings,
 * because three strings are what was written.
 */
class OwnWords
{
    /** The opening of the testimonial DemoContentSeeder wrote for everyone. */
    private const SEEDED_QUOTE = 'My time at NPI University of Bangladesh gave me the foundation and confidence to build a career as';

    /** The closing clause of the biography it narrated for everyone. */
    private const SEEDED_BIO = 'applying the practical, values-driven education gained at NPIUB to real-world challenges.';

    /** The first of the three achievements it credited everyone with. */
    private const SEEDED_ACHIEVEMENTS = 'Built a strong professional foundation through NPIUB';

    /**
     * A quote to print, or an empty string.
     *
     * Also drops a "quote" that is only the person's own name, which is how
     * some legacy rows were imported.
     */
    public static function quote(?string $testimonial, ?string $name = null): string
    {
        $quote = trim((string) $testimonial);

        if ($quote === '' || str_starts_with($quote, self::SEEDED_QUOTE)) {
            return '';
        }

        if ($name !== null && strcasecmp($quote, $name) === 0) {
            return '';
        }

        return $quote;
    }

    /** Rich text to print, or an empty string if a seeder wrote it. */
    public static function prose(?string $html): string
    {
        $text = (string) $html;

        if (str_contains($text, self::SEEDED_BIO) || str_contains($text, self::SEEDED_ACHIEVEMENTS)) {
            return '';
        }

        return $text;
    }
}
