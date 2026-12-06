<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * The two letters drawn in a portrait placeholder when there is no photograph.
 *
 * This existed fifteen times over, in ten view files, in four different
 * versions — and the versions disagreed, so the same person was drawn with
 * different letters depending on which page you were looking at. The Office of
 * the Vice-Chancellor drew "PD" for Prof. Dr. Sample Vice-Chancellor, because
 * that one copy had never had the honorifics list added to it, while the
 * administration page drew "SV" for the same record on the same visit.
 *
 * The other two faults were in the lists themselves. One of them dropped bare
 * "s" and "m", so "S M Kamruzzaman" came out as a single letter, "K", sitting
 * among two-letter neighbours. None of them knew that "Freedom Fighter" is an
 * honour and not a forename, so a trustee was drawn as "FF".
 *
 * A rule copied is a rule that drifts. This is the only copy.
 */
final class Initials
{
    /** Titles, honours and qualifications, in the forms people actually type. */
    private const HONORIFICS = [
        // "Md." is the prefix. "Mohammad" spelled out is a given name — this
        // list dropped it once and turned Engr. Mohammad Arafat Idris from MA
        // into AI, while leaving the neighbouring "Mohammod" alone.
        'dr', 'md', 'prof', 'professor', 'mr', 'mrs', 'ms', 'miss',
        'engr', 'engineer', 'er', 'adv', 'advocate', 'barrister', 'hon', 'honorable', 'honourable',
        'late', 'alhaj', 'al-haj', 'alhaji', 'begum', 'mst', 'most', 'sri', 'smt',
        'major', 'captain', 'capt', 'colonel', 'col', 'brig', 'lt', 'lieutenant', 'commodore', 'cmde',
    ];

    /**
     * Honours written as more than one word, which no per-word list can catch.
     * Longest first, so "freedom fighter" is tried before "fighter".
     */
    private const PHRASES = [
        'freedom fighter',
        'air commodore',
        'group captain',
        'wing commander',
        'lieutenant colonel',
    ];

    /**
     * Two upper-case letters for a name, or '' when there is nothing to draw.
     *
     * Never one letter: a single-letter avatar beside two-letter ones reads as
     * a fault, so a name that reduces to one word gives that word's first two.
     */
    public static function of(?string $name): string
    {
        $clean = Str::of((string) $name)
            // Bracketed asides are never part of what somebody is called.
            ->replaceMatches('/\([^)]*\)/u', ' ')
            ->replaceMatches('/[“”"\'’]/u', '')
            ->squish();

        if ($clean->isEmpty()) {
            return '';
        }

        $lower = $clean->lower()->toString();

        foreach (self::PHRASES as $phrase) {
            if (str_starts_with($lower, $phrase.' ')) {
                $clean = Str::of($clean->substr(Str::length($phrase) + 1))->squish();
                $lower = $clean->lower()->toString();
            }
        }

        $words = $clean->explode(' ')->filter(fn (string $w): bool => $w !== '')->values();

        // Only the leading run: an honorific comes before a name, never after
        // it. Stripping the word wherever it fell turned Dr. Nazma Begum into
        // "NA", because Begum is an honorific in front of a name and a surname
        // behind one.
        $substantive = $words->values();

        while ($substantive->isNotEmpty() && self::isHonorific($substantive->first())) {
            $substantive = $substantive->skip(1)->values();
        }

        // Bare initials — "A", "S.", "K.M." — are dropped only while enough
        // real words survive to make two letters out of. "A S M Shakib Rahman"
        // becomes SR; "S M Kamruzzaman" keeps its one real word and becomes KA.
        $named = $substantive->reject(fn (string $w): bool => self::isBareInitial($w))->values();

        $use = match (true) {
            $named->count() >= 2 => $named,
            $named->count() === 1 => $named,
            $substantive->isNotEmpty() => $substantive,
            default => $words,
        };

        if ($use->count() >= 2) {
            return Str::upper(self::firstLetter($use[0]).self::firstLetter($use[1]));
        }

        return Str::upper(Str::substr(self::letters($use[0] ?? $clean->toString()), 0, 2));
    }

    private static function isHonorific(string $word): bool
    {
        $bare = Str::lower(trim($word, ".,;:-\u{00A0} "));

        return $bare !== '' && in_array($bare, self::HONORIFICS, true);
    }

    /** "A", "S.", "K.M." — a name's abbreviation rather than a name. */
    private static function isBareInitial(string $word): bool
    {
        $bare = trim($word, ".,;:-\u{00A0} ");

        return Str::length($bare) === 1
            || (bool) preg_match('/^(?:\p{L}\.){1,3}$/u', $word);
    }

    private static function firstLetter(string $word): string
    {
        return Str::substr(self::letters($word), 0, 1);
    }

    /** Leading punctuation must not become the initial. */
    private static function letters(string $word): string
    {
        return (string) preg_replace('/^[^\p{L}\p{N}]+/u', '', $word);
    }
}
