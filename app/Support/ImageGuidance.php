<?php

namespace App\Support;

use Filament\Forms\Components\BaseFileUpload;

/**
 * What to upload, said once, in the place where somebody is choosing a file.
 *
 * Every image field had its own sentence of advice and they disagreed with
 * each other: "about 1920 × 900 pixels", "about 800 × 1000", "high
 * resolution". None of them was enforced, so the site accepted whatever came
 * and then looked soft for a reason invisible from the admin panel — the
 * single most common way a carefully built site ends up reading as cheap.
 *
 * Two things are needed and neither works alone. A number the upload enforces,
 * so a picture that cannot do the job is refused while somebody is still
 * looking at it; and a sentence that says what to do instead, because "invalid"
 * is not an instruction.
 *
 * The sentence names the actual cause, which is almost never that nobody owns
 * a good photograph. It is that the one to hand was saved from Facebook,
 * WhatsApp or a web page, where it was already reduced to a fraction of its
 * size. On screen in the chat it looks perfect; across a 2560px banner it is a
 * blur, and no setting on this site can put back detail that is not in the
 * file.
 *
 * The widths here are minimums, not targets. The site makes its own smaller
 * copies for phones and tablets — see Slider::WIDTHS — so a larger original is
 * never wasted, and the right instruction is always "upload the biggest you
 * have".
 */
class ImageGuidance
{
    /**
     * A full-screen banner: the home slider, a department masthead.
     *
     * Drawn at up to 2560px and on a 2× screen asked for more than that, so
     * this is the one picture on the site where 4K is the honest
     * recommendation rather than a slogan. The floor is 1920 and not 2560
     * because a refusal that turns away usable photographs teaches people to
     * work around the panel rather than to upload better pictures.
     */
    public const BANNER = 'banner';

    /** A card or article cover: news, events, research, a faculty, an album. */
    public const COVER = 'cover';

    /** One picture in a gallery, which opens to fill most of a screen. */
    public const GALLERY = 'gallery';

    /** A face: a staff portrait, an alumnus. Square-cropped and never large. */
    public const PORTRAIT = 'portrait';

    /** The enforced minimum width in pixels, by kind. */
    private const MINIMUM = [
        self::BANNER => 1920,
        self::COVER => 1200,
        self::GALLERY => 1400,
        self::PORTRAIT => 700,
    ];

    /** What to aim for, which is always more than the minimum. */
    private const IDEAL = [
        self::BANNER => '3840 × 2160 (4K) is ideal, and 2560 × 1440 is fine',
        self::COVER => '2000 pixels wide or more is ideal',
        self::GALLERY => '2400 pixels wide or more is ideal',
        self::PORTRAIT => '1200 × 1500 or more is ideal',
    ];

    /** Where the picture ends up, so the advice reads as a reason. */
    private const USE_CASE = [
        self::BANNER => 'This fills a whole screen, edge to edge.',
        self::COVER => 'This is cropped to a card and also opens at full width on the item’s own page.',
        self::GALLERY => 'This opens almost full-screen when somebody clicks it.',
        self::PORTRAIT => 'This is shown small, but on a high-resolution screen a small picture still needs about twice its own width in pixels.',
    ];

    /**
     * The sentence under the field.
     *
     * @param  string|null  $extra  anything true of this field alone
     */
    public static function help(string $kind, ?string $extra = null): string
    {
        return trim(implode(' ', array_filter([
            self::USE_CASE[$kind],
            'Upload the largest, sharpest original you have: at least '.self::MINIMUM[$kind].' pixels wide — '.self::IDEAL[$kind].'.',
            'Straight from a camera or phone is right. A photo saved from Facebook, WhatsApp or a web page has already been shrunk and will look blurred here however good it looked there.',
            'The site makes its own smaller copies for phones, so a bigger file is never wasted.',
            $extra,
        ])));
    }

    /**
     * The rule that enforces it.
     *
     * Width only. A height rule would refuse perfectly good panoramas, and the
     * fault being guarded against — a picture stretched across a screen it has
     * no pixels for — is a width problem.
     *
     * @return array<int, string>
     */
    public static function rules(string $kind): array
    {
        return ['dimensions:min_width='.self::MINIMUM[$kind]];
    }

    /**
     * What to say when it is refused, which has to be what to do instead.
     *
     * @return array<string, string>
     */
    public static function messages(string $kind): array
    {
        return [
            // No :attribute here. Laravel fills that with the field's name, not
            // the picture's size, so "This picture is only cover" is what the
            // obvious wording produces.
            'dimensions' => 'This picture is too small for where it is used — it would be stretched and look blurred. '
                .'Please upload one at least '.self::MINIMUM[$kind].' pixels wide — '.self::IDEAL[$kind].'. '
                .'If you saved it from Facebook or WhatsApp, look for the original instead: those copies are already reduced.',
        ];
    }

    /**
     * All three on a field at once, so no upload can carry one and not another.
     *
     * @template T of BaseFileUpload
     *
     * @param  T  $field
     * @return T
     */
    public static function apply(BaseFileUpload $field, string $kind, ?string $extra = null): BaseFileUpload
    {
        return $field
            ->maxSize(UploadLimit::kilobytes())
            ->rules(self::rules($kind))
            ->validationMessages(self::messages($kind))
            ->helperText(self::help($kind, $extra));
    }

    /** The minimum width, for anything that needs to state it separately. */
    public static function minimum(string $kind): int
    {
        return self::MINIMUM[$kind];
    }
}
