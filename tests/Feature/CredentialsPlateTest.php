<?php

use App\Models\SiteSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function credential(string $key, string $value): void
{
    SiteSetting::updateOrCreate(
        ['group' => 'home', 'key' => $key],
        ['value' => $value, 'type' => 'text'],
    );
}

// "Govt. Approved & UGC Recognized" lived in the top bar, in the smallest type
// on the site, among the opening-hours furniture. The obvious alternative — a
// fourth tile in the statistics plinth — is worse: a row of numbers turns
// recognition into a quantity. So it is set as a plate instead.

it('states the university’s standing on the home page without being asked', function () {
    $html = $this->get('/')->assertOk()->getContent();

    expect($html)->toContain('creds-title')
        ->and($html)->toContain('UGC &amp; Govt. Approved');
});

it('keeps it out of the statistics', function () {
    // The thing the plate exists to avoid. A counted number beside it would
    // make recognition the fourth item in a row of quantities, which is the
    // suggestion this was written to replace.
    $plate = file_get_contents(resource_path('views/components/site/credentials.blade.php'));

    expect($plate)->not->toContain('data-countup')
        ->and($plate)->not->toContain('hstat');
});

it('names the authority under the claim', function () {
    // A claim with nobody behind it is a slogan. The sentence naming who
    // approved and who recognised is the part that makes it a credential.
    $this->get('/')
        ->assertOk()
        ->assertSee('University Grants Commission', false);
});

it('lets the university write its own wording', function () {
    credential('creds_1_title', 'Approved by the Ministry of Education');
    credential('creds_1_note', 'Memorandum No. 37.00.0000.000.00.000.00');

    // The top bar says the shipped phrase on every page and is a separate
    // setting, so this asks about the plate rather than about the page.
    $this->get('/')
        ->assertOk()
        ->assertSee('Approved by the Ministry of Education')
        ->assertSee('Memorandum No. 37.00.0000.000.00.000.00')
        ->assertDontSee('recognized by the University Grants Commission', false);
});

it('adds a second claim when the university writes one, and drops it when they clear it', function () {
    // The plate ships with one claim. A second is a field away and vanishes
    // again the moment it is emptied — no half-filled plate either way.
    credential('creds_2_title', 'Member, Association of Commonwealth Universities');

    expect(substr_count($this->get('/')->assertOk()->getContent(), 'creds-title'))->toBe(2);

    credential('creds_2_title', '');

    expect(substr_count($this->get('/')->assertOk()->getContent(), 'creds-title'))->toBe(1);
});

it('can be taken off the home page altogether', function () {
    credential('creds_show', '0');

    $html = $this->get('/')->assertOk()->getContent();

    expect($html)->not->toContain('creds-title');
});

// The top bar already carries these words on every page, which is where the
// university asked for them. That is the reason this appears once on the home
// page and nowhere else: a second every-page printing of the same sentence is
// the repetition the section navigation was just cured of.

it('does not print the same sentence on every page a second time', function () {
    $footer = file_get_contents(resource_path('views/components/site/footer.blade.php'));

    expect($footer)->not->toContain('creds');

    $this->get('/admissions')->assertOk()->assertDontSee('creds-title');
});

it('leaves the top bar to say it in the running text of the site', function () {
    // The utility strip keeps its line whatever the plate is doing, because it
    // is the site's own furniture and not part of this setting.
    credential('creds_show', '0');

    $this->get('/')->assertOk()->assertSee('UGC &amp; Govt. Approved', false);
});

// The university says it in one phrase, so the site does too — and in the
// order the university writes it. It read "Govt. & UGC Approved" here; the
// owner's own wording, sent as a screenshot of the line they want, is "UGC &
// Govt. Approved". Only the code's default moves: the phrase is editable, so
// whatever is saved in the panel still wins on the live site.

it('uses the university’s own wording for its approval', function () {
    $html = $this->get('/')->assertOk()->getContent();

    expect($html)->toContain('UGC &amp; Govt. Approved')
        ->and($html)->not->toContain('UGC Recognized');
});

it('moves a stored setting only while it still says what the code said', function () {
    // Somebody may already have pressed Save on staging. A value they edited
    // themselves is theirs; one that still holds the old default is not.
    SiteSetting::updateOrCreate(
        ['group' => 'site', 'key' => 'topbar_text'],
        ['value' => 'Something the university typed', 'type' => 'text'],
    );

    $migration = require database_path('migrations/2026_09_17_000001_committee_page_and_academic_tab.php');
    $migration->up();

    expect(SiteSetting::get('site', 'topbar_text'))->toBe('Something the university typed');
});
