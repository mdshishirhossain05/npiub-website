<?php

use App\Models\Feature;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * A cap, a beaker and a heart, one per column, is the row of stock glyphs that
 * reads as a template before anybody has read the words — and the owner's
 * brief names icons chosen to fill a slot as one of the tells.
 *
 * Those three were chosen in the controller's fallback, not by the university.
 * The view has always printed a numeral for a feature with no icon, so taking
 * them out of the fallback is the whole change: nothing the admin can set is
 * removed, and a feature that does carry an icon still shows it.
 */

/**
 * Just the pillars, not the whole page.
 *
 * Asking the question of the entire document is how the first version of this
 * test fooled itself: "<svg" and ">I<" both appear in a masthead and a footer,
 * so either assertion would have passed whatever the pillars did. The grid
 * carries a literal class string, and the credentials plate follows it.
 */
function pillars(string $html): string
{
    $start = strpos($html, 'mt-16 grid border-t-2');

    expect($start)->not->toBeFalse('the pillars grid is not in the page');

    $end = strpos($html, 'creds', $start);

    return substr($html, $start, $end - $start);
}

it('gives the fallback pillars no icons, so they come out numbered', function () {
    expect(Feature::query()->where('is_active', true)->count())->toBe(0);

    $pillars = pillars($this->get('/')->assertOk()->getContent());

    // The three titles are the fallback's and are still there. The ampersand
    // is written as Blade escapes it, which is what the first version of this
    // test got wrong: it asked for "Values & Community" and the page says
    // "Values &amp; Community".
    expect($pillars)->toContain('Rigorous Academics')
        ->toContain('Modern Facilities')
        ->toContain('Values &amp; Community');

    // Numerals in their place, and no glyph anywhere in the row.
    expect($pillars)->toContain('>I<')
        ->toContain('>II<')
        ->toContain('>III<')
        ->not->toContain('<svg');
});

it('still shows an icon the university chose itself', function () {
    // The capability is untouched: this is a controller change, not a view
    // one, so a feature with an icon set in the panel renders that icon.
    //
    // The rendered heroicon carries no name — it is a path and nothing else —
    // so what is asserted is that the cell drew a glyph instead of a numeral.
    Feature::create([
        'title' => 'Research & Innovation',
        'description' => 'Supervised projects and a growing research culture.',
        'icon' => 'beaker',
        'is_active' => true,
    ]);

    $pillars = pillars($this->get('/')->assertOk()->getContent());

    expect($pillars)->toContain('Research &amp; Innovation')
        ->toContain('<svg')
        ->not->toContain('>I<');
});

it('rules the second row when there are more than three', function () {
    // The column count is fixed at three and the number of features is not.
    // A fourth and fifth dropped to a second row with no rule above them, so
    // the row that the 2px line across the top defines stopped at the third
    // item and the rest floated underneath it. Anything from the fourth on
    // carries its own rule.
    //
    // Measured in a browser at 1440px with five: the first three sit at the
    // same offset with no top border, the last two sit lower with 1px, and
    // the one that opens the second row has no left border.
    $home = file_get_contents(resource_path('views/pages/home.blade.php'));

    expect($home)->toContain("\$i >= 3 ? 'md:border-t' : ''")
        // And the left-hand rule still skips whichever item opens a row. It
        // was already right for any count and is deliberately unchanged.
        ->and($home)->toContain("\$i % 3 > 0 ? 'md:border-l md:pl-8' : ''");
});
