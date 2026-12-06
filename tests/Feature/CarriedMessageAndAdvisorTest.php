<?php

use App\Models\Menu;
use App\Models\MenuItem;
use App\Models\Page;
use App\Models\Person;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function officeWithAMessage(): Page
{
    $vc = Person::create([
        'type' => Person::TYPE_OFFICER,
        'name' => 'Prof. Dr. Nurul Islam',
        'slug' => 'vc-carried',
        'position' => 'Vice-Chancellor',
        'is_active' => true,
    ]);

    $message = Page::create([
        'title' => "Vice-Chancellor's Message",
        'slug' => 'vc-message-carried',
        'template' => 'leadership-message',
        'feature_person_id' => $vc->id,
        'content' => '<p>It is my privilege to welcome you.</p>',
        'is_published' => true,
        'show_in_menu' => false,
    ]);

    $office = Page::create([
        'title' => 'Office of the Vice-Chancellor',
        'slug' => 'office-vc-carried',
        'content' => '<p>The Vice-Chancellor is the chief executive of the university.</p>',
        'is_published' => true,
    ]);

    // Set rather than mass-assigned: Eloquent caches a table's columns in a
    // static for the life of the process, and in a test run that cache is
    // filled before the migration adding this one. Mass assignment drops it
    // without a word.
    $office->message_page_id = $message->id;
    $office->save();

    $vc->update(['office_page_id' => $office->id, 'is_office_head' => true]);

    return $office;
}

// The Vice-Chancellor's message was a page of its own that nothing linked to.
// It shows on the office he holds now — which is the page somebody looking for
// it would open.

it('carries the message onto the office page, above the office', function () {
    // The message is the only part written in the holder's own voice and the
    // reason most people open this page, and it was coming last — after the
    // description of the office. Order is the whole point of this test.
    $html = $this->get('/'.officeWithAMessage()->slug)->assertOk()->getContent();

    expect($html)->toContain('omsg')
        ->and($html)->toContain('It is my privilege to welcome you.')
        ->and($html)->toContain('Prof. Dr. Nurul Islam');

    // Scoped to the body: the page's meta description is built from the same
    // content, so it appears in the head first and would pass this either way.
    $body = substr($html, strpos($html, '<body'));

    expect(strpos($body, 'It is my privilege to welcome you.'))
        ->toBeLessThan(strpos($body, 'The Vice-Chancellor is the chief executive'));

    // And the description that follows is named, because after words in
    // somebody's voice an unheaded slab reads as more of the same voice.
    expect($html)->toContain('About the office');
});

it('prints the name once where it used to print it three times', function () {
    // The card, the body's sign-off and the message's signature each carried
    // the name and the role. One panel, one portrait, one name, one signature.
    $html = $this->get('/'.officeWithAMessage()->slug)->assertOk()->getContent();

    $panel = substr($html, strpos($html, '<section class="omsg'));
    $panel = substr($panel, 0, strpos($panel, '</section>'));

    expect(substr_count($panel, 'Prof. Dr. Nurul Islam'))->toBe(1);
});

it('does not print the same face twice on one screen', function () {
    // Where the holder and the message are one panel there is one portrait in
    // it. Where they are not — a message with nobody holding the office — the
    // carried block still draws none of its own.
    $view = file_get_contents(resource_path('views/components/site/carried-message.blade.php'));
    $merged = file_get_contents(resource_path('views/components/site/office-message.blade.php'));

    expect($view)->not->toContain('getFirstMediaUrl')
        ->and($view)->not->toContain('Picture::from')
        ->and(substr_count($merged, 'Picture::from'))->toBe(1);
});

it('keeps the office staff on the page beside the message', function () {
    // The staff grid lived in the same component as the holder's card, so
    // moving the holder into the message panel took the whole office's staff
    // off the page with them. Reported as "the staff are gone", and they were.
    $office = officeWithAMessage();

    Person::create([
        'type' => Person::TYPE_OFFICER,
        'name' => 'Mr. Personal Officer',
        'slug' => 'po-carried',
        'position' => 'Personal Officer',
        'office_page_id' => $office->id,
        'is_office_head' => false,
        'is_active' => true,
    ]);

    $html = $this->get('/'.$office->slug)->assertOk()->getContent();

    expect($html)->toContain('omsg')
        ->and($html)->toContain('Mr. Personal Officer')
        // The heading above them. It used to read "Officers & Staff" — the
        // name of a list in the admin panel, which is not what it means.
        ->and($html)->toContain('Others in this office')
        // And the holder is drawn once, in the panel, not again above the staff.
        ->and(substr_count($html, 'Prof. Dr. Nurul Islam'))->toBe(1);
});

it('tells the same story on the office page and on the profile', function () {
    // A page on the message layout ignores its own content box — the words live
    // on the person — and the office page was reading the box. So the office
    // said one thing and "View full profile" said another.
    $office = officeWithAMessage();
    $vc = Person::where('slug', 'vc-carried')->first();
    $vc->update(['home_message' => '<p>The words the Vice-Chancellor actually wrote.</p>']);

    $this->get('/'.$office->slug)->assertOk()
        ->assertSee('The words the Vice-Chancellor actually wrote.', false)
        ->assertDontSee('It is my privilege to welcome you.');
});

it('falls back to the separate blocks when nobody holds the office', function () {
    $office = officeWithAMessage();

    // The message stays; the holder goes.
    Person::where('office_page_id', $office->id)->update(['is_office_head' => false]);

    $html = $this->get('/'.$office->slug)->assertOk()->getContent();

    expect($html)->not->toContain('class="omsg')
        ->and($html)->toContain('carried')
        ->and($html)->toContain('It is my privilege to welcome you.');
});

it('carries nothing where nothing is linked', function () {
    $plain = Page::create([
        'title' => 'Office of the Registrar',
        'slug' => 'office-registrar-carried',
        'content' => '<p>The Registrar keeps the records of the university.</p>',
        'is_published' => true,
    ]);

    $this->get('/'.$plain->slug)->assertOk()->assertDontSee('carried-mark', false);
});

it('leaves an unpublished message where it is', function () {
    $office = officeWithAMessage();
    $office->messagePage->update(['is_published' => false]);

    $this->get('/'.$office->slug)->assertOk()->assertDontSee('It is my privilege to welcome you.');
});

// The deans leave Faculty & Staff for the head of Academic, as Advisor & Dean.

it('moves the deans to the top of Academic and renames them', function () {
    $academic = MenuItem::create([
        'menu_id' => Menu::firstOrCreate(['location' => 'primary'], ['name' => 'Primary'])->id,
        'type' => MenuItem::TYPE_LINK, 'label' => 'Academic', 'url' => '/academics',
        'sort_order' => 2, 'is_active' => true,
    ]);

    $calendar = MenuItem::create([
        'menu_id' => $academic->menu_id, 'parent_id' => $academic->id, 'type' => MenuItem::TYPE_LINK,
        'label' => 'Academic Calendar', 'url' => '/academic-calendar', 'sort_order' => 0, 'is_active' => true,
    ]);

    $deans = MenuItem::create([
        'menu_id' => $academic->menu_id, 'type' => MenuItem::TYPE_LINK,
        'label' => 'Deans of Faculty', 'url' => '/faculty/deans', 'sort_order' => 0, 'is_active' => true,
    ]);

    // The migration under test runs when the test database is built too, so
    // the page may already carry its new name. This puts it back to the state
    // the migration is meant to find.
    Page::updateOrCreate(['slug' => 'faculty-deans'], ['title' => 'Deans of Faculty', 'is_published' => true]);

    $migration = require database_path('migrations/2026_09_18_000001_advisor_and_dean_and_the_vc_message.php');
    $migration->up();

    expect($deans->fresh()->parent_id)->toBe($academic->id)
        ->and($deans->fresh()->label)->toBe('Advisor & Dean')
        ->and($deans->fresh()->sort_order)->toBe(0)
        // Everything already under Academic moves down to make room at the head.
        ->and($calendar->fresh()->sort_order)->toBe(1)
        ->and(Page::where('slug', 'faculty-deans')->value('title'))->toBe('Advisor & Dean');
});

it('draws no adviser until somebody is chosen', function () {
    // Most of the time nobody has been. The page has to read as finished, not
    // as a frame waiting to be filled.
    Page::firstOrCreate(['slug' => 'faculty-deans'], ['title' => 'Advisor & Dean', 'is_published' => true]);

    $this->get('/faculty/deans')->assertOk()->assertDontSee('class="counsel"', false);
});

it('stands no adviser above the deans, even with one still chosen', function () {
    // This test used to assert the opposite, and the card it checked for was
    // real work: a panel with the gold cap of rank, the portrait beside the
    // words, the contacts and a way through to the profile.
    //
    // The owner has asked for the deans page to be the deans. The Advisory
    // Body has a page of its own with the Chief Advisor at the head of it,
    // and one adviser standing above the deans made this page's own subject
    // the smaller half of it. The component went with the card, because this
    // repository keeps a rule against Blade components nothing uses — see
    // NothingHereIsUnusedTest, which caught it.
    //
    // What is asserted now is that a row still carrying a chosen person does
    // not quietly draw them: the column is deliberately left alone rather
    // than cleared.
    $advisor = Person::create([
        'type' => Person::TYPE_FACULTY,
        'name' => 'Prof. Dr. Shamsul Haque',
        'slug' => 'advisor-demo',
        'position' => 'Advisor',
        'designation' => 'Advisor to the University',
        'is_active' => true,
    ]);

    $page = Page::updateOrCreate(
        ['slug' => 'faculty-deans'],
        ['title' => 'Deans of Faculty', 'is_published' => true, 'feature_person_id' => $advisor->id],
    );

    $html = $this->get('/faculty/deans')->assertOk()->getContent();

    expect($html)->not->toContain('class="counsel"')
        ->and($html)->not->toContain('Prof. Dr. Shamsul Haque');

    // Still on file, not cleared.
    expect($page->fresh()->feature_person_id)->toBe($advisor->id);
});

it('does not head the office page list with the name of an admin list', function () {
    // The admin panel has a list called "Officers & Staff", and the heading
    // above the people on an office page said the same words while meaning
    // something else entirely: anybody attached to that office is drawn there,
    // whichever list they are filed in. The university read the two as one and
    // asked how the people in Offices had moved into Officers & Staff. They had
    // not moved — the counts were unchanged. Two things wanted two names.
    $view = file_get_contents(resource_path('views/components/site/office-holders.blade.php'));

    expect($view)->toContain('Others in this office')
        ->and($view)->not->toContain('<span class="ofc-staff-label">Officers &amp; Staff</span>');

    // And the panel says the same thing as the page it describes.
    $form = file_get_contents(app_path('Filament/Resources/People/Schemas/PersonForm.php'));

    expect($form)->toContain('Others in this office')
        ->and($form)->not->toContain('Off = listed under Officers & Staff.');
});
