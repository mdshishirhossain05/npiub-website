<?php

use App\Models\Department;
use App\Models\Page;
use App\Models\Person;
use App\Support\OfficeRank;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

// The administration page used to be one flat grid of everyone with the type
// "officer", so a registrar stood beside a departmental lab officer as though
// they were peers — the one screen that undid the structure the rest of the
// site already has. It is now grouped by the office or department each person
// belongs to, in the order the client set on the office pages.

function adminOffice(string $slug, string $title, int $order): Page
{
    return Page::create([
        'title' => $title,
        'slug' => $slug,
        'menu_group' => Page::GROUP_OFFICES,
        'is_published' => true,
        'sort_order' => $order,
    ]);
}

function officerNamed(string $name, string $position, array $attributes = []): Person
{
    return Person::create(array_merge([
        'type' => Person::TYPE_OFFICER,
        'name' => $name,
        'slug' => Str::slug($name),
        'position' => $position,
        'is_active' => true,
    ], $attributes));
}

it('redirects the old staff address to the administration page', function () {
    $this->get('/faculty/staff')->assertRedirect('/administration');
});

it('shows the head and the staff of an office, each card naming it', function () {
    $registrar = adminOffice('office-registrar', 'Office of the Registrar', 4);
    officerNamed('Anisur Rahman', 'Registrar', ['office_page_id' => $registrar->id, 'is_office_head' => true]);
    officerNamed('Jahangir Alam', 'Assistant Registrar', ['office_page_id' => $registrar->id]);

    $this->get('/administration')
        ->assertOk()
        ->assertSee('Office of the Registrar')
        ->assertSee('Anisur Rahman')
        ->assertSee('Jahangir Alam')
        // The head is in the band at the top, named by the office they head;
        // the office's own section below holds the people who serve in it.
        ->assertSee('Office Holders')
        ->assertSee('staff-eyebrow">Office of the Registrar', escape: false);
});

it('orders people by rank, not by which office they are in', function () {
    // The office used to decide everything: its order is the university's own,
    // so everybody in the first office stood above the heads of every office
    // below it. The page has two lists now and both run by rank.
    $vc = adminOffice('office-vice-chancellor', 'Office of the Vice-Chancellor', 1);
    $iqac = adminOffice('office-iqac', 'IQAC', 11);

    officerNamed('A Vice Chancellor', 'Vice Chancellor', [
        'type' => Person::TYPE_LEADERSHIP, 'office_page_id' => $vc->id, 'is_office_head' => true,
    ]);
    officerNamed('A Director', 'Director', ['office_page_id' => $iqac->id, 'is_office_head' => true]);

    // The junior of the senior office, and the senior of the junior one.
    officerNamed('A Secretary', 'PS', ['office_page_id' => $vc->id]);
    officerNamed('An Additional Director', 'Additional Director', ['office_page_id' => $iqac->id]);

    $html = $this->get('/administration')->assertOk()->getContent();

    preg_match_all('/<h2 class="dirgrp-title">(.*?)<\/h2>/s', $html, $matches);

    // Read out of the HTML, where the ampersand is escaped — which is the
    // point of reading the headings themselves rather than trusting a string.
    expect(array_map(trim(...), $matches[1]))->toBe(['Office Holders', 'Officers &amp; Staff']);

    // The Additional Director of the eleventh office now stands above the
    // Personal Secretary of the first, which is the whole point.
    expect(strpos($html, 'An Additional Director'))->toBeLessThan(strpos($html, 'A Secretary'));

    // And the holders run by rank too, not by the order the offices sit in.
    expect(strpos($html, 'A Vice Chancellor'))->toBeLessThan(strpos($html, 'A Director'));
});

it('keeps departmental officers apart from the central offices', function () {
    $registrar = adminOffice('office-registrar', 'Office of the Registrar', 4);
    officerNamed('Anisur Rahman', 'Registrar', ['office_page_id' => $registrar->id, 'is_office_head' => true]);

    $cse = Department::create(['name' => 'Computer Science', 'slug' => 'cse', 'is_active' => true]);
    officerNamed('Rashedul Islam', 'Technical Officer', ['department_id' => $cse->id]);

    $this->get('/administration')
        ->assertOk()
        ->assertSee('Departmental Officers')
        ->assertSee('Computer Science')
        ->assertSee('Rashedul Islam');
});

it('narrows to a single office or department', function () {
    $registrar = adminOffice('office-registrar', 'Office of the Registrar', 4);
    officerNamed('Anisur Rahman', 'Registrar', ['office_page_id' => $registrar->id, 'is_office_head' => true]);

    $cse = Department::create(['name' => 'Computer Science', 'slug' => 'cse', 'is_active' => true]);
    officerNamed('Rashedul Islam', 'Technical Officer', ['department_id' => $cse->id]);

    $this->get('/administration?in=office%3Aoffice-registrar')
        ->assertOk()
        ->assertSee('Anisur Rahman')
        ->assertDontSee('Rashedul Islam');

    $this->get('/administration?in=dept%3Acse')
        ->assertOk()
        ->assertSee('Rashedul Islam')
        ->assertDontSee('Anisur Rahman');
});

it('still shows an officer attached to neither an office nor a department', function () {
    // Otherwise adding someone and forgetting to pick their office would lose
    // them from the site entirely.
    officerNamed('Unplaced Officer', 'Officer');

    $this->get('/administration')
        ->assertOk()
        ->assertSee('Other Officers')
        ->assertSee('Unplaced Officer');
});

it('puts every office holder above every assistant', function () {
    // Grouped by office alone, a junior person in a senior office stood above
    // the heads of every office below it: the Vice-Chancellor's PS came before
    // the Treasurer and the Registrar, and an Office Assistant in Examinations
    // before the Librarian. The grouping was right; the page is read downwards
    // whatever its headings say, so it read as a ranking and got it backwards.
    $vc = adminOffice('office-vc', 'Office of the Vice-Chancellor', 1);
    $library = adminOffice('office-library', 'Library', 9);

    officerNamed('Professor Forhad Hossain', 'Vice-Chancellor', ['office_page_id' => $vc->id, 'is_office_head' => true]);
    officerNamed('Zahid Hasan', 'PS', ['office_page_id' => $vc->id]);
    officerNamed('Anwar Hossion', 'Additional Librarian', ['office_page_id' => $library->id, 'is_office_head' => true]);

    $html = $this->get('/administration')->assertOk()->getContent();

    // The head of the ninth office now stands above the assistant in the first.
    expect(strpos($html, 'Anwar Hossion'))->toBeLessThan(strpos($html, 'Zahid Hasan'));

    // And the holders keep the order the offices run, which is not alphabetical.
    expect(strpos($html, 'Professor Forhad Hossain'))->toBeLessThan(strpos($html, 'Anwar Hossion'));
});

it('names the office on the holder card rather than saying Office Holder nine times', function () {
    // In the band at the top, which office somebody heads is the useful half.
    $registrar = adminOffice('office-reg-band', 'Office of the Registrar', 4);
    officerNamed('Mosharraf Hossain', 'Registrar', ['office_page_id' => $registrar->id, 'is_office_head' => true]);

    $html = $this->get('/administration')->assertOk()->getContent();

    expect($html)->toContain('staff-eyebrow">Office of the Registrar')
        ->and($html)->toContain('Office Holders');
});

it('leaves out an office whose only entry is its head', function () {
    // It has nothing left to show once the head is in the band above, and an
    // empty section with a heading reads as a page that failed to load.
    $treasury = adminOffice('office-treasury', 'Office of the Treasurer', 3);
    officerNamed('Mir Mahfuzul Haque', 'Treasurer', ['office_page_id' => $treasury->id, 'is_office_head' => true]);

    $html = $this->get('/administration')->assertOk()->getContent();

    // Counted in the markup that matters, not across the whole page: the
    // "Show" filter lists every office that has anybody in it, so a bare
    // substring count finds the dropdown as well and proves nothing.
    expect(substr_count($html, 'staff-eyebrow">Office of the Treasurer'))->toBe(1)
        ->and(substr_count($html, 'dirgrp-title">Office of the Treasurer'))->toBe(0)
        ->and(substr_count($html, 'Mir Mahfuzul Haque'))->toBe(1);
});

it('names the office on the card of everybody who serves in it', function () {
    $exams = adminOffice('office-exams', 'Office of the Controller of Examinations', 5);

    officerNamed('Controller Sahib', 'Controller of Examinations', ['office_page_id' => $exams->id, 'is_office_head' => true]);
    officerNamed('Asad Mia', 'Office Assistant', ['office_page_id' => $exams->id]);

    $html = $this->get('/administration')->assertOk()->getContent();

    expect($html)->toContain('Asad Mia')
        // Named on both cards — the head's in the band, the assistant's in the
        // list below — and nowhere as a heading, because the office no longer
        // heads a section of its own.
        ->and(substr_count($html, 'staff-eyebrow">Office of the Controller of Examinations'))->toBe(2)
        ->and(substr_count($html, 'dirgrp-title">Office of the Controller of Examinations'))->toBe(0)
        ->and(substr_count($html, 'Controller Sahib'))->toBe(1)
        ->and(strpos($html, 'Controller Sahib'))->toBeLessThan(strpos($html, 'Asad Mia'));
});

it('reads a rank out of what the post is called', function () {
    // Two parts to a title: the post, and the word in front of it. "Assistant
    // Director" is a director three steps down, not an assistant — which is
    // why the post is matched first and the step only moves it.
    $rank = fn (string $title) => OfficeRank::of($title);

    expect($rank('Vice Chancellor'))->toBeLessThan($rank('Treasurer'));
    expect($rank('Treasurer'))->toBeLessThan($rank('Registrar'));
    expect($rank('Registrar'))->toBeLessThan($rank('Controller of Examinations'));
    expect($rank('Controller of Examinations'))->toBeLessThan($rank('Director'));
    expect($rank('Director'))->toBeLessThan($rank('Additional Director'));
    expect($rank('Additional Director'))->toBeLessThan($rank('Deputy Director (F&A)'));
    expect($rank('Deputy Director (F&A)'))->toBeLessThan($rank('Assistant Director and Member Secretary'));
    expect($rank('Head, ICT Cell'))->toBeLessThan($rank('Admission Officer'));
    expect($rank('Admission Officer'))->toBeLessThan($rank('Office Assistant'));

    // "PS" is how this university writes Personal Secretary, and no word in it
    // would place it.
    expect($rank('PS'))->toBe($rank('Member Secretary'));

    // A title the ladder does not know goes after everything it does, rather
    // than silently to the top.
    expect($rank('Coordinator'))->toBe(OfficeRank::UNRANKED)
        ->and($rank('Coordinator'))->toBeGreaterThan($rank('Office Assistant'));
});

it('orders the page by a number on the person, not by a row in one table', function () {
    // The handle used to be the drag on the People table, and it could never
    // have worked: the administration is split across two screens —
    // University Leadership holds the Vice-Chancellor, Officers & Staff holds
    // the assistants — and dragging within either cannot say which of the two
    // outranks the other. That is why the Director of the IQAC sat above the
    // Vice-Chancellor on the live page.
    $vc = adminOffice('office-vc-num', 'Office of the Vice-Chancellor', 1);
    $iqac = adminOffice('office-iqac-num', 'IQAC', 11);

    $chancellor = officerNamed('The Vice Chancellor', 'Vice Chancellor', [
        'type' => Person::TYPE_LEADERSHIP, 'office_page_id' => $vc->id, 'is_office_head' => true,
    ]);
    $director = officerNamed('The IQAC Director', 'Director', [
        'office_page_id' => $iqac->id, 'is_office_head' => true,
    ]);

    // Whatever `priority` happens to hold — and on the live site it held
    // values that only ever meant something inside one office.
    $director->forceFill(['priority' => 1])->save();
    $chancellor->forceFill(['priority' => 99])->save();

    $html = $this->get('/administration')->assertOk()->getContent();

    expect(strpos($html, 'The Vice Chancellor'))->toBeLessThan(strpos($html, 'The IQAC Director'));
});

it('takes the job title when nobody has set a number', function () {
    $person = officerNamed('Nobody Set This', 'Additional Director');

    expect($person->rank_override)->toBeNull()
        ->and($person->rank())->toBe(OfficeRank::of('Additional Director'));
});

it('lets one number move somebody the ladder put in the wrong place', function () {
    // The handful the university reads differently — a Deputy Controller
    // against a Director, say. One number on one person, and nobody else
    // moves.
    $office = adminOffice('office-override', 'Office of the Registrar', 4);

    $director = officerNamed('A Director', 'Director', ['office_page_id' => $office->id]);
    $deputy = officerNamed('A Deputy Controller', 'Deputy Controller of Examinations', ['office_page_id' => $office->id]);

    // By the ladder the Deputy Controller stands higher.
    expect(strpos($this->get('/administration')->getContent(), 'A Deputy Controller'))
        ->toBeLessThan(strpos($this->get('/administration')->getContent(), 'A Director'));

    // The university disagrees, and says so on the Director's own form.
    $director->forceFill(['rank_override' => 310])->save();

    $html = $this->get('/administration')->assertOk()->getContent();

    expect(strpos($html, 'A Director'))->toBeLessThan(strpos($html, 'A Deputy Controller'));
});

it('treats a blank order as unset rather than as first', function () {
    // Zero would stand above the Vice-Chancellor, which is why the column is
    // nullable and the field has no default.
    $person = officerNamed('Left Blank', 'Office Assistant');

    expect($person->rank_override)->toBeNull()
        ->and($person->rank())->toBeGreaterThan(OfficeRank::of('Vice Chancellor'));
});
