<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Where a post sits in the administration, read from what the post is called.
 *
 * The directory had no idea of rank. It ordered people by their office, and
 * the office order is the university's own — so everybody in the first office,
 * the Vice-Chancellor's Personal Secretary included, stood above the heads of
 * every office below it, and an Office Assistant in Examinations stood above
 * the Director of the IQAC. Headings do not undo that: a page is read
 * downwards.
 *
 * This is a starting order, not a ruling. It is written into `priority` once,
 * for people who have one of these posts today, and from then on the order is
 * whatever an editor drags it to in People → Officers & Staff. Where the
 * university disagrees with the ladder — and on a Deputy Controller against a
 * Director it reasonably might — dragging is the answer, and it holds.
 *
 * Two parts to a title: the post, and the word in front of it. "Director" is
 * the post; "Additional", "Deputy" and "Assistant" are steps below it. Read
 * separately, one short table covers titles no list of whole titles would.
 */
class OfficeRank
{
    /** Where an unrecognised title goes: after everything named here. */
    public const UNRANKED = 900;

    /**
     * The post itself. Lower is more senior, and the gaps leave room for the
     * steps below each one without running into the next post down.
     */
    private const POSTS = [
        'vice-chancellor' => 100,
        'vice chancellor' => 100,
        'pro-vice-chancellor' => 150,
        'pro vice chancellor' => 150,
        'treasurer' => 200,
        'registrar' => 250,
        'controller' => 300,
        'proctor' => 350,
        'dean' => 360,
        'director' => 400,
        'librarian' => 450,
        'head' => 500,
        'engineer' => 550,
        'officer' => 600,
        'secretary' => 650,
        'accountant' => 660,
        'instructor' => 700,
        'assistant' => 800,
    ];

    /**
     * The word in front of the post. "Assistant Director" is a director three
     * steps down, not an assistant — which is why the post is matched first
     * and this only moves it.
     */
    private const STEPS = [
        'senior' => -5,
        'additional' => 10,
        'joint' => 15,
        'deputy' => 20,
        'assistant' => 30,
        'acting' => 5,
        'in-charge' => 5,
    ];

    /**
     * The rank of this person's post. The designation is the fuller title and
     * is read first — "Associate Professor & Head" says more than "Head".
     */
    public static function of(?string $position, ?string $designation = null): int
    {
        $title = Str::lower(trim((string) ($designation ?: $position)));

        if ($title === '') {
            return self::UNRANKED;
        }

        // "PS" is how this university writes Personal Secretary, and it is the
        // one title here that no word in it would place.
        if (in_array($title, ['ps', 'p.s.', 'p s'], true)) {
            return self::POSTS['secretary'];
        }

        $base = self::post($title);

        if ($base === null) {
            return self::UNRANKED;
        }

        return $base + self::step($title);
    }

    /** The most senior post named anywhere in the title. */
    private static function post(string $title): ?int
    {
        $found = null;

        foreach (self::POSTS as $word => $rank) {
            if (! str_contains($title, $word)) {
                continue;
            }

            // "Vice-Chancellor" contains "chancellor"; the longer phrase is in
            // the table too, and the most senior match is the one that counts.
            $found = $found === null ? $rank : min($found, $rank);
        }

        return $found;
    }

    /** How far below that post the title puts them. */
    private static function step(string $title): int
    {
        foreach (self::STEPS as $word => $offset) {
            // Only in front of the post: "Assistant Director" steps down, and
            // "Director, Office of the Assistant Registrar" would not.
            if (str_starts_with($title, $word.' ') || str_contains($title, ' '.$word.' ')) {
                return $offset;
            }
        }

        return 0;
    }
}
