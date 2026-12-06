<?php

use App\Models\Page;
use App\Support\GovernanceCopy;
use Database\Seeders\SiteSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(SiteSeeder::class);
});

/** The same exact-match update the migration performs. */
function governanceMigration(): void
{
    foreach (GovernanceCopy::PAGES as $slug => $copy) {
        DB::table('pages')->where('slug', $slug)->where('content', $copy['was'])
            ->update(['content' => $copy['now'], 'updated_at' => now()]);
    }
}

it('does not print a promise above the members it is already listing', function () {
    // "The members of the Board of Trustees will be listed here." was the
    // first line of a page listing seventeen of them.
    $html = $this->get('/board-of-trustees')->assertOk()->getContent();

    expect($html)->not->toContain('will be listed here');
});

it('gives the Syndicate and the Academic Council a page rather than a sentence', function () {
    // Both are in the About menu, one click from the front page, and both held
    // a single sentence promising content — under a heading, a breadcrumb and
    // a section menu, with nothing beside them.
    foreach (['syndicate' => 'principal executive body', 'academic-council' => 'principal academic authority'] as $slug => $phrase) {
        $this->get('/'.$slug)->assertOk()
            ->assertSee($phrase, false)
            ->assertDontSee('will be listed here');

        expect(mb_strlen(strip_tags((string) Page::where('slug', $slug)->value('content'))))
            ->toBeGreaterThan(300, $slug.' still has almost nothing on it');
    }
});

it('replaces the promise on a site that already shipped with it', function () {
    // The sites already running hold the original sentence, so the migration
    // has to recognise it exactly as it was seeded.
    foreach (GovernanceCopy::PAGES as $slug => $copy) {
        DB::table('pages')->where('slug', $slug)->update(['content' => $copy['was']]);
    }

    governanceMigration();

    foreach (GovernanceCopy::PAGES as $slug => $copy) {
        expect(Page::where('slug', $slug)->value('content'))->toBe($copy['now']);
    }
});

it('leaves a page the university has already written alone', function () {
    // The match is the whole body, exactly. Anything edited does not match.
    $theirs = '<p>Our own Syndicate page, written by us.</p>';

    DB::table('pages')->where('slug', 'syndicate')->update(['content' => $theirs]);

    governanceMigration();

    expect(Page::where('slug', 'syndicate')->value('content'))->toBe($theirs);
});

it('describes the body and not the people in it', function () {
    // A description that named members would go out of date the moment one
    // changed, and would be a claim about a real person written by a machine.
    foreach (GovernanceCopy::PAGES as $slug => $copy) {
        foreach (['Prof.', 'Dr.', 'Engr.', 'Md.', 'Chairman is', 'Vice-Chairman is'] as $naming) {
            expect($copy['now'])->not->toContain($naming, $slug.' names a person');
        }
    }
});
