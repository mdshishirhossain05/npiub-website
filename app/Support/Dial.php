<?php

namespace App\Support;

/**
 * A telephone number somebody can tap.
 *
 * The phone sat on the contact page, the admissions card and the footer as
 * plain text, which on a phone means copying a number out by hand to dial it.
 *
 * The field is free text and the university types into it what it likes:
 * "+880 1700-000000", "01700-000000 / 01800-000000", "01700-000000 (24/7)".
 * Stripping the punctuation out of the whole string would dial two numbers
 * run together, so only the first one is taken.
 */
final class Dial
{
    /** Below this, it is an extension or a typo rather than a number. */
    private const SHORTEST = 6;

    /** A tel: href, or null when there is nothing dialable in the field. */
    public static function tel(?string $phone): ?string
    {
        // The bracketed note goes first. "(24/7)" holds a slash, so splitting
        // before removing it leaves "01700-000000 (24" and dials the 24 too.
        $phone = preg_replace('/\(.*?\)/', ' ', (string) $phone) ?? '';

        $first = trim(preg_split('#[,;/]|\bor\b#i', $phone)[0] ?? '');

        $plus = str_starts_with($first, '+') ? '+' : '';
        $digits = preg_replace('/\D+/', '', $first) ?? '';

        if (strlen($digits) < self::SHORTEST) {
            return null;
        }

        return 'tel:'.$plus.$digits;
    }

    /**
     * A wa.me link, or null when the field holds nothing dialable.
     *
     * WhatsApp wants the number in full international form with no plus and
     * no leading zero. The panel's field sits among Bangladeshi numbers, so a
     * local "01700-000000" is read as +880 1700-000000 — which is the only
     * reading available, since a number typed without a country code cannot
     * be linked any other way. A number already written with +, 00 or 880 is
     * taken as it stands.
     */
    public static function whatsapp(?string $number): ?string
    {
        $tel = self::tel($number);

        if ($tel === null) {
            return null;
        }

        $digits = substr($tel, strlen('tel:'));
        $digits = ltrim($digits, '+');
        $digits = preg_replace('/^00/', '', $digits) ?? $digits;

        if (! str_starts_with($digits, '880') && str_starts_with($digits, '0')) {
            $digits = '880'.ltrim($digits, '0');
        }

        return 'https://wa.me/'.$digits;
    }

    /** A mailto: href, or null when the field does not hold an address. */
    public static function mailto(?string $email): ?string
    {
        $first = trim(preg_split('#[,;/\s]+#', (string) $email)[0] ?? '');

        return filter_var($first, FILTER_VALIDATE_EMAIL) ? 'mailto:'.$first : null;
    }
}
