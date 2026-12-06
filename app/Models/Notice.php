<?php

namespace App\Models;

use App\Models\Concerns\HasSeo;
use App\Models\Concerns\RecordsActivity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

/**
 * @property Carbon|null $pin_until
 */
class Notice extends Model implements HasMedia
{
    use HasFactory;
    use HasSeo;
    use InteractsWithMedia;
    use RecordsActivity;
    use SoftDeletes;

    protected $guarded = ['id'];

    protected $casts = [
        'notice_date' => 'date',
        'pin_until' => 'date',
        'is_important' => 'boolean',
        'views' => 'integer',
    ];

    /**
     * Which department issued this notice. Optional: a notice with none is a
     * university-wide one. It is also the fence a department editor works
     * inside, which is why the column is filled in rather than left unused.
     */
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function scopePublished($query)
    {
        return $query->where('status', 'published');
    }

    public function isPinned(): bool
    {
        return $this->is_important && (! $this->pin_until || $this->pin_until->gte(today()));
    }

    public function scopePinnedFirst($query)
    {
        return $query->orderByRaw('CASE WHEN is_important = 1 AND (pin_until IS NULL OR pin_until >= ?) THEN 0 ELSE 1 END', [today()->toDateString()]);
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function registerMediaCollections(): void
    {
        // Downloadable attachment (PDF, etc.) — file-only, no conversions.
        $this->addMediaCollection('attachment')->singleFile();
    }
}
