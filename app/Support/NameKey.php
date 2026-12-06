<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * A key for finding the same person written two ways.
 *
 * The audit grouped people by their exact name, so it never noticed that
 * "Kartik Chnadra Mondal" of the IQAC and "Kartik Chandra Mondal" of the
 * Computer Science department are one man — a transposed pair of letters hid
 * the whole pair. The same went for "F.M.A. Salam" and "F M A Salam", and for
 * "Engr. Mohammad Faruk Hossain" and "Engr. Mohammod Faruque Hossain".
 *
 * This normalises what varies in Bangladeshi names as they get typed: the
 * honorific in front, the stops in initials, whether a middle name is written
 * at all, and the spellings of names transliterated from Bengali — Mohammad /
 * Mohammod, Faruk / Faruque, Md / Mohd.
 *
 * It only ever groups names for a report a person then reads. Nothing is
 * merged, deleted or rewritten on the strength of it, because two people
 * really can share a name and no rule of spelling can tell.
 */
final class NameKey
{
    /** Dropped from the front, where they are a title rather than a name. */
    private const HONORIFICS = [
        'dr', 'md', 'mohd', 'prof', 'professor', 'mr', 'mrs', 'ms', 'miss', 'engr', 'engineer', 'er',
        'adv', 'advocate', 'barrister', 'hon', 'honorable', 'honourable', 'late', 'alhaj', 'alhaji',
        'begum', 'mst', 'most', 'sri', 'smt', 'major', 'captain', 'capt', 'colonel', 'col', 'brig', 'lt',
        'freedom', 'fighter',
    ];

    /**
     * Transliteration variants folded onto one spelling, longest first so
     * "mohammod" is tried before "mohammad".
     *
     * @var array<string, string>
     */
    private const SPELLINGS = [
        'mohammod' => 'mohammad',
        'mohammed' => 'mohammad',
        'muhammad' => 'mohammad',
        'muhammed' => 'mohammad',
        'faruque' => 'faruk',
        'farooque' => 'faruk',
        'farooq' => 'faruk',
        'choudhury' => 'chowdhury',
        'chaudhury' => 'chowdhury',
        'rehman' => 'rahman',
        'hosain' => 'hossain',
        'hussain' => 'hossain',
        'hussein' => 'hossain',
        'hassan' => 'hasan',
        'kabeer' => 'kabir',
    ];

    /**
     * The key two spellings of one name share, or '' when there is no name.
     *
     * Letters are sorted, so a middle name written in one record and left out
     * of another still lines up, and so does a name typed in a different
     * order. That is deliberately loose: this feeds a report, and a name shown
     * to somebody who can say "no, those are two different people" costs
     * nothing, while a pair never shown costs the university a page.
     */
    public static function of(?string $name): string
    {
        $words = Str::of((string) $name)
            ->replaceMatches('/\([^)]*\)/u', ' ')
            ->replaceMatches('/[^\p{L}\p{N}\s]/u', ' ')
            ->lower()
            ->squish()
            ->explode(' ')
            ->filter(fn (string $w): bool => $w !== '')
            ->values();

        // Leading titles only: "Begum" in front of a name is one, behind a name
        // it is a surname.
        while ($words->isNotEmpty() && in_array($words->first(), self::HONORIFICS, true)) {
            $words = $words->skip(1)->values();
        }

        $words = $words
            // A lone letter is an initial — "F M A Salam" and "F.M.A. Salam"
            // become the same thing once the stops are gone, and "Salam" on its
            // own should still meet them.
            ->reject(fn (string $w): bool => Str::length($w) === 1)
            ->map(fn (string $w): string => self::SPELLINGS[$w] ?? $w)
            ->values();

        if ($words->isEmpty()) {
            return '';
        }

        return $words->sort()->implode(' ');
    }

    /**
     * Whether two keys are close enough to be worth a person looking at.
     *
     * A table of spellings cannot catch a slip of the fingers: "Chnadra" for
     * "Chandra" is two letters swapped, and no list of transliterations will
     * ever hold it. Edit distance can — but measured across the whole name it
     * is far too loose. Run over the university's own roster it paired
     * "Freedom Fighter Engr. Md. Idris Ali" with "Engr. Md. Asif Idris",
     * because once the honorifics go the two are "ali idris" and "asif idris",
     * two edits apart and plainly two different men.
     *
     * So the comparison is per word. Every word but one has to match outright,
     * and the one that differs has to be long enough for two edits to mean
     * something: "ali" and "asif" are not, "chandra" and "chnadra" are.
     */
    public static function close(string $a, string $b): bool
    {
        if ($a === '' || $b === '') {
            return false;
        }

        if ($a === $b) {
            return true;
        }

        $wordsA = explode(' ', $a);
        $wordsB = explode(' ', $b);

        // A name with a word more or less is a different name. Missing middle
        // names are already handled: NameKey drops initials and sorts.
        if (count($wordsA) !== count($wordsB)) {
            return false;
        }

        $onlyA = array_values(array_diff($wordsA, $wordsB));
        $onlyB = array_values(array_diff($wordsB, $wordsA));

        if (count($onlyA) !== 1 || count($onlyB) !== 1) {
            return false;
        }

        [$x, $y] = [$onlyA[0], $onlyB[0]];

        // levenshtein() counts bytes, so a name written in Bengali would be
        // measured in pieces of letters rather than letters.
        if (strlen($x) !== mb_strlen($x) || strlen($y) !== mb_strlen($y)) {
            return false;
        }

        // Two edits in a four-letter word is most of the word.
        if (min(strlen($x), strlen($y)) < 5) {
            return false;
        }

        return levenshtein($x, $y) <= 2;
    }
}
