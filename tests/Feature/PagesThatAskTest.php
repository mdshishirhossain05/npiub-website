<?php

use App\Models\Department;
use App\Models\Faculty;
use App\Models\Program;
use App\Models\SiteSetting;
use App\Support\Dial;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * The two pages that exist to get somebody to do something.
 *
 * Admissions listed every programme and never said when applications close,
 * though the date is in the record. And the phone number sat on the contact
 * page, the admissions card and the footer as plain text, so on a phone — the
 * device most people read a university site on — the number had to be copied
 * out by hand before it could be dialled.
 */
/** The settings table has no setter; this is how the other tests write one. */
function setting(string $group, string $key, string $value): void
{
    SiteSetting::updateOrCreate(
        ['group' => $group, 'key' => $key],
        ['value' => $value, 'type' => 'string'],
    );
}

function applicant(array $attributes = []): Program
{
    $faculty = Faculty::create([
        'name' => 'Faculty of Business Studies',
        'slug' => 'asks-business',
        'priority' => 1,
        'is_active' => true,
    ]);

    $department = Department::create([
        'name' => 'Business Administration',
        'slug' => 'asks-bba',
        'faculty_id' => $faculty->id,
        'is_active' => true,
    ]);

    return Program::create(array_merge([
        'name' => 'Bachelor of Business Administration (BBA)',
        'slug' => 'asks-bba-programme',
        'department_id' => $department->id,
        'level' => Program::LEVEL_UNDERGRADUATE,
        'degree' => 'BBA',
        'duration' => '4 years',
        'is_active' => true,
    ], $attributes));
}

it('shows the deadline through the closing day and removes it the following day', function () {
    $this->travelTo(today()->setDate(2026, 8, 31));
    applicant([
        'is_admission_open' => true,
        'application_deadline' => '2026-08-31',
    ]);

    expect($this->get('/admissions')->assertOk()->getContent())
        ->toContain('Apply by 31 Aug 2026');

    $this->travel(1)->days();
    expect($this->get('/admissions')->assertOk()->getContent())
        ->not->toContain('Apply by 31 Aug 2026', '>Open</span>');
});

it('says nothing about a date it has not been given', function () {
    applicant(['is_admission_open' => true]);

    expect($this->get('/admissions')->getContent())->not->toContain('Apply by');
});

it('does not advertise a deadline for something that is not open', function () {
    // A date on a closed programme reads as an invitation to apply late.
    applicant([
        'is_admission_open' => false,
        'application_deadline' => '2026-08-31',
    ]);

    expect($this->get('/admissions')->getContent())->not->toContain('Apply by');
});

it('lets somebody tap the number instead of copying it out', function () {
    setting('contact', 'phone', '+880 1700-000000');
    setting('contact', 'email', 'info@npiub.edu.bd');

    foreach (['/contact', '/admissions'] as $url) {
        expect($this->get($url)->assertOk()->getContent())
            ->toContain('href="tel:+8801700000000"')
            ->toContain('href="mailto:info@npiub.edu.bd"');
    }
});

it('takes the first number out of a field holding several', function () {
    // The field is free text and the university types into it what it likes.
    expect(Dial::tel('+880 1700-000000'))->toBe('tel:+8801700000000')
        ->and(Dial::tel('01700-000000 / 01800-000000'))->toBe('tel:01700000000')
        ->and(Dial::tel('+880 1700 000 000, +880 1800 000 000'))->toBe('tel:+8801700000000')
        ->and(Dial::tel('01700-000000 or 01800-000000'))->toBe('tel:01700000000');
});

it('does not dial the note somebody wrote beside the number', function () {
    // "(24/7)" holds a slash, so splitting on the slash before removing the
    // brackets leaves "01700-000000 (24" and dials the 24 as well.
    expect(Dial::tel('01700-000000 (24/7)'))->toBe('tel:01700000000')
        ->and(Dial::tel('(Hotline) 01700-000000'))->toBe('tel:01700000000');
});

it('leaves alone a field that holds no number at all', function () {
    expect(Dial::tel('N/A'))->toBeNull()
        ->and(Dial::tel(''))->toBeNull()
        ->and(Dial::tel(null))->toBeNull()
        // An extension or a typo, not a number somebody can ring.
        ->and(Dial::tel('123'))->toBeNull();
});

it('only makes a link of something that is actually an address', function () {
    expect(Dial::mailto('info@npiub.edu.bd'))->toBe('mailto:info@npiub.edu.bd')
        ->and(Dial::mailto('info@npiub.edu.bd, admission@npiub.edu.bd'))->toBe('mailto:info@npiub.edu.bd')
        ->and(Dial::mailto('write to us'))->toBeNull()
        ->and(Dial::mailto(null))->toBeNull();
});

it('prints the number plainly when there is nothing to dial', function () {
    // The page must still show whatever the university typed, link or no.
    setting('contact', 'phone', 'Ask at the gate');

    $html = $this->get('/contact')->assertOk()->getContent();

    expect($html)->toContain('Ask at the gate')
        ->and($html)->not->toContain('href="tel:');
});

it('builds a wa.me link out of a number typed the way people type it', function () {
    // WhatsApp wants the full international form with no plus and no leading
    // zero. A number typed without a country code cannot be linked any other
    // way, and the panel's field sits among Bangladeshi numbers.
    expect(Dial::whatsapp('01700-000000'))->toBe('https://wa.me/8801700000000')
        ->and(Dial::whatsapp('+880 1700-000000'))->toBe('https://wa.me/8801700000000')
        ->and(Dial::whatsapp('00880 1700 000000'))->toBe('https://wa.me/8801700000000')
        ->and(Dial::whatsapp('8801700000000'))->toBe('https://wa.me/8801700000000')
        ->and(Dial::whatsapp('N/A'))->toBeNull()
        ->and(Dial::whatsapp(null))->toBeNull();
});
