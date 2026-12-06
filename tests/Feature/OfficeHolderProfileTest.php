<?php

use App\Filament\Resources\FacultyMembers\FacultyMemberResource;
use App\Filament\Resources\Officers\OfficerResource;
use App\Filament\Resources\Offices\OfficeResource;
use App\Filament\Resources\Trustees\TrusteeResource;
use App\Models\Person;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

// An office holder — a vice-chancellor, a registrar — has degrees, a career and
// often publications, exactly as a dean does. The profile page has always been
// able to show all of it; for a while only the admin form withheld the fields,
// so those pages could never be filled in. These tests hold both halves in place:
// the fields are offered, and a section with nothing in it never reaches the page.
//
// They also pin the one deliberate exception. A trustee gets a career and
// honours but no degree list and no publications — an editorial line, invisible
// in the template, which would otherwise be easy to erase by accident.

uses(RefreshDatabase::class);

/**
 * The profile headings, matched with their angle brackets so a stray mention of
 * the same word elsewhere on the page cannot stand in for a real section.
 *
 * @return array<int, string>
 */
function profileHeadings(): array
{
    return [
        '>Academic Background<',
        '>Experience<',
        '>Publications<',
        '>Awards &amp; Honours<',
        '>Professional Memberships<',
        '>Biography<',
    ];
}

function superAdminUser(): User
{
    $user = User::create([
        'name' => 'Super Admin',
        'email' => 'super@npiub.edu.bd',
        'password' => Hash::make('secret'),
        'is_active' => true,
    ]);
    $user->assignRole('super_admin');

    return $user;
}

it('offers the academic sections to office holders, not only to faculty', function (string $resource) {
    $this->seed(RolesAndPermissionsSeeder::class);

    $this->actingAs(superAdminUser())->get($resource::getUrl('create'))
        ->assertOk()
        ->assertSee('Academic qualifications')
        ->assertSee('Experience')
        ->assertSee('Research &amp; publications', false)
        ->assertSee('Awards &amp; memberships', false)
        ->assertSee('Google Scholar');
})->with([
    FacultyMemberResource::class,
    OfficerResource::class,
    OfficeResource::class,
]);

it('gives a trustee a career and honours, but not degrees or publications', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    // A board member's standing is the company they run and the honours they
    // hold. A publication list on a governance page would be padding, and the
    // form should not invite it.
    $this->actingAs(superAdminUser())->get(TrusteeResource::getUrl('create'))
        ->assertOk()
        ->assertSee('Experience')
        ->assertSee('Awards &amp; memberships', false)
        ->assertDontSee('Academic qualifications')
        ->assertDontSee('Research &amp; publications', false);
});

it('shows an office holder every section that has content', function () {
    $person = Person::create([
        'type' => Person::TYPE_LEADERSHIP,
        'name' => 'A N Other',
        'slug' => 'a-n-other',
        'position' => 'Vice Chancellor',
        'is_active' => true,
        'home_message' => '<p>Welcome to the university.</p>',
        'biography' => 'A long career in higher education and public service.',
        'education' => [['degree' => 'PhD in Physics', 'institution' => 'University of Dhaka', 'year' => '1998']],
        'work_experience' => [['title' => 'Professor', 'organisation' => 'BUET', 'from' => '2005', 'to' => '2018']],
        'publication_list' => [['title' => 'On teaching physics', 'venue' => 'Journal of Education', 'year' => '2015']],
        'awards_list' => [['title' => 'National Education Award', 'year' => '2019']],
        'memberships' => ['Bangladesh Physical Society'],
    ]);

    $response = $this->get('/offices/'.$person->slug)
        ->assertOk()
        ->assertSee('Message from the Vice Chancellor');

    foreach (profileHeadings() as $heading) {
        $response->assertSee($heading, false);
    }
});

it('hides every empty section on an office holder page', function () {
    $person = Person::create([
        'type' => Person::TYPE_LEADERSHIP,
        'name' => 'A N Other',
        'slug' => 'a-n-other',
        'position' => 'Vice Chancellor',
        'is_active' => true,
        'home_message' => '<p>Welcome to the university.</p>',
    ]);

    $response = $this->get('/offices/'.$person->slug)
        ->assertOk()
        ->assertSee('Message from the Vice Chancellor');

    foreach (profileHeadings() as $heading) {
        $response->assertDontSee($heading, false);
    }
});

it('shows a trustee their career and honours', function () {
    $person = Person::create([
        'type' => Person::TYPE_TRUSTEE,
        'name' => 'A N Other',
        'slug' => 'a-n-other',
        'position' => 'Chairman',
        'is_active' => true,
        'home_message' => '<p>Welcome to the university.</p>',
        'work_experience' => [['title' => 'Managing Director', 'organisation' => 'Meghna Group', 'from' => '1996', 'to' => 'Present']],
        'awards_list' => [['title' => 'Commercially Important Person (CIP)', 'year' => '2018']],
        'memberships' => ['FBCCI'],
    ]);

    $this->get('/faculties/'.$person->slug)
        ->assertOk()
        ->assertSee('Message from the Chairman')
        ->assertSee('>Experience<', false)
        ->assertSee('>Awards &amp; Honours<', false)
        ->assertSee('>Professional Memberships<', false)
        ->assertDontSee('>Academic Background<', false)
        ->assertDontSee('>Publications<', false);
});

it('renders a profile whose tags were imported as objects rather than plain text', function () {
    // The old site stored these columns as whatever JSON it liked. A list of
    // objects reaching a Blade {{ }} throws, which took the page down with a
    // 500 instead of simply showing what it had.
    $person = Person::create([
        'type' => Person::TYPE_LEADERSHIP,
        'name' => 'Imported Vice Chancellor',
        'slug' => 'imported-vice-chancellor',
        'position' => 'Vice Chancellor',
        'is_active' => true,
        'research_interests' => [['name' => 'Power Systems']],
        'memberships' => [['body' => 'IEB']],
        // No longer read by the page at all: the old format is not carried
        // into the new one, it is cleared and typed in again properly.
        'degrees' => [['degree' => 'PhD', 'institution' => 'BUET', 'year' => '2010']],
    ]);

    $this->get($person->profileUrl())
        ->assertOk()
        ->assertSee('Power Systems')
        ->assertSee('IEB')
        ->assertDontSee('PhD · BUET · 2010');
});

it('offers an officer the job title and department their page displays', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    // The profile prints "designation, or position if there is none", and the
    // specialisation line under it, for every kind of person — but both were
    // offered to faculty alone, so an officer's own job title appeared on the
    // site with nowhere in the panel to correct it.
    $this->actingAs(superAdminUser())->get(OfficerResource::getUrl('create'))
        ->assertOk()
        ->assertSee('Designation')
        ->assertSee('Area of responsibility')
        ->assertSee('Department');
});
