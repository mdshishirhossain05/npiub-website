<?php

use App\Filament\Resources\Pages\Pages\EditPage;
use App\Models\Page;
use App\Models\User;
use App\Support\IconChoices;
use Database\Seeders\PageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

/**
 * Thirty of the university's sixty-three pages could not be saved at all.
 *
 * Two vocabularies were in use for one field: the seeder wrote Filament's enum
 * spelling, "OutlinedIdentification", and the icon picker offers Heroicon's
 * own, "identification". A Select refuses a value that is not among its
 * options, so opening one of those pages, changing a title and pressing Save
 * produced a validation error on a field the editor had never touched.
 *
 * It is very likely how two office pages came back empty twice — somebody
 * editing a page that will not save, trying again, and the content going with
 * it. Nothing in the audit could see it: the data was well formed, the site
 * drew it correctly, and only the panel objected.
 */
function pageEditor(): User
{
    $user = User::factory()->create(['is_active' => true]);
    $role = Role::firstOrCreate(['name' => 'editor', 'guard_name' => 'web']);
    $role->givePermissionTo(Permission::firstOrCreate(['name' => 'manage_content', 'guard_name' => 'web']));
    $user->assignRole($role);

    return $user;
}

it('saves a seeded page without touching anything on it', function () {
    $this->actingAs(pageEditor());
    $this->seed(PageSeeder::class);

    foreach (Page::query()->whereNotNull('icon')->get() as $page) {
        $before = $page->content;

        Livewire::test(EditPage::class, ['record' => $page->getRouteKey()])
            ->call('save')
            ->assertHasNoErrors();

        // The words, not the bytes. The editor writes its own canonical HTML —
        // a list item comes back as <li><p>…</p></li> — and that is a
        // re-spelling of the same document, not a loss. What must never happen
        // is what did happen twice: a page coming back empty.
        $after = DB::table('pages')->where('id', $page->id)->value('content');

        $words = fn (?string $html): string => Str::of(html_entity_decode(strip_tags((string) $html)))
            ->squish()->toString();

        expect($words($after))->toBe($words($before),
            $page->slug.' lost its content on an untouched save');
    }
});

it('offers every icon the site actually uses', function () {
    $this->seed(PageSeeder::class);

    $offered = IconChoices::names();

    $unofferable = Page::query()->whereNotNull('icon')->pluck('icon')->unique()
        ->reject(fn (string $icon): bool => in_array($icon, $offered, true))
        ->values()->all();

    expect($unofferable)->toBe([], 'the picker cannot offer these, so pages holding them cannot be saved: '
        .implode(', ', $unofferable));
});

it('translates the name a page was stored under into the one the picker offers', function () {
    expect(IconChoices::fromLegacy('OutlinedIdentification'))->toBe('identification')
        ->and(IconChoices::fromLegacy('OutlinedChatBubbleLeftRight'))->toBe('chat-bubble-left-right')
        ->and(IconChoices::fromLegacy('OutlinedAcademicCap'))->toBe('academic-cap')
        // Already right, and left alone.
        ->and(IconChoices::fromLegacy('shield-check'))->toBe('shield-check')
        // Nothing of that name exists, so the field is emptied rather than
        // left holding something the panel will not accept.
        ->and(IconChoices::fromLegacy('OutlinedNoSuchIcon'))->toBeNull()
        ->and(IconChoices::fromLegacy('something-else'))->toBeNull()
        ->and(IconChoices::fromLegacy(null))->toBeNull();
});

it('draws every icon it offers', function () {
    // A name the picker offers but the icon set does not have would throw when
    // the dropdown is opened, which is a worse failure than the one this fixes.
    foreach (IconChoices::names() as $name) {
        expect(file_exists(base_path('vendor/blade-ui-kit/blade-heroicons/resources/svg/o-'.$name.'.svg')))
            ->toBeTrue($name.' is offered but there is no such heroicon');
    }
});
