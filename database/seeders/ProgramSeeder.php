<?php

namespace Database\Seeders;

use App\Models\Department;
use App\Models\Program;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Seeds the real degree programmes offered by each department. Idempotent
 * (matched by slug) and non-destructive — programmes edited in admin keep
 * their changes, and only the department link/order are kept in sync. Safe to
 * run against the staging copy; it never deletes anything.
 */
class ProgramSeeder extends Seeder
{
    public function run(): void
    {
        // department slug => [ [name, degree, level, duration, duration_years, credit_hours], ... ]
        $catalog = [
            'cse' => [
                ['Bachelor of Science in Computer Science & Engineering', 'B.Sc. in CSE', 'undergraduate', '4 years', 4.0, 150],
            ],
            'eee' => [
                ['Bachelor of Science in Electrical & Electronic Engineering', 'B.Sc. in EEE', 'undergraduate', '4 years', 4.0, 150],
            ],
            'food-engineering' => [
                ['Bachelor of Science in Food Engineering', 'B.Sc. in Food Engineering', 'undergraduate', '4 years', 4.0, 150],
            ],
            'business-administration' => [
                ['Bachelor of Business Administration (BBA)', 'BBA', 'undergraduate', '4 years', 4.0, 130],
                ['Master of Business Administration (MBA)', 'MBA', 'graduate', '2 years', 2.0, 60],
            ],
            'english' => [
                ['Bachelor of Arts in English', 'B.A. in English', 'undergraduate', '4 years', 4.0, 120],
            ],
        ];

        foreach ($catalog as $slug => $programmes) {
            $department = Department::where('slug', $slug)->first();

            if (! $department) {
                continue;
            }

            foreach ($programmes as $i => [$name, $degree, $level, $duration, $years, $credits]) {
                Program::firstOrCreate(
                    ['slug' => Str::slug($name)],
                    [
                        'name' => $name,
                        'department_id' => $department->id,
                        'level' => $level,
                        'degree' => $degree,
                        'duration' => $duration,
                        'duration_years' => $years,
                        'credit_hours' => $credits,
                        'priority' => $i + 1,
                        'is_active' => true,
                    ]
                );
            }
        }
    }
}
