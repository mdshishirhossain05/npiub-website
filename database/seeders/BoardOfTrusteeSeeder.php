<?php

namespace Database\Seeders;

use App\Models\Person;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Registers the Board of Trustees as structured People (type = trustee) so
 * they appear under the "Board of Trustees" tab in the People admin and the
 * Chairman can feed the homepage leadership section. Shares its roster with
 * the Board of Trustees page via LegacyContentSeeder::trustees(), so both stay
 * consistent. Idempotent (matched by slug) and additive — safe to re-run.
 */
class BoardOfTrusteeSeeder extends Seeder
{
    public function run(): void
    {
        foreach (LegacyContentSeeder::trustees() as $i => [$role, $name, $phone, $email]) {
            $position = trim(str_replace('(BOT)', '', $role));

            Person::firstOrCreate(
                ['slug' => Str::slug($name)],
                [
                    'name' => $name,
                    'type' => Person::TYPE_TRUSTEE,
                    'position' => $position,
                    'office_type' => 'Board of Trustees',
                    'contact' => $phone,
                    'email' => $email,
                    'priority' => $i + 1,
                    'is_active' => true,
                ]
            );
        }
    }
}
