<?php

namespace App\Models;

use App\Models\Concerns\RecordsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Feature extends Model
{
    use RecordsActivity;

    protected $guarded = ['id'];

    protected $casts = [
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    /** Active features for the homepage, ordered, cached. */
    public static function activeNav()
    {
        return Cache::rememberForever('features.active', fn () => static::query()
            ->where('is_active', true)
            ->orderBy('sort_order')->orderBy('id')
            ->get());
    }

    protected static function booted(): void
    {
        $flush = function (): void {
            Cache::forget('features.active');
        };
        static::saved($flush);
        static::deleted($flush);
    }
}
