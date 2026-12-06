<?php

namespace App\Support;

use App\Models\Department;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Turns a stored category value into something fit to read.
 *
 * The filter dropdowns ran Str::title() over whatever the old site had stored,
 * which is how a university came to offer its visitors a choice between "Cse",
 * "Eee" and "Food-eng". Those are not names, they are keys, and a key on
 * display is a sign that nobody looked at the page.
 *
 * Two rules, in order. A value that names a department gets that department's
 * full name — "cse" is the Department of Computer Science & Engineering, and
 * the site already knows so. Everything else is spaced out properly and given
 * back its capitals: "food-eng" becomes "Food Eng", not "Food-Eng", and an
 * abbreviation stays an abbreviation rather than being politely lower-cased
 * into "Ugc".
 */
class CategoryLabel
{
    /**
     * Abbreviations that are wrong in any case but their own.
     *
     * @var array<string, string>
     */
    private const ABBREVIATIONS = [
        'cse' => 'CSE', 'eee' => 'EEE', 'bba' => 'BBA', 'mba' => 'MBA',
        'ict' => 'ICT', 'iqac' => 'IQAC', 'ugc' => 'UGC', 'npi' => 'NPI',
        'npiub' => 'NPIUB', 'it' => 'IT', 'hr' => 'HR', 'faq' => 'FAQ',
        'faqs' => 'FAQs', 'phd' => 'PhD', 'msc' => 'MSc', 'bsc' => 'BSc',
        'ba' => 'BA', 'ma' => 'MA', 'eng' => 'Engineering',
    ];

    /** One reading of a single stored value. */
    public static function for(?string $value): string
    {
        $value = trim((string) $value);

        if ($value === '') {
            return '';
        }

        if ($name = self::departmentName($value)) {
            return $name;
        }

        if ($known = self::ABBREVIATIONS[Str::lower($value)] ?? null) {
            return $known;
        }

        // Something already written in capitals is an abbreviation somebody
        // chose, and is left alone. Str::headline() would take a single word
        // for camelCase and hand back "U G C".
        if (preg_match('/^[\p{Lu}\d&.\-]+$/u', $value) === 1) {
            return $value;
        }

        // Str::headline splits on dashes, underscores and camelCase, which is
        // what separates "Food Eng" from Str::title()'s "Food-Eng".
        $words = explode(' ', Str::headline($value));

        $words = array_map(
            fn (string $word) => self::ABBREVIATIONS[Str::lower($word)] ?? $word,
            $words
        );

        return implode(' ', $words);
    }

    /**
     * The same, keyed by the original value — which is what a filter needs,
     * since the key still has to match what is stored.
     *
     * @param  iterable<int, string|null>  $values
     * @return array<string, string>
     */
    public static function map(iterable $values): array
    {
        $options = [];

        foreach ($values as $value) {
            $value = (string) $value;

            if (trim($value) === '') {
                continue;
            }

            $options[$value] = self::for($value);
        }

        return $options;
    }

    /**
     * A department's full name, if this value is one of the several ways the
     * old site referred to it: its slug, its short name, or the key the import
     * carried over.
     */
    private static function departmentName(string $value): ?string
    {
        $key = Str::lower($value);

        $names = Cache::rememberForever('departments.label_lookup', function (): array {
            $lookup = [];

            foreach (Department::query()->get(['name', 'slug', 'short_name', 'legacy_key']) as $department) {
                foreach ([$department->slug, $department->short_name, $department->legacy_key, $department->name] as $alias) {
                    if (filled($alias)) {
                        $lookup[Str::lower((string) $alias)] = $department->name;
                    }
                }
            }

            return $lookup;
        });

        return $names[$key] ?? null;
    }
}
