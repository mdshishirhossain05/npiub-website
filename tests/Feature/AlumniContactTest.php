<?php

use App\Models\Alumnus;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * An alumnus's WhatsApp number sat in the panel beside their email, their
 * Facebook and their LinkedIn, under a section headed "Contact & visibility",
 * and was the only one of the four that reached no page. Somebody typed it in
 * and it went nowhere.
 */
it('shows the WhatsApp number an editor entered, beside the other three', function () {
    $alumnus = Alumnus::create([
        'name' => 'A Graduate',
        'slug' => 'alum-contact',
        'whatsapp' => '01700-000000',
        'email' => 'graduate@example.com',
        'linkedin' => 'https://www.linkedin.com/in/a-graduate',
        'is_active' => true,
    ]);

    $html = $this->get('/alumni/'.$alumnus->slug)->assertOk()->getContent();

    expect($html)->toContain('https://wa.me/8801700000000')
        ->and($html)->toContain('WhatsApp')
        ->and($html)->toContain('mailto:graduate@example.com')
        ->and($html)->toContain('linkedin.com/in/a-graduate');
});

it('adds no link for a number that is not there', function () {
    $alumnus = Alumnus::create([
        'name' => 'Another Graduate',
        'slug' => 'alum-no-contact',
        'is_active' => true,
    ]);

    expect($this->get('/alumni/'.$alumnus->slug)->assertOk()->getContent())
        ->not->toContain('wa.me')
        ->not->toContain('WhatsApp');
});

/**
 * Having made the number reach a page, the admin panel then owed the editor an
 * honest account of where it went.
 *
 * The test above is the proof of what this field does: a number typed into it
 * leaves as wa.me/8801700000000 on an open, indexable page — somebody's
 * personal mobile. Of the four fields in that panel, three are things a person
 * publishes on purpose and this one usually is not. The field carried no label
 * of its own and no note, under a heading, "Contact & visibility", that reads
 * as though visibility were being controlled somewhere.
 *
 * There is no per-field switch here and this does not add one: is_active
 * publishes or withholds the whole profile. What it adds is the sentence that
 * lets the university decide, which is the part that was missing.
 */
it('warns the editor that the WhatsApp number is published', function () {
    $form = file_get_contents(app_path('Filament/Resources/Alumni/Schemas/AlumnusForm.php'));

    expect($form)->toContain("->label('WhatsApp number')")
        ->and($form)->toMatch('/whatsapp.{0,400}helperText\(.Shown publicly/s')
        // And it says what to do when nobody has asked them.
        ->and($form)->toContain('unless they have agreed to that.');
});
