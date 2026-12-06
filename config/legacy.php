<?php

return [

    /*
    | The legacy database stored "department" as a free-text string (default
    | "all"). These canonical departments are seeded first; legacy strings are
    | then matched against the slug or any alias to resolve a department_id.
    | Strings that match nothing are created as new departments on the fly so
    | no data is silently dropped. "all" / empty resolves to NULL (site-wide).
    */
    'departments' => [
        [
            'name' => 'Computer Science & Engineering',
            'slug' => 'cse',
            'short_name' => 'CSE',
            'aliases' => ['cse', 'computer science', 'computer science & engineering', 'computer science and engineering'],
        ],
        [
            'name' => 'Electrical & Electronic Engineering',
            'slug' => 'eee',
            'short_name' => 'EEE',
            'aliases' => ['eee', 'electrical', 'electrical & electronic engineering', 'electrical and electronic engineering'],
        ],
        [
            'name' => 'Food Engineering',
            'slug' => 'food-engineering',
            'short_name' => 'FE',
            'aliases' => ['food', 'food engineering', 'food-engineering', 'food_eng', 'food eng'],
        ],
        [
            // BBA and MBA are PROGRAMMES offered by this department, not
            // departments in their own right — legacy 'bba'/'mba' map here.
            'name' => 'Business Administration',
            'slug' => 'business-administration',
            'short_name' => 'BA',
            'aliases' => ['business administration', 'business', 'bba', 'mba', 'department of business administration'],
        ],
        [
            'name' => 'English',
            'slug' => 'english',
            'short_name' => 'ENG',
            'aliases' => ['english', 'department of english'],
        ],
    ],

    // Legacy "department" values that mean "not department specific" → NULL.
    // Includes non-department page/menu labels ("home") that must never
    // become departments of their own.
    'site_wide_values' => ['all', '', 'none', 'n/a', 'na', 'home', 'homepage', 'main', 'general', 'default'],

    /*
    | Map the legacy users.role string onto spatie roles created by the
    | importer. Unknown roles fall back to 'editor'.
    */
    'role_map' => [
        'admin' => 'super_admin',
        'super_admin' => 'super_admin',
        'editor' => 'editor',
        'user' => 'editor',
        'department' => 'department_admin',
        'department_admin' => 'department_admin',
    ],

    'roles' => ['super_admin', 'editor', 'department_admin'],

    /*
    | Base directory the legacy image/file paths are relative to (the old
    | Laravel app's storage/app/public). Used by `php artisan legacy:media`.
    */
    'media_path' => env('LEGACY_MEDIA_PATH'),
];
