<?php

use App\Models\Department;
use App\Models\Page;
use App\Models\Person;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

// An office has one head. Nothing enforced that, and the office page showed
// whichever of them sorted first by name — so appointing a real office holder
// where a placeholder already sat made the new person vanish silently.
//
// The second half of this file covers the breadcrumb, which sent every office
// holder to "Board of Trustees" (they shared one flag with trustees) and every
// officer without a department to a crumb reading "Profile".

function officePage(string $slug = 'office-registrar', string $title = 'Office of the Registrar'): Page
{
    return Page::create([
        'title' => $title,
        'slug' => $slug,
        'menu_group' => Page::GROUP_OFFICES,
        'is_published' => true,
    ]);
}

function personIn(Page $page, string $name, bool $head, string $type = Person::TYPE_OFFICER): Person
{
    return Person::create([
        'type' => $type,
        'name' => $name,
        'slug' => Str::slug($name),
        'position' => 'Registrar',
        'is_active' => true,
        'office_page_id' => $page->id,
        'is_office_head' => $head,
    ]);
}

it('stands the previous head down when a new one is appointed', function () {
    $page = officePage();
    $outgoing = personIn($page, 'Anisur Rahman', head: true);

    // Alphabetically later than the sitting head — under the old ordering this
    // is exactly the person who would have disappeared.
    $incoming = personIn($page, 'Zahid Hasan', head: true, type: Person::TYPE_LEADERSHIP);

    expect($page->fresh()->headPerson->id)->toBe($incoming->id)
        ->and($outgoing->fresh()->is_office_head)->toBeFalse();

    // Nobody is dropped from the page — the outgoing head becomes office staff.
    expect($page->fresh()->staffPeople()->pluck('id'))->toContain($outgoing->id);
});

it('shows a newly appointed office holder on the office page', function () {
    $page = officePage();
    personIn($page, 'Anisur Rahman', head: true);
    personIn($page, 'Zahid Hasan', head: true, type: Person::TYPE_LEADERSHIP);

    $this->get('/'.$page->slug)
        ->assertOk()
        ->assertSee('Zahid Hasan')
        ->assertSee('Anisur Rahman');
});

it('leaves other offices alone when a head is appointed', function () {
    $registrar = officePage();
    $library = officePage('library', 'Library');

    $librarian = personIn($library, 'Shirin Sultana', head: true);
    personIn($registrar, 'Zahid Hasan', head: true);

    expect($librarian->fresh()->is_office_head)->toBeTrue()
        ->and($library->fresh()->headPerson->id)->toBe($librarian->id);
});

it('sends each profile breadcrumb to where that person belongs', function () {
    $page = officePage();
    $holder = personIn($page, 'Zahid Hasan', head: true, type: Person::TYPE_LEADERSHIP);

    $this->get($holder->profileUrl())
        ->assertOk()
        ->assertSee('Office of the Registrar')
        ->assertDontSee('Board of Trustees')
        ->assertDontSee('>Profile<', false);

    $trustee = Person::create([
        'type' => Person::TYPE_TRUSTEE, 'name' => 'Shamsur Rahman', 'slug' => 'shamsur-rahman',
        'position' => 'Chairman', 'is_active' => true,
    ]);
    $this->get($trustee->profileUrl())->assertOk()->assertSee('Board of Trustees');

    $department = Department::create(['name' => 'Computer Science', 'slug' => 'cse', 'is_active' => true]);
    $lecturer = Person::create([
        'type' => Person::TYPE_FACULTY, 'name' => 'Kamrul Hasan', 'slug' => 'kamrul-hasan',
        'position' => 'Lecturer', 'is_active' => true, 'department_id' => $department->id,
    ]);
    $this->get($lecturer->profileUrl())
        ->assertOk()
        ->assertSee('Computer Science')
        ->assertDontSee('Board of Trustees');
});
