<?php

use App\Models\Page;
use App\Support\OfficeNames;
use Database\Seeders\PageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

/** The same exact-match rename the migration performs. */
function renameOffices(): void
{
    foreach (OfficeNames::RENAMED as $slug => $name) {
        $changes = ['title' => $name['now'], 'updated_at' => now()];

        if (isset($name['excerpt'])) {
            $changes['excerpt'] = $name['excerpt'];
        }

        DB::table('pages')->where('slug', $slug)->where('title', $name['was'])->update($changes);
    }
}

it('names an office after the office, not after its director', function () {
    $this->seed(PageSeeder::class);

    foreach (OfficeNames::RENAMED as $slug => $name) {
        expect(Page::where('slug', $slug)->value('title'))->toBe($name['now']);
    }

    // A heading that repeats the holder's job title is the fault this fixes.
    foreach (['Director, IQAC', 'Director, Finance & Accounts (F&A)'] as $jobTitle) {
        expect(Page::where('menu_group', Page::GROUP_OFFICES)->pluck('title')->all())
            ->not->toContain($jobTitle);
    }
});

it('says the same thing in the title and in the body', function () {
    // Each page's own text already used the office's proper name while the
    // title used the director's, so the page argued with its own heading.
    $this->seed(PageSeeder::class);

    $iqac = Page::where('slug', 'iqac')->first();

    expect($iqac->title)->toBe('Institutional Quality Assurance Cell (IQAC)')
        ->and($iqac->content)->toContain('Institutional Quality Assurance Cell (IQAC)')
        // And the excerpt no longer repeats the title word for word.
        ->and($iqac->excerpt)->not->toBe($iqac->title.'.');

    expect(Page::where('slug', 'office-controller')->value('content'))
        ->toContain('Office of the Controller of Examinations');
});

it('renames a site that already shipped with the old titles', function () {
    $this->seed(PageSeeder::class);

    foreach (OfficeNames::RENAMED as $slug => $name) {
        DB::table('pages')->where('slug', $slug)->update(['title' => $name['was']]);
    }

    renameOffices();

    foreach (OfficeNames::RENAMED as $slug => $name) {
        expect(Page::where('slug', $slug)->value('title'))->toBe($name['now']);
    }
});

it('leaves a title the university has chosen itself alone', function () {
    $this->seed(PageSeeder::class);

    DB::table('pages')->where('slug', 'iqac')->update(['title' => 'IQAC Office']);

    renameOffices();

    expect(Page::where('slug', 'iqac')->value('title'))->toBe('IQAC Office');
});

it('keeps every slug, so no link breaks', function () {
    $this->seed(PageSeeder::class);

    foreach (array_keys(OfficeNames::RENAMED) as $slug) {
        $this->get('/'.$slug)->assertOk();
    }
});
