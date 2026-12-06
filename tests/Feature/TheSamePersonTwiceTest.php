<?php

use App\Models\Menu;
use App\Models\MenuItem;
use App\Models\Person;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

/**
 * Two things the owner asked about, which turn out to be one thing.
 *
 * Somebody who sits on the Academic Council and also holds a post needs a
 * record in each list, or they drop out of one of them. The panel has had a
 * field for that since the Advisory Body was built — "The same person as" —
 * and it already borrows the photograph. What it did not do was fill in the
 * name. It asked the admin to type it again, and warned them, in help text,
 * to "spell the name the same way in both".
 *
 * That warning is not a safeguard. The site already shows it failing, in the
 * two tables the owner pointed at:
 *
 *   Academic Council : Prof. Dr. Md. Forhad Hossain      — Vice-Chancellor
 *   Syndicate        : Professor Dr. Md. Farhad Hossain  — Vice-Chancellor
 *
 *   Academic Council : Prof. Dr. K.M. Formuzul Haque     — Dean, Engineering
 *   Syndicate        : Freedom Fighter Professor Dr. Formozul Haque
 *
 * One man, two spellings, on two pages of one website; and again for the
 * Dean. (Those two tables are hand-typed HTML inside the page content rather
 * than person records, which is the larger problem and a separate job — but
 * it is the same mistake, made by hand, and it is what the panel should stop
 * being able to produce.)
 *
 * So the name is copied from the record being pointed at, and only the post
 * has to be written.
 */
it('fills the name in from the record it is linked to', function () {
    $form = file_get_contents(app_path('Filament/Resources/People/Schemas/PersonForm.php'));

    expect($form)->toContain("\$set('name', \$other->name);")
        // Only while creating. Re-linking an existing record must not rewrite
        // a name somebody has already corrected by hand.
        ->and($form)->toContain("if (\$operation !== 'create' || blank(\$state))")
        // And the field has to be live, or nothing fires at all.
        ->and($form)->toContain('->live()');

    // The instruction that stood in place of the fix is gone.
    expect($form)->not->toContain('Spell the name the same way in both');
});

it('gives the second record a web address of its own', function () {
    // This test used to say "never touches the slug", and it was wrong. It
    // was reasoning about the right thing — two records cannot share a web
    // address, so the other one's must not be copied — and drew the wrong
    // conclusion from it: that the field should be left alone.
    //
    // Left alone is empty, and it is required. Writing the name with $set
    // does not fire the name field's own hook, which is where the address is
    // built, so choosing a person filled in the name and left the address
    // blank. The form could not be saved. The test passed, because the
    // string it was looking for was genuinely absent.
    //
    // The address is written now, and built from the name plus the list, so
    // it is that person's second address rather than a copy of their first.
    // AddingSomebodyTheSiteAlreadyHasTest proves it on the running form,
    // which is what this test could not do.
    $form = file_get_contents(app_path('Filament/Resources/People/Schemas/PersonForm.php'));

    preg_match('/->afterStateUpdated\(function \(string \$operation.*?\n                \}\)/s', $form, $m);

    expect($m[0] ?? '')->toContain("\$set('name', \$other->name);")
        ->and($m[0] ?? '')->toContain("\$set('slug', Str::slug(")
        // Not a copy of the other record's.
        ->and($m[0] ?? '')->not->toContain("\$set('slug', \$other->slug)");
});

it('still sends both records to one profile page', function () {
    // The behaviour the field exists for, asserted on the model rather than
    // the form: whichever list a visitor arrives from, they reach one page.
    $vc = Person::create([
        'name' => 'Prof. Dr. Md. Forhad Hossain',
        'slug' => 'dr-md-forhad-hossain',
        'type' => Person::TYPE_LEADERSHIP,
        'position' => 'Vice-Chancellor',
        'is_active' => true,
    ]);

    $seat = Person::create([
        'name' => 'Prof. Dr. Md. Forhad Hossain',
        'slug' => 'forhad-hossain-council',
        'type' => Person::TYPE_ACADEMIC_COUNCIL,
        'position' => 'Chairman',
        'same_person_id' => $vc->id,
        'is_active' => true,
    ]);

    expect($seat->canonical()->is($vc))->toBeTrue()
        ->and($seat->profileUrl())->toBe($vc->profileUrl())
        ->and($seat->posts()->pluck('position')->all())->toBe(['Vice-Chancellor', 'Chairman']);
});

/**
 * And the other gap the owner named: Quick Links had no FAQs.
 */
it('puts FAQs in Quick Links, on the page that has answers on it', function () {
    $menu = Menu::firstOrCreate(['location' => 'primary'], ['name' => 'Main navigation']);

    $parent = MenuItem::create([
        'menu_id' => $menu->id,
        'label' => 'Quick Links',
        'url' => '/notices',
        'sort_order' => 9,
        'is_active' => true,
    ]);

    MenuItem::create([
        'menu_id' => $menu->id,
        'parent_id' => $parent->id,
        'label' => 'Locations',
        'url' => '/contact#location',
        'sort_order' => 8,
        'is_active' => true,
    ]);

    theFaqsMigration()->up();

    $faqs = DB::table('menu_items')->where('parent_id', $parent->id)->where('label', 'FAQs')->first();

    expect($faqs)->not->toBeNull()
        // /faqs exists and returns 200, but it says "Common questions and
        // answers will appear here". /admission-faqs answers.
        ->and($faqs->url)->toBe('/admission-faqs')
        // Above Locations, which reads as the end of the list.
        ->and($faqs->sort_order)->toBe(8);
});

it('adds nothing a second time, and nothing over an entry somebody made', function () {
    $menu = Menu::firstOrCreate(['location' => 'primary'], ['name' => 'Main navigation']);
    $parent = MenuItem::create([
        'menu_id' => $menu->id, 'label' => 'Quick Links', 'url' => '/notices',
        'sort_order' => 9, 'is_active' => true,
    ]);

    theFaqsMigration()->up();
    theFaqsMigration()->up();

    expect(DB::table('menu_items')->where('parent_id', $parent->id)->count())->toBe(1);

    // And where the admin has already added their own, pointing at the other
    // FAQ page, the migration leaves it alone.
    DB::table('menu_items')->where('parent_id', $parent->id)->delete();
    MenuItem::create([
        'menu_id' => $menu->id, 'parent_id' => $parent->id,
        'label' => 'Questions', 'url' => '/faqs', 'sort_order' => 1, 'is_active' => true,
    ]);

    theFaqsMigration()->up();

    expect(DB::table('menu_items')->where('parent_id', $parent->id)->count())->toBe(1)
        ->and(DB::table('menu_items')->where('parent_id', $parent->id)->first()->label)->toBe('Questions');
});

it('does nothing at all on a site with no Quick Links', function () {
    theFaqsMigration()->up();

    expect(DB::table('menu_items')->count())->toBe(0);
});

it('offers the same entry to a site installed from scratch', function () {
    // The migration reaches the database that is already running; the seeder
    // reaches the next install. Both, or the two drift.
    expect(file_get_contents(database_path('seeders/MenuSeeder.php')))
        ->toContain("['label' => 'FAQs', 'url' => '/admission-faqs']");
});

function theFaqsMigration(): object
{
    return require database_path('migrations/2026_11_06_000001_put_faqs_in_quick_links.php');
}
