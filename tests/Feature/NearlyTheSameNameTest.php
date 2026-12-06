<?php

use App\Models\Page;
use App\Models\Person;
use App\Support\NameKey;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * Every check on repeated names grouped on the name exactly, so a slip of the
 * fingers hid a pair completely. "Kartik Chnadra Mondal", who directs the
 * IQAC, and "Kartik Chandra Mondal", who teaches Computer Science, are one man
 * and were never once reported together — the university found him by eye. Nor
 * were "F.M.A. Salam" and "F M A Salam", nor "Engr. Mohammad Faruk Hossain"
 * and "Engr. Mohammod Faruque Hossain".
 */
it('sees through a typo, a missing stop and a transliteration', function (string $a, string $b) {
    expect(NameKey::close(NameKey::of($a), NameKey::of($b)))
        ->toBeTrue($a.' and '.$b.' were not put together');
})->with([
    // Two letters transposed. No table of spellings will ever hold this one.
    ['Kartik Chnadra Mondal', 'Kartik Chandra Mondal'],
    // The stops in a set of initials.
    ['F.M.A. Salam', 'F M A Salam'],
    // Two transliterations of the same two Bengali names.
    ['Engr. Mohammad Faruk Hossain', 'Engr. Mohammod Faruque Hossain'],
    // An honorific gained or dropped.
    ['Prof. Dr. Forhad Hossain', 'Dr. Forhad Hossain'],
]);

it('leaves people who merely share a surname apart', function (string $a, string $b) {
    // The university's own roster, which is where a loose rule would do its
    // damage: eighty people, many of them Md. Something Islam.
    expect(NameKey::close(NameKey::of($a), NameKey::of($b)))
        ->toBeFalse($a.' and '.$b.' were wrongly put together');
})->with([
    ['Engr. Md. Asif Idris', 'Engr. Mohammad Arafat Idris'],
    ['Md. Asad Mia', 'Md. Juwel Rana'],
    ['Mahadev Kundu', 'Aurnob Kundu'],
    ['Md. Zakir Hossain', 'Md. Milon Hossain'],
    ['Engr. Md. Tariqul Islam', 'Engr. Md. Zahidul Islam'],
    ['Suman Biswas', 'Shounak Karmakar'],
    ['Amin Bin Bakhtier', 'Anwar Hossion'],
    ['Shohag Miah', 'Zahid Hasan'],
]);

it('names the pair a spelling difference had been hiding', function () {
    $office = Page::create([
        'title' => 'Institutional Quality Assurance Cell (IQAC)', 'slug' => 'iqac-near',
        'menu_group' => Page::GROUP_OFFICES, 'is_published' => true,
    ]);

    Person::create([
        'name' => 'Kartik Chandra Mondal', 'slug' => 'kartik-a', 'type' => Person::TYPE_FACULTY,
        'position' => 'Assistant Professor', 'is_active' => true,
    ]);
    Person::create([
        'name' => 'Kartik Chnadra Mondal', 'slug' => 'kartik-b', 'type' => Person::TYPE_OFFICER,
        'position' => 'Director, IQAC', 'office_page_id' => $office->id, 'is_active' => true,
    ]);

    $this->artisan('npiub:audit')
        ->expectsOutputToContain('NEARLY THE SAME NAME')
        ->expectsOutputToContain('Kartik Chnadra Mondal')
        ->assertSuccessful();
});

it('changes nothing, because two people really can share a name', function () {
    Person::create(['name' => 'Kartik Chandra Mondal', 'slug' => 'k-a', 'type' => Person::TYPE_FACULTY, 'position' => 'Lecturer', 'is_active' => true]);
    Person::create(['name' => 'Kartik Chnadra Mondal', 'slug' => 'k-b', 'type' => Person::TYPE_OFFICER, 'position' => 'Director', 'is_active' => true]);

    $this->artisan('npiub:audit')->assertSuccessful();

    expect(Person::count())->toBe(2)
        ->and(Person::whereNotNull('same_person_id')->count())->toBe(0);
});

it('says nothing when every name stands on its own', function () {
    Person::create(['name' => 'Mahadev Kundu', 'slug' => 'mk', 'type' => Person::TYPE_TRUSTEE, 'position' => 'Vice-Chairman', 'is_active' => true]);
    Person::create(['name' => 'Aurnob Kundu', 'slug' => 'ak', 'type' => Person::TYPE_TRUSTEE, 'position' => 'Member', 'is_active' => true]);

    $this->artisan('npiub:audit')
        ->doesntExpectOutputToContain('NEARLY THE SAME NAME')
        ->assertSuccessful();
});

it('keeps two men whose names are two edits apart apart', function () {
    // Measured across the whole name, edit distance paired these two off the
    // university's own roster: once the honorifics go they are "ali idris" and
    // "asif idris". They are two different men, and two of the university's
    // trustees. The comparison is per word for this reason.
    expect(NameKey::close(
        NameKey::of('Freedom Fighter Engr. Md. Idris Ali'),
        NameKey::of('Engr. Md. Asif Idris'),
    ))->toBeFalse();
});
