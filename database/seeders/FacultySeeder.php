<?php

namespace Database\Seeders;

use App\Models\Department;
use App\Models\Faculty;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Organizes departments under academic faculties. Idempotent — safe to re-run.
 * Faculty assignment is keyword-based; it never overwrites a manual assignment.
 */
class FacultySeeder extends Seeder
{
    public function run(): void
    {
        $faculties = [
            ['name' => 'Faculty of Engineering', 'slug' => 'engineering', 'short_name' => 'Engineering', 'priority' => 1,
                'keywords' => ['comput', 'cse', 'electr', 'eee', 'food', 'engineer', 'technology']],
            ['name' => 'Faculty of Business Studies', 'slug' => 'business-studies', 'short_name' => 'Business', 'priority' => 2,
                'keywords' => ['business', 'bba', 'mba', 'administration', 'commerce', 'management', 'accounting']],
            ['name' => 'Faculty of Arts & Humanities', 'slug' => 'arts-humanities', 'short_name' => 'Arts', 'priority' => 3,
                'keywords' => ['english', 'arts', 'humanit', 'law', 'language', 'social']],
        ];

        $map = [];
        foreach ($faculties as $f) {
            $faculty = Faculty::updateOrCreate(
                ['slug' => $f['slug']],
                ['name' => $f['name'], 'short_name' => $f['short_name'], 'priority' => $f['priority'], 'is_active' => true]
            );
            $map[$faculty->id] = $f['keywords'];
        }

        // Assign each department without a faculty to the best keyword match.
        Department::whereNull('faculty_id')->get()->each(function (Department $dept) use ($map) {
            $name = Str::lower($dept->name.' '.$dept->short_name);
            foreach ($map as $facultyId => $keywords) {
                foreach ($keywords as $kw) {
                    if (str_contains($name, $kw)) {
                        $dept->update(['faculty_id' => $facultyId]);

                        return;
                    }
                }
            }
        });
    }
}
