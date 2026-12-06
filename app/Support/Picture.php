<?php

namespace App\Support;

use App\Models\Person;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * The best picture a record actually has.
 *
 * Media Library builds a conversion's URL from a naming convention and does not
 * look to see whether the file is there — so asking for a conversion that was
 * never generated returns a perfectly well-formed URL to nothing. The browser
 * then draws an empty frame, and every conclusion drawn from that empty frame
 * is about the wrong thing: a slideshow looks broken when what is missing is
 * one derived file.
 *
 * This happens for a specific and entirely ordinary reason. A conversion added
 * to a model today does not exist for anything uploaded yesterday, because
 * conversions are generated when the file is stored. The originals are intact;
 * only the derivatives are missing, and only for the older rows.
 *
 * So each conversion is offered only if the record says it was generated, and
 * the original is the last resort. `php artisan media-library:regenerate` fills
 * the gaps in properly; this makes the page correct in the meantime, and
 * correct in the general case, since nothing guarantees a queued conversion has
 * finished by the time somebody loads the page.
 */
class Picture
{
    /**
     * The first usable URL: each named conversion in turn, then the original.
     *
     * @param  string  ...$conversions  preferred first
     */
    public static function from(?HasMedia $record, string $collection, string ...$conversions): ?string
    {
        $url = self::of($record, $collection, ...$conversions);

        if ($url !== null) {
            return $url;
        }

        // One person, one face. Somebody holding two posts has a record in each
        // list, and the photograph is usually uploaded to only one of them — so
        // the same man appeared with his portrait among the faculty and with
        // his initials in a grey box at the IQAC. Where the two records have
        // been joined, the other one's picture is his picture.
        //
        // Only when this record has none of its own: a photograph uploaded here
        // is never passed over in favour of another.
        //
        // One look, not a second call to this method. Two records pointing at
        // each other — which the panel does not prevent, and a slip produces —
        // sent it round and round until the process died, taking the page with
        // it. The same trap as profileUrl(), missed here because a photograph
        // is fetched in a different place from a link.
        if ($record instanceof Person) {
            $canonical = $record->canonical();

            if ($canonical->getKey() !== $record->getKey()) {
                return self::of($canonical, $collection, ...$conversions);
            }
        }

        return null;
    }

    /**
     * The same picture at every width that was actually generated.
     *
     * A full-bleed photograph served at one size is the single loudest signal
     * that a site was assembled rather than made. One 1920px file has to cover
     * a 390px phone, which downloads six times the pixels it can draw, and a
     * 1920px laptop at 2× device pixel ratio, which wants 3840 and is handed
     * half of that to stretch. Stretched is what "low resolution" looks like,
     * and it is why a page can be perfectly composed and still read as cheap.
     *
     * The browser picks from this list using the real viewport and the real
     * screen, which is knowledge no server has. Descriptors are the
     * conversions' own widths, so a conversion that was never generated is
     * simply absent rather than a well-formed URL to nothing.
     *
     * @param  array<string, int>  $widths  conversion name => its pixel width
     */
    public static function srcset(?HasMedia $record, string $collection, array $widths): ?string
    {
        $media = $record?->getMedia($collection)->first();

        if (! $media instanceof Media) {
            return null;
        }

        $set = [];

        foreach ($widths as $conversion => $width) {
            if (! $media->hasGeneratedConversion($conversion)) {
                continue;
            }

            $url = $media->getUrl($conversion);

            if ($url !== '') {
                $set[] = $url.' '.$width.'w';
            }
        }

        // One candidate is not a choice; the browser would take it whatever the
        // screen, which is what src already does. Saying so in a srcset only
        // adds a header's worth of bytes to every page that carries it.
        return count($set) > 1 ? implode(', ', $set) : null;
    }

    /**
     * The best URL this one record has, with nothing borrowed from anywhere.
     *
     * @param  string  ...$conversions  preferred first
     */
    private static function of(?HasMedia $record, string $collection, string ...$conversions): ?string
    {
        // getMedia() rather than getFirstMedia(): the first is on the HasMedia
        // interface, the second only on the trait that implements it, and a
        // helper that takes the interface has to stay inside it.
        $media = $record?->getMedia($collection)->first();

        if (! $media instanceof Media) {
            return null;
        }

        foreach ($conversions as $conversion) {
            if ($media->hasGeneratedConversion($conversion)) {
                $url = $media->getUrl($conversion);

                if ($url !== '') {
                    return $url;
                }
            }
        }

        return $media->getUrl() ?: null;
    }
}
