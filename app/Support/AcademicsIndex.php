<?php

namespace App\Support;

use App\Models\SiteSetting;

/**
 * How the home page lists its faculties and departments.
 *
 * There are three honest answers to this section and which one is right
 * depends on something the stylesheet cannot know: whether the university has
 * photographs of its own departments, and how many of them it has yet.
 *
 * The accordion is the better one when it does. A laboratory, a studio, a
 * workshop — shown large, those say what a paragraph cannot. It opens one
 * panel at a time, and the panels that are closed are 146px wide at 1440px,
 * which is a 1:3 slot. No photograph reads at 1:3. Measured on the live page,
 * what the closed panels actually showed was banner lettering sliced
 * mid-word: "…sity of B…", "…ta, Singair, Manikga…", "Place: Gonokb…", some
 * of it colliding with the department's own label.
 *
 * The index is the better one when it does not. It shows every department at
 * once with its degrees beside it, grouped under its faculty, and asks the
 * reader for no hover — which is the other thing the accordion cannot do,
 * because a phone has no pointer to hover with.
 *
 * The cards are the answer in between, and the one to choose while the
 * photographs are still being collected. Every department is an equal card
 * with its picture at four by three — seen rather than glimpsed — and a
 * department with none yet draws a band of its own colour with its short name
 * on it, so the row stays even rather than showing a hole where a photograph
 * is missing.
 *
 * So this is a setting rather than a decision taken here. The default is the
 * accordion, which is what the site already does, so nothing moves until
 * somebody chooses otherwise.
 */
class AcademicsIndex
{
    public const GROUP = 'home';

    public const KEY = 'academics_style';

    public const DEFAULT = 'accordion';

    /**
     * @var array<string, array{label: string, note: string}>
     */
    public const STYLES = [
        'accordion' => [
            'label' => 'Panels that open',
            'note' => 'Each department is a photograph. One is open at a time and the rest wait '
                .'beside it as narrow strips; moving the pointer onto a strip opens it. Choose '
                .'this when the departments have photographs of their own — a laboratory, a '
                .'workshop, a studio. A closed strip is about a sixth of the width of the open '
                .'one, so a picture in it is seen as a sliver: anything with lettering in it, '
                .'such as a banner, is cut mid-word.',
        ],
        'cards' => [
            'label' => 'Cards with pictures',
            'note' => 'Every department at once as an equal card: its photograph above, then the '
                .'faculty, the name and the degrees it teaches. The picture is shown at four by '
                .'three rather than as a narrow strip, so it is seen rather than glimpsed. A '
                .'department with no picture yet draws a band of its own colour with its short '
                .'name on it instead, so the row stays even while the photographs are collected '
                .'one by one.',
        ],
        'index' => [
            'label' => 'Index of programmes',
            'note' => 'Every department at once, grouped under its faculty, with the degrees it '
                .'teaches listed beside the name and a line of its own colour down the left. No '
                .'photographs, and nothing to hover over — a reader sees the whole of what is '
                .'taught here without moving the pointer, which is also what a phone gets. '
                .'Choose this when the departments have no pictures of their own yet.',
        ],
    ];

    /** The style in force, falling back to the shipped default. */
    public static function current(): string
    {
        $value = (string) SiteSetting::get(self::GROUP, self::KEY, self::DEFAULT);

        return array_key_exists($value, self::STYLES) ? $value : self::DEFAULT;
    }

    /** The choices, as the admin panel wants them: value => label. */
    public static function options(): array
    {
        return array_map(fn (array $s) => $s['label'], self::STYLES);
    }

    /** The explanations, keyed the same way. */
    public static function notes(): array
    {
        return array_map(fn (array $s) => $s['note'], self::STYLES);
    }
}
