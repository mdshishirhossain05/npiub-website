<?php

namespace App\Support;

use App\Models\SiteSetting;

/**
 * How a page opens: a full-bleed photograph, edge to edge.
 *
 * This is the fourth attempt and the earlier three are gone, so the reasoning
 * is worth keeping in one place.
 *
 * The first offered six arrangements that all looked alike, because all six
 * moved the box and none changed the vocabulary inside it. The second replaced
 * the hero with a newspaper front page, which answered a question nobody had
 * asked. The third was three arrangements that were honestly one idea — a box
 * of words near a photograph — separated by nothing more than margin.
 *
 * These three are three ideas. What differs is the structure, not the
 * placement: the frames named down the side, a column floor to ceiling beside
 * the picture, or the frames shown as pictures you can click.
 *
 * A note that is physics rather than taste: white lettering laid over an
 * arbitrary photograph cannot be guaranteed readable, because the photograph
 * changes and the letters do not. WCAG asks for 4.5:1 and a photograph offers
 * no such promise. So either the words sit on something of their own
 * (`curtain`), or there is a scrim — and then the contrast is measured against
 * the scrim's darkest band rather than against the picture.
 */
class Masthead
{
    public const GROUP = 'appearance';

    public const KEY = 'masthead';

    /**
     * The two places a banner appears, each choosing its own arrangement.
     *
     * They were one setting, on the reasoning that a site reads as one
     * publication. That is true of type and colour; it is not true here,
     * because the two carry different pictures. The home page gets a slider of
     * whatever the university chooses; a department page gets one photograph
     * and often none at all. The arrangement that suits three convocation
     * photographs is not the one that suits a single laboratory.
     *
     * @var array<string, array{key: string, label: string, note: string}>
     */
    public const SURFACES = [
        'home' => [
            'key' => self::KEY,
            'label' => 'The home page',
            'note' => 'The slider at the top of the front page, with as many frames as there are slides.',
        ],
        'department' => [
            'key' => 'masthead_department',
            'label' => 'Department pages',
            'note' => 'The banner on every department page. One photograph, no slider — a department with none opens on a field of its own colour with the crest on it.',
        ],
    ];

    /** The stored key for a surface, falling back to the home page's. */
    public static function key(string $surface): string
    {
        return self::SURFACES[$surface]['key'] ?? self::KEY;
    }

    public const DEFAULT = 'index';

    /**
     * @var array<string, array{label: string, note: string, covers: string}>
     */
    public const STYLES = [
        'index' => [
            'label' => 'Named index',
            'note' => 'The photograph fills the screen, the words sit along the bottom, and down '
                .'the right-hand side every slide is listed by name and number — so a reader can '
                .'see what else is coming and go straight to it. Most university sliders hide '
                .'that behind a row of identical dots.',
            'covers' => 'A shade over the lower half',
        ],
        'curtain' => [
            'label' => 'Column beside',
            'note' => 'A deep column runs from the top of the screen to the bottom down one side '
                .'with the words inside it, and the photograph is seen at full height beside it — '
                .'the only arrangement here that never cuts the top or the bottom off a picture.',
            'covers' => 'A strip down one side',
        ],
        'deck' => [
            'label' => 'Deck of frames',
            'note' => 'The photograph fills the screen with very few words on it, and the other '
                .'slides are shown in the corner as small pictures you can see and click. The '
                .'least reading of any of them.',
            'covers' => 'A shade over the lower third',
        ],
    ];

    /**
     * The style in force for a surface.
     *
     * A surface that has never been set follows the home page rather than the
     * shipped default, so splitting one setting into two changes nothing on
     * anybody's site until they choose to change it.
     */
    public static function current(string $surface = 'home'): string
    {
        $home = (string) SiteSetting::get(self::GROUP, self::KEY, self::DEFAULT);
        $home = array_key_exists($home, self::STYLES) ? $home : self::DEFAULT;

        if ($surface === 'home') {
            return $home;
        }

        $chosen = (string) SiteSetting::get(self::GROUP, self::key($surface), $home);

        return array_key_exists($chosen, self::STYLES) ? $chosen : $home;
    }

    /**
     * Resolve a style name to one that exists.
     *
     * All three are finished with or without a photograph — the field carries
     * the university's crest instead — so nothing here falls back on account of
     * a missing upload, which most departments still have.
     */
    public static function forPage(?string $style = null, string $surface = 'home'): string
    {
        return $style !== null && array_key_exists($style, self::STYLES)
            ? $style
            : self::current($surface);
    }

    /**
     * How the picture is cropped when the screen is a different shape from the
     * photograph — which, full-bleed, is always.
     *
     * A full-width picture is cropped to fit at every window size, and the part
     * it drops is decided by this. The default keeps the middle, which cuts the
     * sky off a building and the feet off a group; the other two exist because
     * whoever uploaded the photograph knows which end of it matters.
     *
     * @var array<string, string>
     */
    public const FOCUS = [
        'top' => 'Keep the top (buildings, skylines)',
        'center' => 'Keep the middle',
        'bottom' => 'Keep the bottom (groups, foregrounds)',
    ];

    /** A focal point that is safe to put in a style attribute. */
    public static function focus(?string $focus): string
    {
        return array_key_exists((string) $focus, self::FOCUS) ? (string) $focus : 'center';
    }

    /**
     * A ledger row: a short capitalised fact and nothing else.
     *
     * Blank values are dropped rather than printed as an empty cell, because a
     * ledger with a gap in it reads as broken data — which, on a page whose
     * whole job is to look like a real institution, is worse than a shorter
     * ledger.
     *
     * @param  array<int, string|null>  $facts
     * @return array<int, string>
     */
    public static function ledger(array $facts): array
    {
        return array_values(array_filter(
            array_map(fn ($f) => trim((string) $f), $facts),
            fn (string $f) => $f !== '',
        ));
    }

    /**
     * "Four Programmes" rather than "4 Programmes".
     *
     * Small numbers are spelled out in running text by every style guide a
     * university would recognise, and a masthead is running text.
     */
    public static function count(int $n, string $singular, string $plural): ?string
    {
        if ($n < 1) {
            return null;
        }

        $words = [1 => 'One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight', 'Nine', 'Ten'];

        return ($words[$n] ?? (string) $n).' '.($n === 1 ? $singular : $plural);
    }
}
