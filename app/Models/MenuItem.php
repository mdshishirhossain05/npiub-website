<?php

namespace App\Models;

use App\Models\Concerns\RecordsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * A single, admin-editable navigation entry. Items belong to a {@see Menu}
 * (identified by its location, e.g. the main navbar or the top strip) and form
 * a two-level tree — top-level menus and their dropdown children. An item is
 * either a manual link or a "dynamic" placeholder that expands at render time:
 * a page group (auto-lists the published pages of a menu section) or the
 * academic tree (faculties and their departments). This keeps navigation fully
 * editable from the admin panel without losing the parts that update
 * themselves.
 */
class MenuItem extends Model
{
    use RecordsActivity;

    protected $guarded = ['id'];

    protected $casts = [
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    public const TYPE_LINK = 'link';

    public const TYPE_PAGE_GROUP = 'page_group';

    public const TYPE_ACADEMIC = 'academic';

    public const TYPE_HEADING = 'heading';

    public const TYPE_DIVIDER = 'divider';

    /** @return array<string, string> Friendly labels for each item type. */
    public static function typeOptions(): array
    {
        return [
            self::TYPE_LINK => 'Link (label + address)',
            self::TYPE_PAGE_GROUP => 'Auto list — pages of a section',
            self::TYPE_ACADEMIC => 'Auto list — faculties & departments',
            self::TYPE_HEADING => 'Section heading (dropdown only)',
            self::TYPE_DIVIDER => 'Divider line (dropdown only)',
        ];
    }

    /** @return BelongsTo<Menu, $this> */
    public function menu(): BelongsTo
    {
        return $this->belongsTo(Menu::class);
    }

    /** @return BelongsTo<MenuItem, $this> */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /** @return HasMany<MenuItem, $this> */
    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('sort_order');
    }

    protected static function booted(): void
    {
        $flush = function (): void {
            Cache::forget('menu.items');
        };
        static::saved($flush);
        static::deleted($flush);
    }

    /** All active items keyed for tree building, cached. */
    protected static function active(): Collection
    {
        return Cache::rememberForever('menu.items', fn () => static::query()
            ->where('is_active', true)
            ->with('menu:id,location')
            ->orderBy('sort_order')
            ->get());
    }

    /**
     * The rendered menu tree for a location. Each top-level entry is
     * ['label', 'url', 'target', 'items' => [ ... ]] and each dropdown entry is
     * ['label', 'url', 'target'] | ['heading' => ...] | ['divider' => true].
     *
     * @return array<int, array<string, mixed>>
     */
    public static function tree(string $location = 'primary'): array
    {
        $all = static::active();
        $tops = $all
            ->filter(fn (MenuItem $i) => $i->parent_id === null && $i->menu?->location === $location)
            ->sortBy('sort_order');

        $menus = [];
        foreach ($tops as $top) {
            $items = [];
            foreach ($all->where('parent_id', $top->id)->sortBy('sort_order') as $child) {
                foreach ($child->expand() as $expanded) {
                    $items[] = $expanded;
                }
            }

            $menus[] = [
                'label' => $top->label,
                'url' => static::resolveUrl($top->url),
                'target' => $top->target ?: null,
                'items' => $items,
            ];
        }

        return $menus;
    }

    /**
     * Turn one stored item into the one-or-more rendered entries it represents.
     *
     * @return array<int, array<string, mixed>>
     */
    protected function expand(): array
    {
        return match ($this->type) {
            self::TYPE_HEADING => [['heading' => $this->label]],
            self::TYPE_DIVIDER => [['divider' => true]],
            self::TYPE_PAGE_GROUP => $this->expandPageGroup(),
            self::TYPE_ACADEMIC => $this->expandAcademic(),
            default => [[
                'label' => $this->label,
                'url' => static::resolveUrl($this->url),
                'target' => $this->target ?: null,
            ]],
        };
    }

    /** @return array<int, array<string, mixed>> */
    protected function expandPageGroup(): array
    {
        if (blank($this->dynamic_source)) {
            return [];
        }

        return Page::menuFor($this->dynamic_source)
            ->map(fn (Page $p) => ['label' => $p->title, 'url' => url('/'.$p->slug), 'target' => null])
            ->all();
    }

    /** @return array<int, array<string, mixed>> */
    protected function expandAcademic(): array
    {
        $items = [];
        foreach (Faculty::activeNav() as $faculty) {
            $items[] = ['heading' => $faculty->name, 'url' => route('faculty.show', $faculty)];
            foreach ($faculty->departments as $dept) {
                // "Department of Civil Engineering" in the menu, while the
                // department's own name stays what the university typed —
                // the prefix is how a menu names a department, not a rename.
                $items[] = [
                    'label' => Str::startsWith($dept->name, 'Department of')
                        ? $dept->name
                        : 'Department of '.$dept->name,
                    'url' => url('/departments/'.$dept->slug),
                    'target' => null,
                ];
            }
        }

        return $items;
    }

    /** Resolve a stored address to a full URL, leaving external/anchor links as-is. */
    protected static function resolveUrl(?string $raw): string
    {
        $raw = trim((string) $raw);
        if ($raw === '') {
            return '#';
        }
        if (Str::startsWith($raw, ['http://', 'https://', 'mailto:', 'tel:', '#', '//'])) {
            return $raw;
        }

        return url($raw);
    }
}
