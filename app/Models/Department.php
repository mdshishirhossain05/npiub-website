<?php

namespace App\Models;

use App\Models\Concerns\HasSeo;
use App\Models\Concerns\RecordsActivity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Cache;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class Department extends Model implements HasMedia
{
    use HasFactory;
    use HasSeo;
    use InteractsWithMedia;
    use RecordsActivity;
    use SoftDeletes;

    protected $guarded = ['id'];

    protected $casts = [
        'is_active' => 'boolean',
        'show_dean_message' => 'boolean',
        'priority' => 'integer',
        'established_year' => 'integer',
        'facilities' => 'array',
        'extra_stats' => 'array',
        'fee_items' => 'array',
        'scholarship_groups' => 'array',
        'admission_contacts' => 'array',
    ];

    /**
     * Accent colour for this department's page.
     *
     * Its own if it has been given one, otherwise its faculty's. Five
     * departments choosing five hues is not a colour system; three faculties
     * choosing three is — Engineering, Business, Arts — and a reader who
     * learns that once can use it on every page afterwards. A department that
     * genuinely needs to differ still says so and wins.
     */
    public function accent(): string
    {
        return $this->accent_color ?: ($this->faculty?->accent_color ?: '#0f5a34');
    }

    /**
     * Active departments for navigation/footer, cached to avoid a query on
     * every page load. Busted automatically when a department changes.
     */
    public static function activeNav()
    {
        return Cache::rememberForever('departments.active_nav', fn () => static::query()
            ->where('is_active', true)
            ->orderBy('priority')->orderBy('name')
            ->get(['id', 'name', 'slug', 'short_name']));
    }

    protected static function booted(): void
    {
        $flush = function () {
            Cache::forget('departments.active_nav');
            Cache::forget('faculties.active_nav');
            // Filter dropdowns read department names through this to turn a
            // stored key like "cse" into the full name.
            Cache::forget('departments.label_lookup');
        };
        static::saved($flush);
        static::deleted($flush);
    }

    /** @return BelongsTo<Faculty, $this> */
    public function faculty(): BelongsTo
    {
        return $this->belongsTo(Faculty::class);
    }

    /**
     * The head of this department.
     *
     * Annotated like faculty() above. Without it the relation resolves to a
     * bare Model, so reading anything off it — $department->head->id, which
     * the department page now does to keep the head out of the faculty grid —
     * is an undefined property as far as static analysis is concerned. The
     * fix belongs here rather than at the one call site, because every other
     * caller has the same gap.
     *
     * @return BelongsTo<Person, $this>
     */
    public function head(): BelongsTo
    {
        return $this->belongsTo(Person::class, 'head_person_id');
    }

    public function people(): HasMany
    {
        return $this->hasMany(Person::class);
    }

    public function programs(): HasMany
    {
        return $this->hasMany(Program::class);
    }

    public function alumni(): HasMany
    {
        return $this->hasMany(Alumnus::class);
    }

    public function galleryAlbums(): HasMany
    {
        return $this->hasMany(GalleryAlbum::class);
    }

    public function notices(): HasMany
    {
        return $this->hasMany(Notice::class);
    }

    public function research(): HasMany
    {
        return $this->hasMany(Research::class);
    }

    /** The dean of this department's faculty, if any. */
    public function dean(): ?Person
    {
        return $this->faculty?->dean_person_id
            ? Person::find($this->faculty->dean_person_id)
            : null;
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /**
     * The banner's widths, by conversion name.
     *
     * 'hero' keeps its old name at its old width: renaming it would orphan
     * every conversion already generated, and a banner that disappears from
     * every department page is a steep price for a tidier key.
     *
     * @var array<string, int>
     */
    public const HERO_WIDTHS = ['hero_phone' => 960, 'hero_tab' => 1440, 'hero' => 1920, 'hero_wide' => 2560];

    public function registerMediaConversions(?Media $media = null): void
    {
        $this->addMediaConversion('thumb')->width(600)->format('webp')->nonQueued();

        // The same full-bleed banner as the front page, and so the same fault:
        // one width for a 390px phone and a 2× desktop alike. Named after the
        // slider's widths so the two stay the same set, and Fit::Max so a
        // small original is never blown up and served as though it were sharp.
        foreach (self::HERO_WIDTHS as $name => $width) {
            $this->addMediaConversion($name)
                ->fit(Fit::Max, $width, $width)
                ->format('webp')
                ->quality(82)
                ->nonQueued()
                ->performOnCollections('hero');
        }
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('image')->singleFile();
        $this->addMediaCollection('hero')->singleFile();
    }
}
