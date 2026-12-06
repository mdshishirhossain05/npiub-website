<?php

namespace App\Models;

use App\Models\Concerns\HasSeo;
use App\Models\Concerns\RecordsActivity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

class Page extends Model implements HasMedia
{
    use HasFactory;
    use HasSeo;
    use InteractsWithMedia;
    use RecordsActivity;
    use SoftDeletes;

    /** Masthead dropdown groups a page can be surfaced under. */
    public const GROUP_ABOUT = 'about';

    public const GROUP_ADMISSIONS = 'admissions';

    public const GROUP_RESEARCH = 'research';

    public const GROUP_OFFICES = 'offices';

    public const GROUP_QUICK_LINKS = 'quick_links';

    /** @return array<string, string> Human labels for each menu group. */
    public static function menuGroups(): array
    {
        return [
            self::GROUP_ABOUT => 'About',
            self::GROUP_ADMISSIONS => 'Admissions',
            self::GROUP_RESEARCH => 'Research',
            self::GROUP_OFFICES => 'Offices',
            self::GROUP_QUICK_LINKS => 'Quick Links',
        ];
    }

    protected $guarded = ['id'];

    protected $casts = [
        'is_published' => 'boolean',
        'show_in_menu' => 'boolean',
        'sort_order' => 'integer',
        'staff_person_ids' => 'array',
    ];

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /** A person featured on the page (e.g. the VC/Chairman message portrait). */
    public function featurePerson(): BelongsTo
    {
        return $this->belongsTo(Person::class, 'feature_person_id');
    }

    /**
     * A message written on another page that this page should carry — the
     * Vice-Chancellor's, on the office he holds.
     *
     * Explicit rather than inferred. A page that quietly pulls in another page
     * by a rule nobody can see is a page nobody can fix.
     */
    public function messagePage(): BelongsTo
    {
        return $this->belongsTo(self::class, 'message_page_id');
    }

    /** The officer who heads this office (assigned from the People records). */
    public function getHeadPersonAttribute(): ?Person
    {
        return Person::query()
            ->where('office_page_id', $this->id)
            ->where('is_office_head', true)
            ->where('is_active', true)
            ->orderBy('priority')->orderBy('name')
            ->first();
    }

    /**
     * Active people to show as a card roster on this page (e.g. the Board of
     * Trustees), ordered as they appear elsewhere. Empty when no roster is set.
     *
     * @return Collection<int, Person>
     */
    public function rosterPeople(): Collection
    {
        if (blank($this->roster_type)) {
            return collect();
        }

        return Person::query()
            ->where('type', $this->roster_type)
            ->where('is_active', true)
            ->orderBy('priority')->orderBy('name')
            ->get();
    }

    /**
     * Officers & staff shown on this office page — everyone assigned to this
     * office who is not its head, in admin priority order.
     *
     * Never an adviser. They advise the university and belong to none of its
     * offices, and standing an Advisor (Finance & Accounts) in the Finance &
     * Accounts Office's grid said he was one of its officers. The model refuses
     * to store an office on an adviser at all now; this is the same rule where
     * the page reads it, so a row written straight at the database cannot put
     * one back on screen.
     *
     * @return Collection<int, Person>
     */
    public function staffPeople(): Collection
    {
        return Person::query()
            ->where('office_page_id', $this->id)
            ->where('is_office_head', false)
            ->where('is_active', true)
            ->where('type', '!=', Person::TYPE_ADVISER)
            ->orderBy('priority')->orderBy('name')
            ->get();
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')
            ->where('is_published', true)
            ->orderBy('sort_order')->orderBy('title');
    }

    public function scopePublished($query)
    {
        return $query->where('is_published', true);
    }

    /**
     * Published pages for a given masthead dropdown group, ordered, cached.
     *
     * @return Collection<int, Page>
     */
    public static function menuFor(string $group)
    {
        return Cache::rememberForever("pages.menu.$group", fn () => static::query()
            ->published()
            ->where('menu_group', $group)
            ->where('show_in_menu', true)
            ->orderBy('sort_order')->orderBy('title')
            ->get(['id', 'title', 'slug', 'menu_group', 'sort_order']));
    }

    protected static function booted(): void
    {
        $flush = function () {
            foreach (array_keys(static::menuGroups()) as $group) {
                Cache::forget("pages.menu.$group");
            }

            // The headings on the listing pages are read from here too.
            Cache::forget('pages.sections');
        };
        static::saved($flush);
        static::deleted($flush);
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('og')->singleFile();
        $this->addMediaCollection('banner')->singleFile();
    }
}
