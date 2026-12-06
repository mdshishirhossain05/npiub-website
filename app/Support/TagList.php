<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Flattens a stored list of short labels — research interests, degrees,
 * professional memberships — into plain strings fit for display.
 *
 * These columns are filled by a tags input today, but the same columns were
 * imported from the old site, where the value was whatever JSON that site
 * happened to store. A list of objects such as
 * [{"degree":"PhD","year":"2010"}] reaches a Blade `{{ }}` as an array, and
 * htmlspecialchars() throws on an array — which took a profile page down with
 * a 500 rather than simply showing nothing.
 *
 * So: keep scalars, render an object as its own values joined, drop the rest.
 */
class TagList
{
    /** @return array<int, string> */
    public static function of(mixed $value): array
    {
        if (blank($value)) {
            return [];
        }

        if (! is_array($value)) {
            return is_scalar($value) ? [trim((string) $value)] : [];
        }

        $labels = [];

        foreach ($value as $item) {
            $label = self::label($item);

            if ($label !== '') {
                $labels[] = $label;
            }
        }

        return $labels;
    }

    private static function label(mixed $item): string
    {
        if (is_scalar($item)) {
            return trim((string) $item);
        }

        if (! is_array($item)) {
            return '';
        }

        // An imported object: show what it actually holds, in the order it
        // holds it, rather than dropping a real qualification on the floor.
        $parts = array_filter(
            array_map(fn ($part) => is_scalar($part) ? trim((string) $part) : '', $item),
            fn (string $part) => $part !== '',
        );

        return Str::of(implode(' · ', $parts))->squish()->toString();
    }
}
