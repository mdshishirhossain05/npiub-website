<?php

use App\Models\Person;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * The home page put words in the Vice-Chancellor's mouth.
 *
 * The controller was careful: where a leader had written no message it
 * returned null, and said so in its docblock. The template then undid that
 * with a fallback of its own —
 *
 *     'At NPI University of Bangladesh, we combine academic rigour with
 *      practical skill and ethical grounding…'
 *
 * — printed under a real person's name, their real title and their
 * photograph, on the front page of the university they run. Nobody wrote it.
 * A reader, a journalist or the person themselves had no way to tell it from
 * something they had said.
 *
 * The section is headed "Messages from Our Leadership". A leader who has not
 * written one is simply not in it, and if neither has, it does not appear.
 */
function leaderWithMessage(string $name, string $slug, string $position, ?string $message): Person
{
    // The home page draws the Vice-Chancellor out of the leadership list and
    // the Chairman out of the trustees, which is why the type follows the post.
    return Person::create([
        'type' => $position === 'Chairman' ? Person::TYPE_TRUSTEE : Person::TYPE_LEADERSHIP,
        'name' => $name,
        'slug' => $slug,
        'position' => $position,
        'home_message' => $message,
        'is_active' => true,
    ]);
}

it('prints no message for a leader who has not written one', function () {
    leaderWithMessage('Prof. Dr. Silent VC', 'speaks-vc', 'Vice-Chancellor', null);

    $html = $this->get('/')->assertOk()->getContent();

    expect($html)->not->toContain('we combine academic rigour')
        ->and($html)->not->toContain('It is my privilege to welcome you to NPI University of Bangladesh');
});

it('keeps the invented wording out of the template for good', function () {
    // The fallback lived in the Blade file, where no controller could stop it.
    $home = file_get_contents(resource_path('views/pages/home.blade.php'));

    expect($home)->not->toContain('defaultMsg')
        ->and($home)->not->toContain('we combine academic rigour')
        ->and($home)->not->toContain('Our Board of Trustees is committed to building');
});

it('shows the message of a leader who has written one', function () {
    leaderWithMessage(
        'Prof. Dr. A Writer',
        'speaks-writer',
        'Vice-Chancellor',
        'This university was founded to serve Manikganj, and it still does.',
    );

    $html = $this->get('/')->assertOk()->getContent();

    expect($html)->toContain('This university was founded to serve Manikganj')
        ->and($html)->toContain('From the Vice-Chancellor');
});

it('leaves the whole section away when nobody has written anything', function () {
    leaderWithMessage('Prof. Dr. Quiet One', 'speaks-quiet', 'Vice-Chancellor', null);

    expect($this->get('/')->getContent())
        ->not->toContain('lead-msg-body')
        ->not->toContain('Messages from Our Leadership');
});

it('puts the home page on the same two measures as every other page', function () {
    // Twenty-four page templates moved onto .wrap; the home page kept nine
    // copies of mx-auto max-w-[1200px] px-6, which is the same 1200 with a
    // flat gutter instead of one that scales.
    $home = file_get_contents(resource_path('views/pages/home.blade.php'));

    expect($home)->not->toContain('max-w-[1200px]')
        ->and(substr_count($home, 'class="wrap'))->toBeGreaterThan(0);
});
