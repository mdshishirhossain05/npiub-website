<?php

namespace App\Models;

use App\Models\Concerns\RecordsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Stat extends Model
{
    use RecordsActivity;

    protected $guarded = ['id'];

    protected $casts = [
        'animate' => 'boolean',
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    /** @return array<string, string> Live-count sources selectable in admin. */
    public static function sources(): array
    {
        return [
            'departments' => 'Departments (live count)',
            'faculty' => 'Faculty members (live count)',
            'programmes' => 'Programmes (live count)',
            'alumni' => 'Alumni (live count)',
        ];
    }

    /** The figure to display: a live DB count when a source is set, else the manual value. */
    public function resolvedValue(): int|string
    {
        return match ($this->source) {
            'departments' => Department::where('is_active', true)->count(),
            'faculty' => Person::where('type', Person::TYPE_FACULTY)->where('is_active', true)->count(),
            'programmes' => Program::where('is_active', true)->count(),
            'alumni' => Alumnus::where('is_active', true)->count(),
            default => $this->value ?? 0,
        };
    }

    /** Active stats for the homepage, ordered, cached. */
    public static function activeNav()
    {
        return Cache::rememberForever('stats.active', fn () => static::query()
            ->where('is_active', true)
            ->orderBy('sort_order')->orderBy('id')
            ->get());
    }

    protected static function booted(): void
    {
        $flush = function (): void {
            Cache::forget('stats.active');
        };
        static::saved($flush);
        static::deleted($flush);
    }
}
