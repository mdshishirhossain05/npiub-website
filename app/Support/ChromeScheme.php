<?php

namespace App\Support;

use App\Models\SiteSetting;

/**
 * The colour of the site's chrome — masthead, utility strip, news ticker and
 * footer — chosen from the admin panel.
 *
 * Only the chrome. The content below it keeps its greens, golds and paper
 * whites, because those carry text and were settled against the contrast
 * rules; a colour picker pointed at them is a way to make the site
 * unreadable from a form.
 *
 * Three things make this safe to hand over:
 *
 * 1. The ready-made schemes are measured, not guessed. Two of them are the
 *    crest's own colours, sampled from the crest itself and darkened to the
 *    depth a header band needs. White on the lightest of them is 9.4:1.
 * 2. A custom colour is allowed, and checked — against both the white the
 *    masthead uses and the softened mix the footer uses, because the mix is
 *    the weaker of the two and fails first. The form says so before anything
 *    is saved rather than after.
 * 3. The default emits no CSS at all. Until somebody chooses something, the
 *    site is byte-for-byte what it was.
 *
 * The quieter text on the chrome is mixed from the chrome itself in the
 * stylesheet, so it follows whatever is chosen here without being chosen too.
 */
class ChromeScheme
{
    public const GROUP = 'appearance';

    public const KEY = 'chrome_scheme';

    public const CUSTOM = 'custom';

    /** What the site ships with, and what "no choice made" means. */
    public const DEFAULT = 'deep-green';

    /**
     * The ornamental gold: rules, dots, card edges, hover borders. Safe to
     * hand over because nothing is read in it — the small-caps labels take
     * --gold-ink, which is a green and stays where it is.
     */
    public const ACCENT_DEFAULT = '#c9a227';

    /** What normal-sized text is meant to reach against its background. */
    public const READABLE = 4.5;

    /**
     * How much of the chrome is mixed into white for its quieter text. Must
     * match --on-chrome-soft in the stylesheet: this is the footer's body,
     * and it is the first thing to become unreadable as a chrome colour
     * lightens.
     */
    private const SOFT_MIX = 0.32;

    /**
     * The measured colours of the crest, sampled from public/images/logo.png.
     * Kept here because they are a fact about the university rather than a
     * decision, and every scheme below is derived from one of them.
     *
     * @var array<string, string>
     */
    public const CREST = [
        'blue' => '#2f2c83',   // HSL(242, 50%, 34%) — the largest blue area
        'red' => '#d8281d',    // HSL(  4, 76%, 48%) — the largest area of all
        'green' => '#05743e',  // HSL(151, 92%, 24%)
    ];

    /**
     * @var array<string, array{label: string, note: string, chrome: string, deep: string, accent: string}>
     */
    public const SCHEMES = [
        'deep-green' => [
            'label' => 'Deep Green',
            'note' => 'What the site ships with. The crest green, so header, footer and pages '
                .'are one family and the gold is the only contrast left.',
            'chrome' => '#06512d',
            'deep' => '#03351d',
            'accent' => '#c9a227',
        ],
        'marine' => [
            'label' => 'Marine Blue',
            'note' => 'A blue chrome over green pages. The crest blue with the violet taken '
                .'out, so the two families sit quietly together.',
            'chrome' => '#0f3562',
            'deep' => '#0b2342',
            'accent' => '#c9a227',
        ],
        'crest-navy' => [
            'label' => 'Crest Navy',
            'note' => 'The ribbon blue from the crest itself. The most faithful to the '
                .'university’s own colours, and the most violet.',
            'chrome' => '#1d1b55',
            'deep' => '#111038',
            'accent' => '#c9a227',
        ],
    ];

    /**
     * Everything a preview needs to draw one scheme.
     *
     * @return array{chrome: string, deep: string, soft: string, accent: string, contrast: float, readable: bool, ordered: bool}
     */
    public static function preview(string $chrome, string $deep, ?string $accent = null): array
    {
        $chrome = self::normalise($chrome) ?? self::SCHEMES[self::DEFAULT]['chrome'];
        $deep = self::normalise($deep) ?? self::SCHEMES[self::DEFAULT]['deep'];

        return [
            'chrome' => $chrome,
            'deep' => $deep,
            'soft' => self::softText($deep),
            'accent' => self::normalise($accent) ?? self::ACCENT_DEFAULT,
            'contrast' => self::contrastWithWhite($chrome),
            'readable' => self::isReadable($chrome) && self::isReadable($deep),
            'ordered' => self::isDarkerThan($deep, $chrome),
        ];
    }

    /** Whether one colour is genuinely the darker of a pair. */
    public static function isDarkerThan(?string $darker, ?string $lighter): bool
    {
        $darker = self::normalise($darker);
        $lighter = self::normalise($lighter);

        if ($darker === null || $lighter === null) {
            return true;
        }

        return self::luminance($darker) <= self::luminance($lighter);
    }

    /** The scheme key in force, falling back to the shipped default. */
    public static function current(): string
    {
        $chosen = (string) SiteSetting::get(self::GROUP, self::KEY, self::DEFAULT);

        return $chosen === self::CUSTOM || array_key_exists($chosen, self::SCHEMES)
            ? $chosen
            : self::DEFAULT;
    }

    /**
     * The two colours in force: the chrome and its deeper shade.
     *
     * @return array{chrome: string, deep: string, accent: string}
     */
    public static function colours(): array
    {
        $current = self::current();
        $accent = self::hex(SiteSetting::get(self::GROUP, 'chrome_accent'), self::ACCENT_DEFAULT);

        if ($current === self::CUSTOM) {
            return [
                'chrome' => self::hex(SiteSetting::get(self::GROUP, 'chrome_custom'), self::SCHEMES[self::DEFAULT]['chrome']),
                'deep' => self::hex(SiteSetting::get(self::GROUP, 'chrome_custom_deep'), self::SCHEMES[self::DEFAULT]['deep']),
                'accent' => $accent,
            ];
        }

        return [
            'chrome' => self::SCHEMES[$current]['chrome'],
            'deep' => self::SCHEMES[$current]['deep'],
            'accent' => $accent,
        ];
    }

    /**
     * The style block the page needs, or an empty string when it needs none.
     *
     * Nothing is emitted for the default. A site nobody has touched should not
     * carry a single byte it did not carry before this page existed.
     */
    public static function css(): string
    {
        $colours = self::colours();

        $rules = [];

        if (self::current() !== self::DEFAULT) {
            // The chrome is one colour in both themes, as it is in the
            // stylesheet.
            $rules[] = sprintf(
                ':root,:root[data-theme="dark"]{--navy:%s;--navy-deep:%s}',
                $colours['chrome'],
                $colours['deep']
            );
        }

        if ($colours['accent'] !== self::ACCENT_DEFAULT) {
            // Light theme only, and deliberately at :root so the dark theme's
            // own gold — a lighter value, chosen for a dark ground — still
            // wins on specificity. One picker cannot sensibly set both.
            $rules[] = sprintf(':root{--gold:%s}', $colours['accent']);
        }

        return implode('', $rules);
    }

    /**
     * Whether the text the chrome carries stays readable on it.
     *
     * Two things sit on the chrome, and checking only the louder one was my
     * first mistake here. The masthead's lettering is white; the footer's
     * body is a softened mix of the chrome itself. The mix is always the
     * weaker of the two, and it is what fails first — a mid blue can carry
     * white at 5.5:1 and put its own footer text at 3.4:1, which is a footer
     * nobody can read on a colour that passed the check.
     */
    public static function isReadable(?string $hex): bool
    {
        $hex = self::normalise($hex);

        return $hex !== null
            && self::contrastWithWhite($hex) >= self::READABLE
            && self::contrastWithSoftText($hex) >= self::READABLE;
    }

    /** White-on-this contrast, for saying why rather than only that. */
    public static function contrastWithWhite(string $hex): float
    {
        return self::contrast('#ffffff', self::normalise($hex) ?? '#ffffff');
    }

    /** The footer's quieter text against the chrome it sits on. */
    public static function contrastWithSoftText(string $hex): float
    {
        $hex = self::normalise($hex) ?? '#ffffff';

        return self::contrast(self::softText($hex), $hex);
    }

    /** The colour the stylesheet mixes for the chrome's quieter text. */
    public static function softText(string $hex): string
    {
        $hex = self::normalise($hex) ?? '#ffffff';

        $channel = static fn (int $offset): int => (int) round(
            hexdec(substr($hex, $offset, 2)) * self::SOFT_MIX + 255 * (1 - self::SOFT_MIX)
        );

        return sprintf('#%02x%02x%02x', $channel(1), $channel(3), $channel(5));
    }

    private static function contrast(string $foreground, string $background): float
    {
        $a = self::luminance($foreground);
        $b = self::luminance($background);

        return (max($a, $b) + 0.05) / (min($a, $b) + 0.05);
    }

    public static function luminance(string $hex): float
    {
        $channels = array_map(static function (int $value): float {
            $c = $value / 255;

            return $c <= 0.03928 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4;
        }, [
            (int) hexdec(substr($hex, 1, 2)),
            (int) hexdec(substr($hex, 3, 2)),
            (int) hexdec(substr($hex, 5, 2)),
        ]);

        return 0.2126 * $channels[0] + 0.7152 * $channels[1] + 0.0722 * $channels[2];
    }

    /** A six-digit hex, or null for anything that is not one. */
    public static function normalise(?string $hex): ?string
    {
        $hex = strtolower(trim((string) $hex));

        if (preg_match('/^#[0-9a-f]{6}$/', $hex) === 1) {
            return $hex;
        }

        // A three-digit hex is a perfectly ordinary thing to type.
        if (preg_match('/^#([0-9a-f])([0-9a-f])([0-9a-f])$/', $hex, $m) === 1) {
            return '#'.$m[1].$m[1].$m[2].$m[2].$m[3].$m[3];
        }

        return null;
    }

    private static function hex(mixed $value, string $fallback): string
    {
        return self::normalise(is_string($value) ? $value : null) ?? $fallback;
    }
}
