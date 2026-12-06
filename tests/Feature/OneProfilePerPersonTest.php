<?php

use App\Filament\Resources\People\Schemas\PersonForm;
use App\Models\Department;
use App\Models\Page;
use App\Models\Person;
use App\Support\Picture;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * Kartik Chandra Mondal teaches, and he directs the IQAC. A record carries one
 * type and the type decides which list somebody appears in, so he needs two
 * records or he disappears from one of the two lists. That much was right.
 *
 * What was wrong is what it did to him. Two records meant two profile pages:
 * opened from Faculty Members he had his degrees and his publications, opened
 * from the IQAC he had an office and little else. Same man, two accounts of
 * him, and nothing on either page to say the other existed. Their data has at
 * least nine such people.
 */
function twoPosts(): array
{
    $department = Department::create(['name' => 'Computer Science', 'slug' => 'cse-two-posts', 'is_active' => true]);

    $office = Page::create([
        'title' => 'Institutional Quality Assurance Cell (IQAC)', 'slug' => 'iqac-two-posts',
        'menu_group' => Page::GROUP_OFFICES, 'is_published' => true,
    ]);

    $teacher = Person::create([
        'name' => 'Kartik Chandra Mondal', 'slug' => 'kartik-teacher', 'type' => Person::TYPE_FACULTY,
        'position' => 'Assistant Professor', 'department_id' => $department->id,
        'biography' => 'His degrees and his publications are on this record.', 'is_active' => true,
    ]);

    $director = Person::create([
        'name' => 'Kartik Chnadra Mondal', 'slug' => 'kartik-director', 'type' => Person::TYPE_OFFICER,
        'position' => 'Director, IQAC', 'office_page_id' => $office->id, 'is_office_head' => true,
        'same_person_id' => $teacher->id, 'is_active' => true,
    ]);

    return [$teacher, $director, $office, $department];
}

it('sends every link about one person to the same page', function () {
    [$teacher, $director] = twoPosts();

    // The card in the IQAC leads to the page that has everything on it, not to
    // the half of him that the IQAC happens to hold.
    expect($director->profileUrl())->toBe($teacher->profileUrl())
        ->and($director->profileUrl())->toEndWith('/faculties/kartik-teacher');
});

it('keeps the other address working, and takes it to the one page', function () {
    [$teacher, $director] = twoPosts();

    $this->get('/officers/'.$director->slug)
        ->assertStatus(301)
        ->assertRedirect($teacher->profileUrl());
});

it('shows every post the person holds on that one page', function () {
    [$teacher, , $office] = twoPosts();

    $this->get($teacher->profileUrl())
        ->assertOk()
        ->assertSee('Assistant Professor')
        ->assertSee('Director, IQAC')
        ->assertSee($office->title);
});

it('leaves them in both lists, which is why there are two records', function () {
    [$teacher, $director, $office] = twoPosts();

    // Still the head of the office, on the office's own page.
    expect($office->fresh()->headPerson?->id)->toBe($director->id);

    // And still a teacher in the teaching directory.
    expect(Person::where('type', Person::TYPE_FACULTY)->pluck('id')->all())->toContain($teacher->id);
});

it('does not follow a chain, so a mistake cannot send a reader in a circle', function () {
    $a = Person::create(['name' => 'A', 'slug' => 'circle-a', 'type' => Person::TYPE_FACULTY, 'position' => 'Lecturer', 'is_active' => true]);
    $b = Person::create(['name' => 'A', 'slug' => 'circle-b', 'type' => Person::TYPE_OFFICER, 'position' => 'Officer', 'is_active' => true, 'same_person_id' => $a->id]);

    $a->forceFill(['same_person_id' => $b->id])->save();

    // One hop each, and neither resolves past the other.
    expect($a->fresh()->canonical()->id)->toBe($b->id)
        ->and($b->fresh()->canonical()->id)->toBe($a->id);

    // And both pages still answer rather than looping until the browser gives up.
    $this->get('/faculties/circle-a')->assertStatus(301);
});

it('stands alone when the record it pointed at is gone', function () {
    [$teacher, $director] = twoPosts();

    $teacher->forceDelete();

    expect($director->fresh()->canonical()->id)->toBe($director->id);

    $this->get($director->fresh()->profileUrl())->assertOk();
});

it('offers only records that are nobody else’s other half', function () {
    // Pointing at a record that already points somewhere makes a chain, and a
    // chain can be bent into a circle.
    [$teacher, $director] = twoPosts();

    $options = PersonForm::class;

    expect(class_exists($options))->toBeTrue();

    $form = file_get_contents(app_path('Filament/Resources/People/Schemas/PersonForm.php'));

    expect($form)->toContain("Select::make('same_person_id')")
        ->and($form)->toContain('->whereNull(\'same_person_id\')')
        ->and($director->same_person_id)->toBe($teacher->id);
});

it('does not spin for ever when two records point at each other', function () {
    // The borrowed photograph called this method again on the other record,
    // which had none either, which called it back — round and round until the
    // process died and took the page with it. The same trap profileUrl() was
    // caught in, missed here because a photograph is fetched somewhere else.
    $a = Person::create(['name' => 'A', 'slug' => 'pic-a', 'type' => Person::TYPE_FACULTY, 'position' => 'Lecturer', 'is_active' => true]);
    $b = Person::create(['name' => 'A', 'slug' => 'pic-b', 'type' => Person::TYPE_OFFICER, 'position' => 'Officer', 'is_active' => true, 'same_person_id' => $a->id]);

    $a->forceFill(['same_person_id' => $b->id])->save();

    expect(Picture::from($a->fresh(), 'photo'))->toBeNull()
        ->and(Picture::from($b->fresh(), 'photo'))->toBeNull();

    $this->get('/faculties/pic-a')->assertStatus(301);
});

it('lends its photograph to the record that has none', function () {
    // The portrait is uploaded to one of the two records, so the same man had
    // his face among the faculty and a grey box of initials at the IQAC.
    [$teacher, $director] = twoPosts();

    $file = sys_get_temp_dir().'/kartik.png';
    file_put_contents($file, base64_decode(
        'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg=='
    ));

    $teacher->addMedia($file)->preservingOriginal()->toMediaCollection('photo');

    expect(Picture::from($director->fresh(), 'photo'))->not->toBeNull()
        ->and(Picture::from($director->fresh(), 'photo'))
        ->toBe(Picture::from($teacher->fresh(), 'photo'));
});

it('never passes over a photograph uploaded to the record itself', function () {
    [$teacher, $director] = twoPosts();

    $file = sys_get_temp_dir().'/kartik-own.png';
    file_put_contents($file, base64_decode(
        'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg=='
    ));

    $teacher->addMedia($file)->preservingOriginal()->toMediaCollection('photo');
    $director->addMedia($file)->preservingOriginal()->toMediaCollection('photo');

    expect(Picture::from($director->fresh(), 'photo'))
        ->not->toBe(Picture::from($teacher->fresh(), 'photo'));
});
