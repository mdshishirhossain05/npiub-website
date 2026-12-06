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
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class Faculty extends Model implements HasMedia
{
    use HasFactory;
    use HasSeo;
    use InteractsWithMedia;
    use RecordsActivity;
    use SoftDeletes;

    protected $guarded = ['id'];

    protected $casts = [
        'is_active' => 'boolean',
        'priority' => 'integer',
    ];

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('cover')->singleFile();
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        $this->addMediaConversion('large')->width(1600)->format('webp')->nonQueued();
    }

    /** Active faculties (with their departments) for the academics index, cached. */
    public static function activeNav()
    {
        return Cache::rememberForever('faculties.active_nav', fn () => static::query()
            ->where('is_active', true)
            ->with(['departments' => fn ($q) => $q->where('is_active', true)->orderBy('priority')->orderBy('name')
                ->with(['programs' => fn ($p) => $p->where('is_active', true)->orderBy('priority')->orderBy('name')])])
            ->orderBy('priority')->orderBy('name')
            ->get());
    }

    protected static function booted(): void
    {
        $flush = function (): void {
            Cache::forget('faculties.active_nav');
        };
        static::saved($flush);
        static::deleted($flush);
    }

    public function departments(): HasMany
    {
        return $this->hasMany(Department::class)->orderBy('priority')->orderBy('name');
    }

    public function dean(): BelongsTo
    {
        return $this->belongsTo(Person::class, 'dean_person_id');
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
