<?php

use App\Models\Department;
use App\Models\Download;
use App\Models\Faculty;
use App\Models\Person;
use App\Models\Program;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

// The two rules that make this safe to run on the real data: it writes only
// where a field is empty, and it puts no invented claim on a real person's
// page. Everything below is one of those two rules, or the undo that makes
// running it a decision nobody has to live with.

beforeEach(function () {
    @unlink(storage_path('app/npiub-demo-content.json'));
});

function demoFaculty(): Faculty
{
    return Faculty::create(['name' => 'Faculty of Engineering', 'slug' => 'engineering', 'short_name' => 'Engineering', 'is_active' => true]);
}

function demoDepartment(Faculty $faculty): Department
{
    return Department::create([
        'name' => 'Computer Science & Engineering', 'slug' => 'cse', 'short_name' => 'CSE',
        'faculty_id' => $faculty->id, 'is_active' => true,
    ]);
}

it('writes nothing without --apply', function () {
    $faculty = demoFaculty();

    $this->artisan('npiub:demo-content')->assertSuccessful();

    expect($faculty->fresh()->dean_quote)->toBeNull()
        ->and(Person::count())->toBe(0);
});

it('fills the empty sections of a faculty, department and programme', function () {
    $faculty = demoFaculty();
    $department = demoDepartment($faculty);
    $programme = Program::create([
        'name' => 'BSc in Computer Science & Engineering', 'slug' => 'bsc-cse',
        'department_id' => $department->id, 'is_active' => true,
    ]);

    $this->artisan('npiub:demo-content --apply')->assertSuccessful();

    expect($faculty->fresh()->dean_quote)->toContain('Sample')
        ->and($faculty->fresh()->dean_message)->toContain('Sample')
        ->and($department->fresh()->fee_structure)->toContain('Sample')
        ->and($department->fresh()->scholarship_info)->toContain('Sample')
        ->and($programme->fresh()->curriculum)->toContain('Sample')
        ->and($programme->fresh()->career_prospects)->toContain('Sample')
        ->and($programme->fresh()->admission_requirements)->toContain('Sample')
        ->and($programme->fresh()->seats)->not->toBeNull();
});

it('never overwrites something somebody has already written', function () {
    $faculty = demoFaculty();
    $faculty->forceFill(['dean_quote' => 'We teach engineers to build.'])->save();

    $this->artisan('npiub:demo-content --apply')->assertSuccessful();

    expect($faculty->fresh()->dean_quote)->toBe('We teach engineers to build.');
});

it('gives each department a sample teacher whose profile shows every section', function () {
    $faculty = demoFaculty();
    demoDepartment($faculty);

    $this->artisan('npiub:demo-content --apply')->assertSuccessful();

    $person = Person::where('type', Person::TYPE_FACULTY)->where('name', 'like', '%Sample Professor%')->first();

    expect($person)->not->toBeNull()
        ->and($person->slug)->toBe('prof-dr-sample-professor-cse-cse');

    $this->get($person->profileUrl())
        ->assertOk()
        ->assertSee('fprof-h">Academic Background<', false)
        ->assertSee('fprof-h">Experience<', false)
        ->assertSee('fprof-h">Publications<', false)
        ->assertSee('fprof-h">Awards &amp; Honours<', false)
        ->assertSee('fprof-h">Professional Memberships<', false);
});

it('puts a sample dean only on a faculty that has none', function () {
    $faculty = demoFaculty();
    $other = Faculty::create(['name' => 'Faculty of Business Studies', 'slug' => 'business', 'is_active' => true]);

    $realDean = Person::create([
        'type' => Person::TYPE_FACULTY, 'name' => 'Prof. Dr. K.M. Formuzul Haque',
        'slug' => 'formuzul-haque', 'position' => 'Professor', 'is_active' => true,
    ]);
    $other->forceFill(['dean_person_id' => $realDean->id])->save();

    $this->artisan('npiub:demo-content --apply')->assertSuccessful();

    expect($faculty->fresh()->dean_person_id)->not->toBeNull()
        ->and($faculty->fresh()->dean->name)->toContain('Sample Dean')
        // The real dean keeps their faculty, and gains no invented credentials.
        ->and($other->fresh()->dean_person_id)->toBe($realDean->id)
        ->and($realDean->fresh()->education)->toBeNull()
        ->and($realDean->fresh()->publication_list)->toBeNull();
});

it('takes every field back again with --undo', function () {
    $faculty = demoFaculty();
    $department = demoDepartment($faculty);

    $this->artisan('npiub:demo-content --apply')->assertSuccessful();
    expect($department->fresh()->fee_structure)->not->toBeNull();

    $this->artisan('npiub:demo-content --undo')->assertSuccessful();

    expect($department->fresh()->fee_structure)->toBeNull()
        ->and($faculty->fresh()->dean_quote)->toBeNull()
        ->and(Person::where('name', 'like', '%Sample%')->count())->toBe(0);
});

it('leaves alone a field that was written over with real text before the undo', function () {
    $faculty = demoFaculty();

    $this->artisan('npiub:demo-content --apply')->assertSuccessful();

    // Somebody replaced the placeholder with the Dean's real words.
    $faculty->forceFill(['dean_quote' => 'Engineering is a public trust.'])->save();

    $this->artisan('npiub:demo-content --undo')->assertSuccessful();

    expect($faculty->fresh()->dean_quote)->toBe('Engineering is a public trust.');
});

it('says why it did nothing when everything is already filled', function () {
    $faculty = demoFaculty();
    demoDepartment($faculty);

    $this->artisan('npiub:demo-content --apply')->assertSuccessful();

    // The second run is meant to do nothing. Somebody reading the output has
    // to be able to tell that apart from a run that failed.
    $this->artisan('npiub:demo-content --apply')
        ->expectsOutputToContain('Nothing to fill')
        ->expectsOutputToContain('Left alone')
        ->assertSuccessful();
});

it('gives the downloads page real files rather than dead links', function () {
    Storage::fake('public');

    $this->artisan('npiub:demo-content --apply')->assertSuccessful();

    $downloads = Download::all();

    // A row without a file is not a demonstration of that page: the link falls
    // back to "#", and the format and size beside the title are both blank.
    expect($downloads)->not->toBeEmpty();

    foreach ($downloads as $download) {
        $file = $download->getFirstMedia('file');

        expect($file)->not->toBeNull()
            ->and($file->file_name)->toEndWith('.pdf');
    }
});

it('takes the sample downloads away again with --undo', function () {
    Storage::fake('public');

    $this->artisan('npiub:demo-content --apply')->assertSuccessful();
    expect(Download::count())->toBeGreaterThan(0);

    $this->artisan('npiub:demo-content --undo')->assertSuccessful();

    expect(Download::count())->toBe(0);
});
