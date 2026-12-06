<?php

use App\Models\Person;
use App\Models\SiteSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

// A profile's Biography and Role & responsibilities were plain textareas, while
// the same kind of writing everywhere else on the site — a notice, a dean's
// message, an alumnus's biography — had a proper editor. The profile templates
// had been written to render HTML from these fields all along; only the form
// had not caught up, so the person typing could not produce any.

function facultyMember(array $attributes = []): Person
{
    return Person::create(array_merge([
        'type' => Person::TYPE_FACULTY,
        'name' => 'Dr. Rezaul Karim',
        'slug' => 'rezaul-karim',
        'position' => 'Associate Professor',
        'is_active' => true,
    ], $attributes));
}

it('gives every block of prose on the site a proper editor', function () {
    // Found by shape, not by name: a field is prose when what it produces gets
    // its own block on the page and somebody reads it as writing — a paragraph,
    // a list of what a post involved, what a laboratory is for.
    $prose = [
        'app/Filament/Resources/People/Schemas/PersonForm.php' => ['biography', 'responsibilities', 'description'],
        'app/Filament/Resources/Departments/Schemas/DepartmentForm.php' => ['description'],
        'app/Filament/Pages/HomepageSettings.php' => ['welcome_body_1', 'welcome_body_2'],
        // Staff-only, and the one field here that never reaches the site.
        'app/Filament/Resources/ContactMessages/Schemas/ContactMessageForm.php' => ['notes'],
        'app/Filament/Resources/AdmissionInquiries/Schemas/AdmissionInquiryForm.php' => ['notes'],
    ];

    foreach ($prose as $file => $fields) {
        $source = file_get_contents(base_path($file));

        foreach ($fields as $field) {
            expect($source)->toContain("RichEditor::make('{$field}')")
                ->and($source)->not->toContain("Textarea::make('{$field}')");
        }
    }
});

it('shows a formatted job description as a list, not as tags', function () {
    // A position on a CV is a paragraph about what somebody did, and a list is
    // how people write that. It was the one prose field left in a repeater.
    $person = facultyMember([
        'work_experience' => [[
            'title' => 'Assistant Professor',
            'organisation' => 'NPIUB',
            'description' => '<ul><li>Supervised final-year projects</li></ul>',
        ]],
    ]);

    $this->get('/faculties/'.$person->slug)
        ->assertOk()
        ->assertSee('<li>Supervised final-year projects</li>', false);
});

it('still shows a job description that was typed as plain text', function () {
    $person = facultyMember([
        'work_experience' => [[
            'title' => 'Assistant Professor',
            'organisation' => 'NPIUB',
            'description' => "Taught two courses.\nRan the lab.",
        ]],
    ]);

    $this->get('/faculties/'.$person->slug)
        ->assertOk()
        ->assertSee('Taught two courses.')
        ->assertSee('Ran the lab.');
});

it('keeps formatting out of the home page’s search-engine description', function () {
    // The meta description is built from the welcome paragraphs, which can now
    // carry formatting. A search result is plain text; tags in it are noise.
    SiteSetting::create(['group' => 'home', 'key' => 'welcome_body_1', 'type' => 'text',
        'value' => '<p>Founded in <strong>2015</strong>.</p>']);

    $html = $this->get('/')->assertOk()->getContent();

    preg_match('/<meta name="description" content="([^"]*)"/', $html, $matches);

    expect($matches[1] ?? '')->not->toContain('&lt;')
        ->and($matches[1] ?? '')->not->toContain('strong')
        ->and($matches[1] ?? '')->toContain('2015');
});

it('shows a formatted biography as formatting, not as tags', function () {
    $person = facultyMember([
        'biography' => '<p>He works on <strong>distributed systems</strong>.</p><ul><li>Ph.D., BUET</li></ul>',
    ]);

    $this->get('/faculties/'.$person->slug)
        ->assertOk()
        ->assertSee('<strong>distributed systems</strong>', false)
        ->assertSee('<li>Ph.D., BUET</li>', false);
});

it('still shows a biography that was typed as plain text', function () {
    // Everything written before this change is plain text with line breaks in
    // it. A fix that only works for new writing is not a fix.
    $person = facultyMember(['biography' => "First line.\nSecond line."]);

    $this->get('/faculties/'.$person->slug)
        ->assertOk()
        ->assertSee('First line.')
        ->assertSee('Second line.')
        ->assertSee('<br />', false);
});

it('shows formatted responsibilities on an officer profile', function () {
    $person = facultyMember([
        'type' => Person::TYPE_OFFICER,
        'slug' => 'rezaul-karim-officer',
        'responsibilities' => '<ul><li>Admissions</li><li>Examinations</li></ul>',
    ]);

    $this->get('/officers/'.$person->slug)
        ->assertOk()
        ->assertSee('<li>Admissions</li>', false);
});

it('leaves plain the fields that are rendered into a fixed slot', function () {
    // Not every field should take formatting. A search-engine description is
    // read as plain text by the search engine; an excerpt, a tagline and a pull
    // quote are dropped into a card or a heading of a fixed size, and a table or
    // a heading pasted into one of those breaks the layout it sits in rather
    // than enriching it. These stay textareas on purpose.
    $plain = [
        'app/Filament/Resources/People/Schemas/PersonForm.php' => ['meta_description', 'home_quote'],
        'app/Filament/Resources/News/Schemas/NewsForm.php' => ['excerpt', 'meta_description'],
        'app/Filament/Resources/Downloads/Schemas/DownloadForm.php' => ['description'],
        'app/Filament/Resources/Alumni/Schemas/AlumnusForm.php' => ['testimonial'],
    ];

    foreach ($plain as $file => $fields) {
        $source = file_get_contents(base_path($file));

        foreach ($fields as $field) {
            expect($source)->toContain("Textarea::make('{$field}')");
        }
    }
});
