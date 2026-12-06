<?php

use App\Models\Department;
use App\Support\CategoryLabel;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

// The filter dropdowns ran Str::title() over whatever the old site had stored,
// so a university offered its visitors a choice between "Cse", "Eee" and
// "Food-eng". Those are keys, not names, and a key on display is a sign that
// nobody looked at the page.

it('gives a department its full name rather than its key', function () {
    Department::create([
        'name' => 'Computer Science & Engineering', 'slug' => 'cse',
        'short_name' => 'CSE', 'is_active' => true,
    ]);

    expect(CategoryLabel::for('cse'))->toBe('Computer Science & Engineering')
        ->and(CategoryLabel::for('CSE'))->toBe('Computer Science & Engineering');
});

it('knows a department by the key the old site carried over', function () {
    Department::create([
        'name' => 'Food Engineering', 'slug' => 'food-engineering',
        'legacy_key' => 'food-eng', 'is_active' => true,
    ]);

    expect(CategoryLabel::for('food-eng'))->toBe('Food Engineering');
});

it('spaces out a value that names no department', function () {
    // Str::title() produced "Food-Eng"; the dash is a separator, not a letter.
    expect(CategoryLabel::for('food-eng'))->toBe('Food Engineering')
        ->and(CategoryLabel::for('exam_routine'))->toBe('Exam Routine')
        ->and(CategoryLabel::for('admission notice'))->toBe('Admission Notice');
});

it('leaves an abbreviation in its own case', function () {
    // "Ugc" and "Iqac" read as though nobody checked.
    expect(CategoryLabel::for('ugc'))->toBe('UGC')
        ->and(CategoryLabel::for('iqac'))->toBe('IQAC')
        ->and(CategoryLabel::for('bba'))->toBe('BBA');
});

it('keeps a name that was already written properly', function () {
    expect(CategoryLabel::for('Convocation'))->toBe('Convocation')
        ->and(CategoryLabel::for('Academic Calendar'))->toBe('Academic Calendar');
});

it('keys the options by the stored value, so filtering still matches', function () {
    Department::create(['name' => 'English', 'slug' => 'english', 'is_active' => true]);

    $options = CategoryLabel::map(['english', 'exam_routine']);

    expect($options)->toBe([
        'english' => 'English',
        'exam_routine' => 'Exam Routine',
    ]);
});

it('drops empty values instead of offering a blank choice', function () {
    expect(CategoryLabel::map(['notice', '', '   ', null]))->toBe(['notice' => 'Notice']);
});

it('follows a department that gets renamed', function () {
    $department = Department::create([
        'name' => 'Business Administration', 'slug' => 'bba', 'is_active' => true,
    ]);

    expect(CategoryLabel::for('bba'))->toBe('Business Administration');

    $department->update(['name' => 'School of Business']);

    // The lookup is cached; a rename has to clear it or the site keeps
    // showing the old name in every filter.
    expect(CategoryLabel::for('bba'))->toBe('School of Business');
});

it('leaves a value already written in capitals exactly as it is', function () {
    // Str::headline() reads a single word as camelCase and hands back "U G C",
    // so an abbreviation stored in its own case has to be recognised first.
    expect(CategoryLabel::for('UGC'))->toBe('UGC')
        ->and(CategoryLabel::for('NPIUB'))->toBe('NPIUB')
        ->and(CategoryLabel::for('MOU'))->toBe('MOU');
});

it('recovers an abbreviation that sits inside a longer phrase', function () {
    expect(CategoryLabel::for('UGC notice'))->toBe('UGC Notice')
        ->and(CategoryLabel::for('iqac report'))->toBe('IQAC Report');
});
