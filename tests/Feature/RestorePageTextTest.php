<?php

use App\Models\Page;
use Database\Seeders\PageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

/**
 * All ten of the university's office pages were found with an empty content
 * box on the live site — the Vice-Chancellor's, the Registrar's, the
 * Controller's, the Library's, every one — which is what they meant in saying
 * the text about each office used to be there and was gone. Those pages showed
 * a holder's card and a staff grid and nothing to say what the office is for.
 *
 * The text was never lost from the codebase: the seeder holds a description
 * for each. But the seeder does not run on deploy, and running it does far
 * more than restore a description — it rewrites every page's title, excerpt,
 * menu position and published state from the file.
 */
beforeEach(function () {
    $this->seed(PageSeeder::class);
});

it('puts the description back on an office page whose box is empty', function () {
    DB::table('pages')->whereIn('slug', ['office-vice-chancellor', 'office-registrar'])
        ->update(['content' => null]);

    $this->artisan('npiub:restore-page-text', ['--apply' => true])->assertSuccessful();

    foreach (['office-vice-chancellor', 'office-registrar'] as $slug) {
        expect(mb_strlen(strip_tags((string) Page::where('slug', $slug)->value('content'))))
            ->toBeGreaterThan(150, $slug.' is still empty');
    }
});

it('writes the content box and nothing else', function () {
    // Running the seeder would have restored the text and also taken back the
    // title the university chose and republished what they took down. That is
    // the reason this command exists rather than "just run the seeder".
    DB::table('pages')->where('slug', 'library')->update([
        'content' => null,
        'title' => 'Our Library',
        'excerpt' => 'Our own words.',
        'is_published' => false,
        'sort_order' => 99,
    ]);

    $this->artisan('npiub:restore-page-text', ['--apply' => true])->assertSuccessful();

    $page = Page::where('slug', 'library')->first();

    expect($page->title)->toBe('Our Library')
        ->and($page->excerpt)->toBe('Our own words.')
        ->and($page->is_published)->toBeFalse()
        ->and($page->sort_order)->toBe(99)
        ->and(strip_tags((string) $page->content))->toContain('Central Library');
});

it('never writes over something the university has written', function () {
    $theirs = '<p>The Registrar keeps the university’s records. Written by us.</p>';

    DB::table('pages')->where('slug', 'office-registrar')->update(['content' => $theirs]);

    $this->artisan('npiub:restore-page-text', ['--apply' => true])->assertSuccessful();

    expect(Page::where('slug', 'office-registrar')->value('content'))->toBe($theirs);
});

it('replaces the auto-generated promise as well as an empty box', function () {
    DB::table('pages')->where('slug', 'ict-cell')->update([
        'content' => '<p>Content for “ICT Cell” will be published soon. This page is managed from the admin panel.</p>',
    ]);

    $this->artisan('npiub:restore-page-text', ['--apply' => true])->assertSuccessful();

    expect(Page::where('slug', 'ict-cell')->value('content'))
        ->not->toContain('will be published soon');
});

it('writes nothing without --apply', function () {
    DB::table('pages')->where('slug', 'library')->update(['content' => null]);

    $this->artisan('npiub:restore-page-text')
        ->expectsOutputToContain('library')
        ->assertSuccessful();

    expect(Page::where('slug', 'library')->value('content'))->toBeNull();
});
