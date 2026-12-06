<?php

namespace App\Models;

use App\Models\Concerns\RecordsActivity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class Slider extends Model implements HasMedia
{
    use HasFactory;
    use InteractsWithMedia;
    use RecordsActivity;

    protected $guarded = ['id'];

    protected $casts = [
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function scopeActive($query)
    {
        return $query->where('is_active', true)->orderBy('sort_order');
    }

    /**
     * The widths the hero is actually drawn at, so the browser can pick one.
     *
     * One 1920px file covered everything: a 390px phone downloading six times
     * the pixels it can draw, and a 1920px laptop at 2× device pixel ratio
     * being handed half of what it wants and stretching the difference.
     * Stretched is what "low resolution" looks like on a page that is
     * otherwise composed, which is why this is a design fix and not a
     * performance one — though it is both.
     *
     * 2560 is the top because above it the file costs more than the screen can
     * show: at 3× the saving in sharpness is past what anyone can see, and the
     * picture is already the heaviest thing on the front page.
     *
     * @var array<string, int>
     */
    public const WIDTHS = ['phone' => 960, 'tab' => 1440, 'web' => 1920, 'wide' => 2560];

    /**
     * What an upload has to be for any of this to help.
     *
     * Serving four widths of a 1200px photograph is four ways of showing a
     * 1200px photograph. The panel refuses anything narrower than this, with
     * the reason, rather than accepting it and letting the front page look
     * soft for reasons nobody can see from the admin.
     */
    public const MIN_UPLOAD_WIDTH = 1920;

    public function registerMediaConversions(?Media $media = null): void
    {
        // Fit::Max, not width(): width() resizes in both directions, so a
        // 1600px original would be blown up to 2560 and served as though it
        // were sharp — a bigger file carrying no more detail, which is the
        // exact fault this set of widths exists to fix. Max only ever reduces,
        // so a small original simply produces small files.
        //
        // Quality written down rather than left to the default. The default is
        // a library's opinion and it changes between versions; this is the one
        // photograph on the site that fills a screen, so the number it is
        // compressed at belongs in the repository where it can be argued with.
        foreach (self::WIDTHS as $name => $width) {
            $this->addMediaConversion($name)
                ->fit(Fit::Max, $width, $width)
                ->format('webp')
                ->quality(82)
                ->nonQueued();
        }
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('image')->singleFile();
    }
}
