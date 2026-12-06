<?php

use App\Models\Page;
use App\Models\Person;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

// Sample people are how the design gets demonstrated before the real names are
// known. The fault to avoid is not that they exist — it is that they shadow
// real people, which is what happened when a real Registrar was filed as staff
// beneath an invented one. Filling only the empty offices cannot repeat it.

function sampleOfficePage(string $slug, string $title): Page
{
    return Page::create([
        'title' => $title,
        'slug' => $slug,
        'menu_group' => Page::GROUP_OFFICES,
        'content' => '<p>The office.</p>',
        'is_published' => true,
    ]);
}

it('creates nothing without --apply', function () {
    sampleOfficePage('office-proctor', 'Office of the Proctor');

    $this->artisan('npiub:demo-offices')->assertSuccessful();

    expect(Person::count())->toBe(0);
});

it('gives an empty office a holder with every section of the profile filled', function () {
    $office = sampleOfficePage('office-pro-vc', 'Office of the Pro-Vice-Chancellor');

    $this->artisan('npiub:demo-offices --apply')->assertSuccessful();

    $head = $office->fresh()->headPerson;

    expect($head)->not->toBeNull()
        ->and($head->position)->toBe('Pro-Vice-Chancellor');

    // The point of them: a page with every section showing, not most hidden.
    $this->get($head->profileUrl())
        ->assertOk()
        ->assertSee('fprof-h">Role &amp; Responsibilities<', false)
        ->assertSee('fprof-h">Academic Background<', false)
        ->assertSee('fprof-h">Experience<', false)
        ->assertSee('fprof-h">Publications<', false)
        ->assertSee('fprof-h">Awards &amp; Honours<', false)
        ->assertSee('fprof-h">Professional Memberships<', false)
        ->assertSee('fprof-h">Biography<', false);
});

it('never touches an office that has somebody in it', function () {
    $office = sampleOfficePage('office-registrar', 'Office of the Registrar');
    $real = Person::create([
        'type' => Person::TYPE_OFFICER, 'name' => 'Md. Mosharraf Hossain', 'slug' => 'mosharraf',
        'position' => 'Registrar', 'is_active' => true,
        'office_page_id' => $office->id, 'is_office_head' => true,
    ]);

    $this->artisan('npiub:demo-offices --apply')
        ->expectsOutputToContain('Left alone')
        ->assertSuccessful();

    expect(Person::where('office_page_id', $office->id)->count())->toBe(1)
        ->and($office->fresh()->headPerson->id)->toBe($real->id);
});

it('leaves an office alone even when the person in it is only staff', function () {
    // No head, but a real person is listed. Adding an invented holder above
    // them is exactly the shadowing this must not do; the office is named in
    // the repair report instead, for somebody to settle with the toggle.
    $office = sampleOfficePage('library', 'Central Library');
    Person::create([
        'type' => Person::TYPE_OFFICER, 'name' => 'Anwar Hossion', 'slug' => 'anwar',
        'position' => 'Deputy Librarian', 'is_active' => true,
        'office_page_id' => $office->id, 'is_office_head' => false,
    ]);

    $this->artisan('npiub:demo-offices --apply')->assertSuccessful();

    expect(Person::where('office_page_id', $office->id)->count())->toBe(1)
        ->and($office->fresh()->headPerson)->toBeNull();
});

it('can be undone in one command', function () {
    $office = sampleOfficePage('ict-cell', 'ICT Cell');

    $this->artisan('npiub:demo-offices --apply')->assertSuccessful();
    expect($office->fresh()->headPerson)->not->toBeNull();

    $this->artisan('npiub:repair --apply --drop-demo')->assertSuccessful();
    expect($office->fresh()->headPerson)->toBeNull();
});

it('files the senior posts as leadership, not as officers', function () {
    // Every sample holder was created as an officer, including the
    // Vice-Chancellor. Only leadership carries a message, so a sample
    // Vice-Chancellor filed as an officer could not demonstrate the message
    // panel the office page exists for — and their profile sat at /officers/
    // while the real Vice-Chancellor's sits at /offices/.
    $vc = sampleOfficePage('office-vice-chancellor', 'Office of the Vice-Chancellor');
    sampleOfficePage('office-treasurer', 'Office of the Treasurer');

    Page::create([
        'slug' => 'vice-chancellors-message', 'title' => "Vice-Chancellor's Message",
        'template' => 'leadership-message', 'is_published' => true,
        'content' => '<p>The words the Vice-Chancellor wrote.</p>',
    ]);

    $this->artisan('npiub:demo-offices --apply')->assertSuccessful();

    $head = $vc->fresh()->headPerson;

    expect($head->type)->toBe(Person::TYPE_LEADERSHIP)
        ->and(Person::where('position', 'Treasurer')->value('type'))->toBe(Person::TYPE_LEADERSHIP)
        // And the ones that are officers stay officers.
        ->and(Person::where('position', 'Personal Officer to the Vice-Chancellor')->value('type'))
        ->toBe(Person::TYPE_OFFICER);

    // The office page, the message page and the person are joined up, which
    // nothing in the seed data had ever done — so the panel at the top of the
    // office page had never once appeared on a sample site.
    $message = Page::where('slug', 'vice-chancellors-message')->first();

    expect($message->feature_person_id)->toBe($head->id)
        ->and($vc->fresh()->message_page_id)->toBe($message->id)
        // The same words on the profile as on the office page, rather than a
        // message in one place and nothing in the other.
        ->and($head->home_message)->toBe('<p>The words the Vice-Chancellor wrote.</p>');

    $this->get('/office-vice-chancellor')->assertOk()
        ->assertSee('The words the Vice-Chancellor wrote.', false);
});

it('shows an office holder their responsibilities whichever list they are in', function () {
    $office = sampleOfficePage('office-pro-vc', 'Office of the Pro-Vice-Chancellor');

    $this->artisan('npiub:demo-offices --apply')->assertSuccessful();

    $head = $office->fresh()->headPerson;

    expect($head->type)->toBe(Person::TYPE_LEADERSHIP);

    $this->get($head->profileUrl())->assertOk()
        ->assertSee('fprof-h">Role &amp; Responsibilities<', false);
});
