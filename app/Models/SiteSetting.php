<?php

namespace App\Models;

use App\Models\Concerns\RecordsActivity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class SiteSetting extends Model
{
    use HasFactory;
    use RecordsActivity;

    protected $guarded = ['id'];

    /**
     * What the site says when a setting has not been filled in.
     *
     * These used to be written at each place the value was shown, and they had
     * drifted apart: the contact page offered "+880 1XXX-XXXXXX" while the
     * admissions page and the automatic emails gave the real number, and the
     * address appeared three different ways — "East Basta, Singair, Manikganj"
     * in the footer, "Dhaka, Bangladesh" on the contact page, and plain
     * "Bangladesh" in the search-engine markup. One fact, one fallback.
     *
     * A placeholder that looks like a real phone number is the worst of them:
     * it does not read as unfinished, it reads as the university's number.
     *
     * @var array<string, array<string, string>>
     */
    public const DEFAULTS = [
        'contact' => [
            'phone' => '01969-992015',
            'phone_alt' => '01703-444111',
            'email' => 'info@npiub.edu.bd',
            'address' => '495 East Basta, Singair, Manikganj, Dhaka, Bangladesh',
            'hours' => 'Saturday – Thursday, 9:00 AM – 5:00 PM',
        ],
    ];

    /**
     * Fetch a setting value by "group.key" with a cached lookup.
     *
     * With no default given, a known fallback is used, so the same fact reads
     * the same way everywhere it appears. Pass a default explicitly — null
     * included — to override that.
     */
    public static function get(string $group, string $key, mixed $default = null, bool $useFallback = true): mixed
    {
        $settings = Cache::rememberForever('site_settings', function () {
            return static::all()->groupBy('group')->map(
                fn ($items) => $items->pluck('value', 'key')
            );
        });

        if ($default === null && $useFallback) {
            $default = self::DEFAULTS[$group][$key] ?? null;
        }

        return data_get($settings, "{$group}.{$key}", $default);
    }

    protected static function booted(): void
    {
        $flush = function (): void {
            Cache::forget('site_settings');
        };
        static::saved($flush);
        static::deleted($flush);
    }
}
