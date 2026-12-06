<?php

use App\Models\News;
use App\Models\Notice;
use App\Models\Page;
use App\Models\Person;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

// The legacy import read the old site's officers into people, but the old site
// had no office pages, so nobody was attached to one — the Registrar and the
// Treasurer ended up under "Other Officers". It also copied the old `category`
// column verbatim, including the sentinel "all" that meant "no category",
// which then appeared as a real category in every filter in the admin panel.

function office(string $slug, string $title, int $order = 1): Page
{
    return Page::create([
        'title' => $title,
        'slug' => $slug,
        'menu_group' => Page::GROUP_OFFICES,
        'is_published' => true,
        'sort_order' => $order,
    ]);
}

function imported(string $name, string $position, array $attributes = []): Person
{
    return Person::create(array_merge([
        'type' => Person::TYPE_OFFICER,
        'name' => $name,
        'slug' => Str::slug($name),
        'position' => $position,
        'is_active' => true,
    ], $attributes));
}

it('changes nothing without --apply', function () {
    office('office-registrar', 'Office of the Registrar');
    $person = imported('Mosharraf Hossain', 'Registrar');

    $this->artisan('npiub:repair')->assertSuccessful();

    expect($person->fresh()->office_page_id)->toBeNull();
});

it('attaches an imported officer to the office their title names', function () {
    $registrar = office('office-registrar', 'Office of the Registrar');
    $person = imported('Mosharraf Hossain', 'Registrar');

    $this->artisan('npiub:repair --apply')->assertSuccessful();

    expect($person->fresh()->office_page_id)->toBe($registrar->id)
        ->and($person->fresh()->is_office_head)->toBeTrue();
});

it('makes the office holder the one whose title names the office, not a deputy', function () {
    $finance = office('office-finance-accounts', 'Director, Finance & Accounts (F&A)');

    $director = imported('Abdur Rob', 'Director, Finance & Accounts');
    $deputy = imported('Suman Biswas', 'Deputy Director (F.&A.)');
    $cashier = imported('Rehana Parvin', 'Cashier');

    $this->artisan('npiub:repair --apply')->assertSuccessful();

    // All three belong to the office...
    foreach ([$director, $deputy, $cashier] as $person) {
        expect($person->fresh()->office_page_id)->toBe($finance->id);
    }

    // ...but only the director leads it.
    expect($finance->fresh()->headPerson->id)->toBe($director->id)
        ->and($deputy->fresh()->is_office_head)->toBeFalse()
        ->and($cashier->fresh()->is_office_head)->toBeFalse();
});

it('leaves headship to a person when two titles are equally senior', function () {
    $proctor = office('office-proctor', 'Office of the Proctor');
    imported('One Proctor', 'Proctor');
    imported('Two Proctor', 'Proctor');

    $this->artisan('npiub:repair --apply')
        ->expectsOutputToContain('equally senior')
        ->assertSuccessful();

    expect($proctor->fresh()->headPerson)->toBeNull()
        ->and(Person::where('office_page_id', $proctor->id)->count())->toBe(2);
});

it('never replaces a head somebody already appointed', function () {
    $registrar = office('office-registrar', 'Office of the Registrar');
    $sitting = imported('Sitting Registrar', 'Registrar', [
        'office_page_id' => $registrar->id, 'is_office_head' => true,
    ]);
    $imported = imported('Imported Registrar', 'Registrar');

    $this->artisan('npiub:repair --apply')->assertSuccessful();

    expect($registrar->fresh()->headPerson->id)->toBe($sitting->id)
        ->and($imported->fresh()->office_page_id)->toBe($registrar->id)
        ->and($imported->fresh()->is_office_head)->toBeFalse();
});

it('leaves someone whose title names no office where they are', function () {
    office('office-registrar', 'Office of the Registrar');
    $person = imported('Zahid Hasan', 'PS');

    $this->artisan('npiub:repair --apply')
        ->expectsOutputToContain('no office matches')
        ->assertSuccessful();

    expect($person->fresh()->office_page_id)->toBeNull();
});

it('clears the legacy "all" category and unifies casing', function () {
    $all = Notice::create(['title' => 'A', 'slug' => 'a', 'description' => 'x', 'category' => 'all',
        'notice_date' => now(), 'status' => 'published']);
    $lower = Notice::create(['title' => 'B', 'slug' => 'b', 'description' => 'x', 'category' => 'general',
        'notice_date' => now(), 'status' => 'published']);
    $shouty = News::create(['title' => 'C', 'slug' => 'c', 'content' => 'x', 'category' => 'ALL',
        'published_at' => now(), 'status' => 'published']);

    $this->artisan('npiub:repair --apply')->assertSuccessful();

    // "all" never meant a category. In notices it joins the "general" already
    // spelled there; news has no general category, so it gets the plain one.
    expect($all->fresh()->category)->toBe('general')
        ->and($lower->fresh()->category)->toBe('general')
        ->and($shouty->fresh()->category)->toBe('General');

    expect(Notice::query()->distinct()->pluck('category')->all())->toBe(['general']);
});

it('leaves a deliberately capitalised category exactly as typed', function () {
    $mixed = Notice::create(['title' => 'D', 'slug' => 'd', 'description' => 'x', 'category' => 'MPhil/PhD',
        'notice_date' => now(), 'status' => 'published']);

    $this->artisan('npiub:repair --apply')->assertSuccessful();

    expect($mixed->fresh()->category)->toBe('MPhil/PhD');
});

it('files the vice-chancellor\'s personal secretary in the vice-chancellor\'s office', function () {
    $vc = office('office-vice-chancellor', 'Office of the Vice-Chancellor');
    $ps = imported('Zahid Hasan', 'PS');

    $this->artisan('npiub:repair --apply')->assertSuccessful();

    expect($ps->fresh()->office_page_id)->toBe($vc->id)
        ->and($ps->fresh()->is_office_head)->toBeFalse();
});

it('does not let a short title match inside a longer word', function () {
    office('office-vice-chancellor', 'Office of the Vice-Chancellor');
    // "Campus" contains the letters of "PS"; whole-word matching keeps this
    // person out of the Vice-Chancellor's office.
    $person = imported('Campus Person', 'Campus Warden');

    $this->artisan('npiub:repair --apply')->assertSuccessful();

    expect($person->fresh()->office_page_id)->toBeNull();
});

it('removes a person the import created twice, keeping the fuller record', function () {
    $sparse = imported('Mosharraf Hossain', 'Registrar');
    $full = imported('Mosharraf Hossain', 'Registrar', [
        'slug' => 'mosharraf-hossain-2', 'email' => 'registrar@npiub.edu.bd', 'contact' => '01700-000000',
        'biography' => 'Twenty years in university administration.',
    ]);

    $this->artisan('npiub:repair --apply --prune')->assertSuccessful();

    expect($full->fresh()->trashed())->toBeFalse()
        ->and($sparse->fresh()->trashed())->toBeTrue();
});

it('never removes two people who only share a title', function () {
    office('office-proctor', 'Office of the Proctor');
    $one = imported('One Proctor', 'Proctor');
    $two = imported('Two Proctor', 'Proctor');

    $this->artisan('npiub:repair --apply --prune')
        ->expectsOutputToContain('Two people hold the title')
        ->assertSuccessful();

    expect($one->fresh()->trashed())->toBeFalse()
        ->and($two->fresh()->trashed())->toBeFalse();
});

it('leaves duplicates alone unless asked to prune', function () {
    imported('Mosharraf Hossain', 'Registrar');
    $second = imported('Mosharraf Hossain', 'Registrar', ['slug' => 'mosharraf-hossain-2']);

    $this->artisan('npiub:repair --apply')->assertSuccessful();

    expect($second->fresh()->trashed())->toBeFalse();
});

it('removes sample people but never the real ones beside them', function () {
    $registrar = office('office-registrar', 'Office of the Registrar');

    // How the showcase seeder builds a slug: the name, then the office it
    // filed them under.
    $sample = imported('Anisur Rahman', 'Registrar', [
        'slug' => 'anisur-rahman-office-registrar',
        'office_page_id' => $registrar->id, 'is_office_head' => true,
    ]);
    // Came from the old site.
    $real = imported('Mosharraf Hossain', 'Registrar', ['legacy_table' => 'officers', 'legacy_id' => 7]);
    // Added by hand in the admin panel: the slug is just their name.
    $added = imported('Forhad Hossain', 'Vice Chancellor', ['slug' => 'forhad-hossain']);

    $this->artisan('npiub:repair --apply --drop-demo')->assertSuccessful();

    expect($sample->fresh()->trashed())->toBeTrue()
        ->and($real->fresh()->trashed())->toBeFalse()
        ->and($added->fresh()->trashed())->toBeFalse();

    // And with the placeholder gone, the real registrar leads the office.
    expect($registrar->fresh()->headPerson->id)->toBe($real->id);
});

it('leaves sample people alone unless asked to drop them', function () {
    office('office-registrar', 'Office of the Registrar');
    $sample = imported('Anisur Rahman', 'Registrar', ['slug' => 'anisur-rahman-office-registrar']);

    $this->artisan('npiub:repair --apply')->assertSuccessful();

    expect($sample->fresh()->trashed())->toBeFalse();
});

it('joins the sentinel to however "general" is already spelled here', function () {
    Notice::create(['title' => 'A', 'slug' => 'a', 'description' => 'x', 'category' => 'all',
        'notice_date' => now(), 'status' => 'published']);
    Notice::create(['title' => 'B', 'slug' => 'b', 'description' => 'x', 'category' => 'general',
        'notice_date' => now(), 'status' => 'published']);

    $this->artisan('npiub:repair --apply')->assertSuccessful();

    // One category, not "general" beside a newly invented "General".
    expect(Notice::query()->distinct()->pluck('category')->all())->toBe(['general']);
});

it('leaves a category alone when it is only stored one way', function () {
    // Title-casing on principle turned "cse" into "Cse" and "food-eng" into
    // "Food-Eng". Those are the editor's words, not a fault to correct.
    foreach (['cse', 'food-eng', 'MPhil/PhD'] as $i => $category) {
        Notice::create(['title' => 'N'.$i, 'slug' => 'n'.$i, 'description' => 'x', 'category' => $category,
            'notice_date' => now(), 'status' => 'published']);
    }

    $this->artisan('npiub:repair --apply')->assertSuccessful();

    expect(Notice::query()->distinct()->orderBy('category')->pluck('category')->all())
        ->toBe(['MPhil/PhD', 'cse', 'food-eng']);
});

it('merges a category stored under two casings', function () {
    Notice::create(['title' => 'A', 'slug' => 'a', 'description' => 'x', 'category' => 'Exam',
        'notice_date' => now(), 'status' => 'published']);
    Notice::create(['title' => 'B', 'slug' => 'b', 'description' => 'x', 'category' => 'exam',
        'notice_date' => now(), 'status' => 'published']);

    $this->artisan('npiub:repair --apply')->assertSuccessful();

    expect(Notice::query()->distinct()->pluck('category')->all())->toBe(['Exam']);
});

it('does not call every lecturer a duplicate', function () {
    office('office-registrar', 'Office of the Registrar');

    Person::create(['type' => Person::TYPE_FACULTY, 'name' => 'One Teacher', 'slug' => 'one-teacher',
        'position' => 'Lecturer', 'is_active' => true]);
    Person::create(['type' => Person::TYPE_FACULTY, 'name' => 'Two Teacher', 'slug' => 'two-teacher',
        'position' => 'Lecturer', 'is_active' => true]);

    imported('One Registrar', 'Registrar');
    imported('Two Registrar', 'Registrar');

    $this->artisan('npiub:repair --apply --prune')
        // A university has many lecturers and one registrar.
        ->doesntExpectOutputToContain('Lecturer')
        ->expectsOutputToContain('Registrar')
        ->assertSuccessful();
});

it('gives an office its holder back after the placeholder above them is removed', function () {
    $registrar = office('office-registrar', 'Office of the Registrar');

    $sample = imported('Anisur Rahman', 'Registrar', [
        'slug' => 'anisur-rahman-office-registrar',
        'office_page_id' => $registrar->id, 'is_office_head' => true,
    ]);
    // Filed as staff because the placeholder held the post.
    $real = imported('Mosharraf Hossain', 'Registrar', [
        'legacy_table' => 'officers', 'legacy_id' => 7,
        'office_page_id' => $registrar->id, 'is_office_head' => false,
    ]);

    $this->artisan('npiub:repair --apply --drop-demo')->assertSuccessful();

    expect($sample->fresh()->trashed())->toBeTrue()
        ->and($registrar->fresh()->headPerson->id)->toBe($real->id);
});

it('promotes a head among people who were already attached', function () {
    // Nobody is arriving: the office simply has members and no holder, which is
    // where an earlier pass used to leave it for good.
    $registrar = office('office-registrar', 'Office of the Registrar');
    $head = imported('Mosharraf Hossain', 'Registrar', [
        'office_page_id' => $registrar->id, 'is_office_head' => false,
    ]);
    imported('Jahangir Alam', 'Assistant Registrar', [
        'office_page_id' => $registrar->id, 'is_office_head' => false,
    ]);

    $this->artisan('npiub:repair --apply')->assertSuccessful();

    expect($registrar->fresh()->headPerson->id)->toBe($head->id);
});

it('leaves an office headless when only juniors serve in it', function () {
    $library = office('library', 'Central Library');
    imported('Anwar Hossion', 'Deputy Librarian', [
        'office_page_id' => $library->id, 'is_office_head' => false,
    ]);

    $this->artisan('npiub:repair --apply')
        ->expectsOutputToContain('nobody here has a title that says they lead it')
        ->assertSuccessful();

    expect($library->fresh()->headPerson)->toBeNull();
});

// A run that says nothing about an office leaves you unable to tell one already
// in order from one the command never looked at, so the report names every
// office either way. Asserted one phrase per run: expectsOutputToContain is
// matched against successive writes, and the whole table is a single write.
it('names an office that already has a holder', function () {
    $registrar = office('office-registrar', 'Office of the Registrar', 1);
    imported('Mosharraf Hossain', 'Registrar', [
        'office_page_id' => $registrar->id, 'is_office_head' => true,
    ]);

    $this->artisan('npiub:repair')
        ->expectsOutputToContain('already held')
        ->assertSuccessful();
});

it('names an office with nobody in it', function () {
    office('library', 'Central Library', 2);

    $this->artisan('npiub:repair')
        ->expectsOutputToContain('nobody listed here')
        ->assertSuccessful();
});

it('clears the old website\'s text rather than dragging it into the new fields', function () {
    // A degree came across as the qualification, the institution, the result
    // and the years run together in one field. Carrying that into the
    // structured list only carries the mess with it.
    $person = Person::create([
        'type' => Person::TYPE_LEADERSHIP, 'name' => 'Forhad Hossain', 'slug' => 'forhad-hossain',
        'position' => 'Vice Chancellor', 'is_active' => true,
        'degrees' => [['degree' => 'Doctor of Philosophy', 'institution' => 'The Graduate University', 'year' => '1995']],
        'experience' => '<p>Twenty years teaching statistics.</p>',
        'publications' => '<p>Several papers.</p>',
        'awards' => '<p>A medal.</p>',
    ]);

    $this->artisan('npiub:repair --apply --drop-legacy')->assertSuccessful();

    $person->refresh();

    expect($person->degrees)->toBeNull()
        ->and($person->experience)->toBeNull()
        ->and($person->publications)->toBeNull()
        ->and($person->awards)->toBeNull()
        // Nothing was invented in their place: the sections are simply empty
        // until somebody types them in properly.
        ->and($person->education)->toBeNull();
});

it('shows the old text before removing it, and removes nothing without the flag', function () {
    $person = Person::create([
        'type' => Person::TYPE_LEADERSHIP, 'name' => 'Forhad Hossain', 'slug' => 'forhad-hossain',
        'position' => 'Vice Chancellor', 'is_active' => true,
        'experience' => '<p>Twenty years teaching statistics.</p>',
    ]);

    // Named in the dry run, so anything worth re-typing can be copied first.
    $this->artisan('npiub:repair --drop-legacy')
        ->expectsOutputToContain('Twenty years teaching statistics')
        ->assertSuccessful();

    expect($person->fresh()->experience)->not->toBeNull();

    // And an ordinary run never touches it.
    $this->artisan('npiub:repair --apply')->assertSuccessful();

    expect($person->fresh()->experience)->not->toBeNull();
});

it('rewrites tags stored as objects rather than throwing them away', function () {
    // {"body":"IEEE"} means "IEEE". That is not a mess to delete, it is a
    // value to write plainly so the tags box can edit it.
    $person = Person::create([
        'type' => Person::TYPE_FACULTY, 'name' => 'Someone', 'slug' => 'someone',
        'position' => 'Professor', 'is_active' => true,
        'memberships' => [['body' => 'IEEE'], 'ACM'],
        'research_interests' => [['name' => 'Statistics']],
    ]);

    $this->artisan('npiub:repair --apply --drop-legacy')->assertSuccessful();

    $person->refresh();

    expect($person->memberships)->toBe(['IEEE', 'ACM'])
        ->and($person->research_interests)->toBe(['Statistics']);
});

it('drops a tag that only says the field was empty', function () {
    // The old site wrote "Not available." where somebody had left a field
    // blank. As a tag it becomes a chip on the profile announcing the absence,
    // which reads worse than the blank space it stood in for.
    $person = Person::create([
        'type' => Person::TYPE_FACULTY, 'name' => 'Someone', 'slug' => 'someone',
        'position' => 'Lecturer', 'is_active' => true,
        'research_interests' => ['Not available.'],
        'memberships' => ['IEEE', 'N/A'],
    ]);

    $this->artisan('npiub:repair --apply --drop-legacy')->assertSuccessful();

    $person->refresh();

    expect($person->research_interests)->toBeNull()
        ->and($person->memberships)->toBe(['IEEE']);

    // The apology is gone from the page; the real membership stays, and its
    // section with it.
    $this->get($person->profileUrl())
        ->assertOk()
        ->assertDontSee('Not available')
        ->assertDontSee('N/A')
        ->assertSee('IEEE');
});

it('leaves a real interest that merely mentions availability', function () {
    $person = Person::create([
        'type' => Person::TYPE_FACULTY, 'name' => 'Someone', 'slug' => 'someone',
        'position' => 'Lecturer', 'is_active' => true,
        'research_interests' => ['Availability of clean water'],
    ]);

    $this->artisan('npiub:repair --apply --drop-legacy')->assertSuccessful();

    expect($person->fresh()->research_interests)->toBe(['Availability of clean water']);
});

it('does not delete a sample record that has become a real person', function () {
    // The university edited the sample Adviser into a real member of staff —
    // his name, his photograph, his telephone number — and left the slug it was
    // created with. A rule that reads only the slug deletes him.
    Page::create([
        'title' => 'Office of the Proctor', 'slug' => 'office-proctor',
        'menu_group' => Page::GROUP_OFFICES, 'is_published' => true,
    ]);

    $real = Person::create([
        'name' => 'Engr. Md. Mahbubul Alam', 'slug' => 'prof-dr-sample-adviser',
        'type' => Person::TYPE_ADVISER, 'position' => 'Advisor (Academic)', 'is_active' => true,
    ]);

    $sample = Person::create([
        'name' => 'Sample Proctor', 'slug' => 'sample-proctor-office-proctor',
        'type' => Person::TYPE_OFFICER, 'position' => 'Proctor', 'is_active' => true,
    ]);

    $this->artisan('npiub:repair --apply --drop-demo')
        ->expectsOutputToContain('Engr. Md. Mahbubul Alam')
        ->assertSuccessful();

    expect(Person::find($real->id))->not->toBeNull('a real person was deleted')
        ->and(Person::find($sample->id))->toBeNull('the sample person was kept');
});

it('removes the sample Adviser it promises to remove', function () {
    // Created without an office suffix, so the slug pattern never matched it
    // and --drop-demo left behind the one sample person that npiub:demo-offices
    // most loudly advertised removing.
    $adviser = Person::create([
        'name' => 'Prof. Dr. Sample Adviser', 'slug' => 'prof-dr-sample-adviser',
        'type' => Person::TYPE_ADVISER, 'position' => 'Adviser', 'is_active' => true,
    ]);

    $this->artisan('npiub:repair --apply --drop-demo')->assertSuccessful();

    expect(Person::find($adviser->id))->toBeNull();
});

it('never reads an adviser’s remit as an office they run', function () {
    // "Advisor (Finance & Accounts)" mentions finance and accounts, so the
    // matcher read it as the Finance & Accounts Office and made him its head.
    // The badge then outlived the office, because the Advisers form has no
    // headship toggle for anyone to turn off — which is how the university
    // came to have office holders of offices they were not attached to.
    $finance = office('office-finance-accounts', 'Finance & Accounts Office');

    $adviser = imported('Freedom Fighter Engr. Md. Idris Ali', 'Advisor (Finance & Accounts)', [
        'type' => Person::TYPE_LEADERSHIP,
    ]);

    $this->artisan('npiub:repair --apply')->assertSuccessful();

    expect($adviser->fresh()->office_page_id)->toBeNull()
        ->and($adviser->fresh()->is_office_head)->toBeFalse()
        ->and($finance->fresh()->headPerson?->id)->not->toBe($adviser->id);
});

it('still places a real officer whose title names their office', function () {
    $registrar = office('office-registrar', 'Office of the Registrar');

    $real = imported('Md. Mosharraf Hossain', 'Registrar', ['type' => Person::TYPE_LEADERSHIP]);

    $this->artisan('npiub:repair --apply')->assertSuccessful();

    expect($real->fresh()->office_page_id)->toBe($registrar->id)
        ->and($real->fresh()->is_office_head)->toBeTrue();
});
