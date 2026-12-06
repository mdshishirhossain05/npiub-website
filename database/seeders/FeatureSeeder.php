<?php

namespace Database\Seeders;

use App\Models\Feature;
use Illuminate\Database\Seeder;

/**
 * Seeds the default homepage "pillars". Idempotent (matched by title) and
 * non-destructive — existing rows edited in admin are preserved.
 */
class FeatureSeeder extends Seeder
{
    public function run(): void
    {
        $features = [
            ['title' => 'Rigorous Academics', 'description' => 'An industry-aligned curriculum taught by experienced educators and practitioners.', 'icon' => 'academic-cap', 'sort_order' => 1],
            ['title' => 'Modern Facilities', 'description' => 'Well-equipped laboratories, library and classrooms supporting hands-on, practical learning.', 'icon' => 'beaker', 'sort_order' => 2],
            ['title' => 'Values & Community', 'description' => 'Merit and need-based scholarships within a supportive, purpose-driven campus.', 'icon' => 'heart', 'sort_order' => 3],
        ];

        foreach ($features as $feature) {
            Feature::firstOrCreate(['title' => $feature['title']], $feature + ['is_active' => true]);
        }
    }
}
