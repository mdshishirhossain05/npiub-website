<?php

use App\Filament\Support\MoveToList;
use App\Models\Department;
use App\Models\Page;
use App\Models\Person;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

// Which list a person appears in is their type, and the type is settled by the
// resource they were created under. Correcting a mistake used to mean deleting
// them and typing everything in again. What matters here is that a move keeps
// the person whole and drops only what genuinely cannot follow them.

function officerInAnOffice(): Person
{
    $office = Page::create([
        'title' => 'Office of the Registrar',
        'slug' => 'office-registrar',
        'menu_group' => Page::GROUP_OFFICES,
        'content' => '<p>The office.</p>',
        'is_published' => true,
    ]);

    $department = Department::create(['name' => 'Registrar Office', 'slug' => 'registrar-office', 'is_active' => true]);

    return Person::create([
        'type' => Person::TYPE_OFFICER,
        'name' => 'Md. Mosharraf Hossain',
        'slug' => 'mosharraf-hossain',
        'position' => 'Registrar',
        'is_active' => true,
        'department_id' => $department->id,
        'office_page_id' => $office->id,
        'is_office_head' => true,
        'biography' => 'Twenty years in university administration.',
        'education' => [['degree' => 'MBA', 'institution' => 'University of Dhaka', 'year' => '2004']],
    ]);
}

it('keeps everything about the person that the new list can hold', function () {
    $person = officerInAnOffice();

    $person->moveToList(Person::TYPE_LEADERSHIP);
    $person->refresh();

    expect($person->type)->toBe(Person::TYPE_LEADERSHIP)
        ->and($person->name)->toBe('Md. Mosharraf Hossain')
        ->and($person->biography)->toContain('Twenty years')
        ->and($person->education)->toHaveCount(1)
        // The university's leadership hold offices, so the office comes too.
        ->and($person->office_page_id)->not->toBeNull()
        ->and($person->is_office_head)->toBeTrue();
});

it('clears the office and department when moving somebody to the trustees', function () {
    $person = officerInAnOffice();

    $person->moveToList(Person::TYPE_TRUSTEE);
    $person->refresh();

    // A trustee still holding the Registrar's office would be invisible in the
    // admin panel and plain to see on the website.
    expect($person->type)->toBe(Person::TYPE_TRUSTEE)
        ->and($person->office_page_id)->toBeNull()
        ->and($person->is_office_head)->toBeFalse()
        ->and($person->department_id)->toBeNull()
        ->and($person->biography)->toContain('Twenty years');
});

it('clears the office but keeps the department when moving somebody to the faculty', function () {
    $person = officerInAnOffice();

    $person->moveToList(Person::TYPE_FACULTY);
    $person->refresh();

    expect($person->type)->toBe(Person::TYPE_FACULTY)
        ->and($person->office_page_id)->toBeNull()
        ->and($person->is_office_head)->toBeFalse()
        ->and($person->department_id)->not->toBeNull();
});

it('sends the person to the address their new list uses', function () {
    $person = officerInAnOffice();

    expect($person->profileUrl())->toContain('/officers/');

    $person->moveToList(Person::TYPE_LEADERSHIP);

    expect($person->profileUrl())->toContain('/offices/');
});

it('offers every list except the one the person is already in', function () {
    $labels = collect(MoveToList::make(Person::TYPE_OFFICER)->getActions())
        ->map(fn ($action) => $action->getLabel())
        ->values()
        ->all();

    // Counted, not just checked for the ones named: a list added to the panel
    // and forgotten here is a list nobody can move anybody into, and the count
    // is what notices. It noticed the Syndicate.
    expect($labels)->toHaveCount(6)
        ->and($labels)->toContain('Faculty Members', 'University Leadership', 'Advisers', 'Board of Trustees', 'Syndicate', 'Academic Council')
        ->and($labels)->not->toContain('Officers & Staff');
});
