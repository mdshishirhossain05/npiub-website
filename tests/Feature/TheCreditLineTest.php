<?php

use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * The footer credit.
 *
 * It was written to name two parties — "Developed by <person> at <studio>" —
 * because "HopeHubTech · Md. Shishir Hossain" would read as two separate
 * vendors who both had a hand in it, and "at" says which is which in one
 * word. The owner has since asked for the studio half to come off, so what
 * ships is the first half alone: "Developed by Md. Shishir Hossain".
 *
 * The machinery for the second half is untouched and still tested below.
 * Putting a name back in config/branding.php brings it back; adding a URL
 * beside it makes it a link. Nothing had to be rewritten to take it off,
 * which is what the "each half degrades on its own" design was for.
 *
 * It stays in config/branding.php rather than in the admin panel, so an
 * administrator on a resold deployment cannot remove it. The tests here are
 * the other half of that: they fail if the line stops rendering.
 */
it('names the developer', function () {
    $html = $this->get('/contact')->assertOk()->getContent();

    expect($html)->toContain('Developed by')
        ->and($html)->toContain(e(config('branding.developer_name')));
});

it('ships with no studio half at all', function () {
    // What the site actually serves today. Asserted on the rendered page
    // rather than on the config, because the point is what a visitor reads.
    $html = $this->get('/contact')->assertOk()->getContent();

    expect($html)->not->toContain('HopeHubTech')
        // And no sentence left dangling on the word that joined the halves.
        ->and($html)->not->toMatch('/Developed by[^<]*<[^>]*>[^<]*<\/[^>]*>\s*at\s*<\/span>/');
});

it('links the person as the author', function () {
    $html = $this->get('/contact')->assertOk()->getContent();

    expect($html)->toContain('href="'.config('branding.developer_url').'"')
        // rel="author" is what this link means, and search engines read it.
        ->and($html)->toContain('rel="noopener author"');
});

it('points the author link at the address the owner asked for', function () {
    // Changed from mdshishirhossain05 at the owner's request. Neither
    // username could be checked from the authoring container — GitHub is not
    // reachable there — so this pins the value that was asked for, and
    // whether the profile exists is a click for somebody who can.
    expect(config('branding.developer_url'))->toBe('https://github.com/mdshishirhossain');
});

it('brings the studio half back when a name is put in', function () {
    config(['branding.studio_name' => 'HopeHubTech', 'branding.studio_url' => '']);

    $html = $this->get('/contact')->assertOk()->getContent();

    expect($html)->toContain('HopeHubTech')
        // "at" is what makes it one sentence rather than two credits.
        ->and($html)->toMatch('/Developed by.*\bat\b.*HopeHubTech/s')
        // A name with no address is text, not a link to nowhere.
        ->and($html)->not->toContain('href=""');
});

it('links the studio once it has an address', function () {
    config(['branding.studio_name' => 'HopeHubTech', 'branding.studio_url' => 'https://example.test']);

    expect($this->get('/contact')->assertOk()->getContent())
        ->toContain('href="https://example.test"');
});

it('cannot be changed from the admin panel', function () {
    // The whole reason this lives in config. If it ever moves to the database
    // or to a Filament settings page, this test should be what objects.
    expect(file_get_contents(base_path('config/branding.php')))
        ->toContain("'developer_name' => 'Md. Shishir Hossain'")
        ->toContain("'studio_name' => ''");

    $panelPages = glob(app_path('Filament/Pages/*.php'));

    foreach ($panelPages as $page) {
        expect(file_get_contents($page))->not->toContain('branding.');
    }
});
