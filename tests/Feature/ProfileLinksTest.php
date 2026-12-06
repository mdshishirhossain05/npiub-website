<?php

use App\Models\Person;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;

uses(RefreshDatabase::class);

/**
 * Where a person's profile lives depends on what kind of person they are, and
 * Person::profileUrl() is the one place that knows. Seven views were building
 * the address by hand instead, each guessing a fixed prefix — and one of them
 * guessed "/faculty/", which is not a route at all, so the adviser's own card
 * linked to a 404.
 */
it('never builds a profile address by hand', function () {
    $offenders = collect(File::allFiles(resource_path('views')))
        ->filter(fn ($f) => str_ends_with($f->getFilename(), '.blade.php'))
        ->filter(fn ($f) => preg_match(
            "#url\('/(faculty|faculties|offices|officers)/'#",
            (string) file_get_contents($f->getPathname()),
        ))
        ->map(fn ($f) => $f->getRelativePathname())
        ->values()
        ->all();

    expect($offenders)->toBe([]);
});

it('sends each kind of person to an address that exists', function () {
    $people = [
        Person::TYPE_FACULTY => Person::create(['name' => 'A Teacher', 'slug' => 'a-teacher', 'type' => Person::TYPE_FACULTY, 'position' => 'Professor', 'is_active' => true]),
        Person::TYPE_OFFICER => Person::create(['name' => 'An Officer', 'slug' => 'an-officer', 'type' => Person::TYPE_OFFICER, 'position' => 'Registrar', 'is_active' => true]),
        Person::TYPE_LEADERSHIP => Person::create(['name' => 'A Leader', 'slug' => 'a-leader', 'type' => Person::TYPE_LEADERSHIP, 'position' => 'Vice-Chancellor', 'is_active' => true]),
        Person::TYPE_TRUSTEE => Person::create(['name' => 'A Trustee', 'slug' => 'a-trustee', 'type' => Person::TYPE_TRUSTEE, 'position' => 'Member', 'is_active' => true]),
    ];

    foreach ($people as $type => $person) {
        $this->get($person->profileUrl())->assertOk();
    }
});
