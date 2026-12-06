<?php

use App\Models\Page;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

// The university asked for justified text. It was never in the stylesheet —
// checked against the history — so this adds it, with the two safeguards that
// separate justification from the reason justification has a bad name.

it('justifies running text, and only running text', function () {
    $css = file_get_contents(base_path('resources/css/app.css'));

    expect($css)->toContain('text-align: justify;')
        // Paragraphs and list items. Justifying a two-word heading puts one
        // word at each margin.
        ->and($css)->toContain('.prose-academic :is(p, li),');
});

it('lets the browser hyphenate rather than stretch a line of spaces', function () {
    $css = file_get_contents(base_path('resources/css/app.css'));

    expect($css)->toContain('hyphens: auto;');
});

it('stops justifying where the column is too narrow for it', function () {
    // Below 720px justification has nothing to do but tear rivers of white
    // through the text.
    //
    // 720px is the window, though, and justification cares about the column.
    // A narrow column inside a wide window is exactly the case that tears
    // rivers, and the window test cannot see it — so the measurement is the
    // container now, at 33rem, which is about sixty characters at the size
    // this prose is set in. Verified in a browser at a 1440px viewport by
    // narrowing the column alone: it justifies at 540px and goes left at
    // 528px, with the window never changing.
    //
    // The @media rule stays as the fallback for browsers without container
    // queries, which is why both are asserted.
    $css = file_get_contents(base_path('resources/css/app.css'));

    expect($css)->toContain('{ text-align: left; hyphens: manual; }')
        ->and($css)->toContain('.prose, .prose-academic, .rich-text, .hwel-body { container-type: inline-size; }')
        ->and($css)->toContain('@container (max-width: 33rem) {')
        ->and($css)->toContain('@media (max-width: 720px) {');
});

it('does not let the dictionary leave two-letter stubs', function () {
    // The other way hyphenated justification goes wrong: a break that puts
    // "in-" at one margin and "g" at the next. Only words of seven characters
    // or more are broken, and never into a fragment shorter than three.
    $css = file_get_contents(base_path('resources/css/app.css'));

    expect($css)->toContain('hyphenate-limit-chars: 7 3 3;');
});

it('leaves Bengali alone', function () {
    // Bengali does not hyphenate, so justifying it only stretches the spaces.
    $css = file_get_contents(base_path('resources/css/app.css'));

    expect($css)->toContain(':lang(bn) :is(p, li), .font-bengali :is(p, li)');
});

it('keeps an alignment the editor chose deliberately', function () {
    $css = file_get_contents(base_path('resources/css/app.css'));

    expect($css)->toContain(".prose-academic [style*='text-align'],");
});

it('offers the justify button in every editor in the panel', function () {
    // Filament ships the tool and leaves it out of the default row, so an
    // editor saw left, centre and right and could reasonably conclude the site
    // could not justify anything.
    $provider = file_get_contents(app_path('Providers/AppServiceProvider.php'));

    expect($provider)->toContain('RichEditor::configureUsing')
        ->and($provider)->toContain("'alignStart', 'alignCenter', 'alignEnd', 'alignJustify'");
});

it('still renders a page of prose', function () {
    $page = Page::create([
        'title' => 'Mission & Vision',
        'slug' => 'mission-justify',
        'is_published' => true,
        'content' => '<p>Our vision for the university.</p>',
    ]);

    $this->get('/'.$page->slug)->assertOk()->assertSee('Our vision for the university.');
});
