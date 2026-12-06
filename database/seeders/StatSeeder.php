<?php

namespace Database\Seeders;

use App\Models\Stat;
use Illuminate\Database\Seeder;

/**
 * Seeds the default homepage statistics. Idempotent (matched by label) and
 * non-destructive — existing values edited in admin are preserved.
 */
class StatSeeder extends Seeder
{
    public function run(): void
    {
        $stats = [
            ['label' => 'Founded', 'value' => '2015', 'suffix' => null, 'icon' => 'flag', 'source' => null, 'animate' => false, 'sort_order' => 1],
            ['label' => 'Departments', 'value' => null, 'suffix' => null, 'icon' => 'building-library', 'source' => 'departments', 'animate' => true, 'sort_order' => 2],
            ['label' => 'Students', 'value' => '2000', 'suffix' => '+', 'icon' => 'user-group', 'source' => null, 'animate' => true, 'sort_order' => 3],
            ['label' => 'Faculty & Staff', 'value' => '50', 'suffix' => '+', 'icon' => 'academic-cap', 'source' => null, 'animate' => true, 'sort_order' => 4],
        ];

        foreach ($stats as $stat) {
            Stat::firstOrCreate(['label' => $stat['label']], $stat + ['is_active' => true]);
        }
    }
}
