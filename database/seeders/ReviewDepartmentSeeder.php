<?php

namespace Database\Seeders;

use App\Models\Department;
use Illuminate\Database\Seeder;

class ReviewDepartmentSeeder extends Seeder
{
    public function run(): void
    {
        foreach (config('legacy.departments') as $department) {
            Department::firstOrCreate(['slug' => $department['slug']], [
                'name' => $department['name'],
                'short_name' => $department['short_name'],
                'is_active' => true,
            ]);
        }
    }
}
