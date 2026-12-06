<?php

use App\Models\Department;
use App\Models\Faculty;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * The institutional statistics counted up from zero when they scrolled into
 * view, and on the department pages the markup printed a literal 0 for the
 * script to overwrite.
 *
 * So a page whose JavaScript had not arrived — a slow connection, a blocked
 * bundle, a crawler, a reader who turns it off — reported that the department
 * had no students, no teachers and no laboratories. A fabricated zero is the
 * one thing a statistic must never be, and it was being served by default.
 *
 * The number is the fact. Animating it only makes a reader wait to read it.
 */
it('prints the figure rather than a zero for a script to replace', function () {
    $faculty = Faculty::create([
        'name' => 'Faculty of Engineering',
        'slug' => 'still-eng',
        'priority' => 1,
        'is_active' => true,
    ]);

    $department = Department::create([
        'name' => 'Computer Science & Engineering',
        'slug' => 'still-cse',
        'faculty_id' => $faculty->id,
        'is_active' => true,
        'extra_stats' => [
            ['value' => '1200', 'label' => 'Students', 'count' => true],
            ['value' => '38', 'label' => 'Teachers', 'count' => true],
        ],
    ]);

    $html = $this->get('/departments/'.$department->slug)->assertOk()->getContent();

    expect($html)->toContain('1,200')
        ->and($html)->toContain('38')
        // The zero that was served to anybody without the script.
        ->and($html)->not->toContain('>0</span>');
});

it('leaves a figure that is not a number exactly as it was written', function () {
    $faculty = Faculty::create([
        'name' => 'Faculty of Engineering',
        'slug' => 'still-eng-2',
        'priority' => 1,
        'is_active' => true,
    ]);

    $department = Department::create([
        'name' => 'Food Engineering',
        'slug' => 'still-food',
        'faculty_id' => $faculty->id,
        'is_active' => true,
        'extra_stats' => [
            ['value' => 'Since 2016', 'label' => 'Established', 'count' => true],
        ],
    ]);

    expect($this->get('/departments/'.$department->slug)->getContent())
        ->toContain('Since 2016');
});

it('has no counter left to animate, anywhere', function () {
    // Three templates carried one, and the script that drove them is gone
    // with them: 1.3kB of JavaScript whose only job was to delay a number.
    //
    // This named those three files by path, which made it a list to keep up
    // to date rather than the sweep its own name promises. It broke when
    // components/ui/stat.blade.php was deleted as unused — the file could no
    // longer contain a counter, and the test failed because it could no
    // longer be opened. It now asks every template and every script, so
    // deleting a file can only make it more true.
    $carriers = [];

    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator(resource_path(), FilesystemIterator::SKIP_DOTS)
    );

    foreach ($iterator as $file) {
        $name = $file->getFilename();

        if (! str_ends_with($name, '.blade.php') && ! str_ends_with($name, '.js')) {
            continue;
        }

        if (str_contains(file_get_contents($file->getPathname()), 'data-countup')) {
            $carriers[] = $name;
        }
    }

    expect($carriers)->toBe([]);

    // easeOutCubic is the count-up's own; the IntersectionObserver that is
    // still in the file belongs to the scroll reveal.
    expect(file_get_contents(resource_path('js/app.js')))
        ->not->toContain('easeOutCubic')
        ->not->toContain('performance.now()');
});
