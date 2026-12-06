<?php

/**
 * The name row had 615px of nothing across the middle of it.
 *
 * The same 615px at every desktop width from 1280 up, because the container
 * is capped at 1200px — so no amount of type size closes it. Measured in a
 * browser: the name would have to reach 3.18rem, more than double what it
 * was, and 241px would still be left over; at 1024px a name that size meets
 * the Apply button. A bigger name is not the answer to a hole this size.
 *
 * What is, is something in the middle that belongs there. The search was a
 * 40px circle at the end of that emptiness — an icon that gives no hint there
 * is anything to search, in front of 63 pages, 65 people, 18 notices and six
 * programmes. It is a field now, and the brand takes the room it was short of.
 */
function brandCss(): string
{
    return file_get_contents(base_path('resources/css/app.css'));
}

it('gives the brand the room the row has to spare', function () {
    $css = brandCss();

    // 1.97rem since Newsreader (it was 1.72rem in Literata). It is written
    // once on .mast-title, as --wm, because the line beneath is sized as a
    // fraction of it and two copies of the number would be two places to
    // forget.
    expect($css)->toContain('.mast-crest { width: 74px; height: 74px;')
        ->and($css)->toMatch('/\.mast-title \{[^}]*--wm: 1\.97rem/')
        ->and($css)->toMatch('/\.mast-title \.wm \{[^}]*font-size: var\(--wm\)/')
        ->and($css)->toMatch('/\.mast-head-in \{[^}]*min-height: 104px/');
});

it('makes the search a field rather than an icon', function () {
    $view = file_get_contents(resource_path('views/components/site/navbar.blade.php'));
    $css = brandCss();

    // A plain GET to the search page, which binds ?q= — so it works with
    // JavaScript off and the result is a URL somebody can send to somebody.
    expect($view)->toContain('<form class="head-find" role="search" method="get"')
        ->and($view)->toContain('name="q"')
        ->and($view)->not->toContain('class="head-search"')
        ->and($css)->not->toContain('.head-search');

    // The field has a name for a screen reader, which an icon with an
    // aria-label had and a bare input would have lost.
    expect($view)->toContain('<label class="sr-only" for="head-q">')
        ->and($view)->toContain('id="head-q"');
});

it('keeps the auto margin on the cluster, not on the field inside it', function () {
    // The field sits inside .mast-actions beside Apply and the burger. Put the
    // auto margin on the field and it pushes right *within* that box, which
    // left the cluster hard against the brand and the Apply button 290px
    // outside it. The three travel right together, and what is left falls
    // after the brand, where it reads as a margin rather than as a hole.
    //
    // Checked at every width from 1920px to 941px: no overflow, no wrap,
    // nothing meeting anything. Tightest gap after the brand is 146px.
    $css = brandCss();

    expect($css)->toMatch('/\.mast-actions \{[^}]*margin-left: auto/')
        ->and($css)->not->toMatch('/\.head-find \{[^}]*margin-left: auto/');
});

it('hands the phone the drawer instead of a field it has no room for', function () {
    $css = brandCss();
    $view = file_get_contents(resource_path('views/components/site/navbar.blade.php'));

    expect($css)->toContain('.mast-actions .btn-primary, .head-find { display: none; }')
        // Nothing is lost: the drawer carries a Search link, as it did before.
        ->and($view)->toContain("<a href=\"{{ url('/search') }}\">Search</a>");
});

it('hides the browser’s own clear control, which draws over ours', function () {
    expect(brandCss())->toContain('.head-find input::-webkit-search-cancel-button');
});

it('says what is in the search rather than repeating the magnifier', function () {
    // "Search the site" spends its whole width telling somebody what the icon
    // already told them. This tells them there is a staff directory in here,
    // which is the thing people do not expect to find and so do not look for.
    // Three of the five the search covers; the other two are news and pages,
    // which nobody needs naming.
    $view = file_get_contents(resource_path('views/components/site/navbar.blade.php'));

    expect($view)->toContain('placeholder="Programmes, people, notices"');
});

it('is wide enough that the placeholder never truncates', function () {
    // The field was sized before the words were chosen, and the words needed
    // 205px against 232px of room — which fits at a desk and cuts off at
    // 1024px. A placeholder clipped mid-word is worse than none.
    //
    // Measured with the shipped stylesheet: the narrowest this ever leaves
    // the input is 220px, at 941px, where the brand still has 66px after it.
    expect(brandCss())->toContain('width: clamp(278px, 24vw, 330px);');
});
