<?php

namespace App\Support;

/**
 * How long an article takes to read, in whole minutes.
 *
 * The one piece of metadata a reader acts on: it decides whether to read now
 * or come back to it. Everything else on that line — the category, the date —
 * is there to be scanned past.
 *
 * 200 words a minute is the usual figure for adult reading of ordinary prose.
 * It is an estimate and is shown as one; the point is the difference between
 * two minutes and twelve, not between six and seven.
 */
final class ReadingTime
{
    private const WORDS_PER_MINUTE = 200;

    /** Null when there is nothing to read, so the line can be left out. */
    public static function minutes(?string $html): ?int
    {
        // A space where each tag was, rather than strip_tags(), which closes
        // the gap: "<p>one</p><p>two</p>" is two words, not one.
        $text = preg_replace('/<[^>]*>/', ' ', (string) $html) ?? '';
        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = trim(preg_replace('/\s+/u', ' ', $text) ?? '');

        $words = $text === '' ? 0 : count(preg_split('/\s+/u', $text) ?: []);

        if ($words === 0) {
            return null;
        }

        return max(1, (int) round($words / self::WORDS_PER_MINUTE));
    }
}
