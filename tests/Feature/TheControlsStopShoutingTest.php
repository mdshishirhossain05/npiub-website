<?php

/**
 * Capitals, letter-spacing and a filled rectangle, together, is what every
 * framework's default button looked like for five years. The owner read the
 * site as template quality and kept landing on these, which is fair: three
 * of the four properties were doing nothing except saying "button" loudly.
 *
 * They say it by looking like one now.
 */
function controlsCss(): string
{
    return file_get_contents(base_path('resources/css/app.css'));
}

it('sets every button in sentence case, with no tracking', function () {
    $css = controlsCss();

    foreach (['btn-primary', 'btn-outline-light', 'btn-light', 'fh-btn'] as $button) {
        expect($css)->toMatch('/\.'.$button.' \{[^}]*text-transform: none/')
            ->and($css)->toMatch('/\.'.$button.' \{[^}]*letter-spacing: 0/');
    }

    // And none of them kept the capitals on a second declaration.
    expect($css)->not->toMatch('/\.(btn-primary|btn-outline-light|btn-light|fh-btn) \{[^}]*text-transform: uppercase/');
});

it('puts the size back that the capitals were holding up', function () {
    // Capitals fill the cap height of the line, so sentence case at the same
    // size reads smaller than what it replaced. --fs-base against --fs-sm
    // restores the optical weight without touching the padding, and 600
    // against 700 stops sentence case shouting a different way.
    $css = controlsCss();

    foreach (['btn-primary', 'btn-outline-light', 'btn-light', 'fh-btn'] as $button) {
        expect($css)->toMatch('/\.'.$button.' \{[^}]*font-size: var\(--fs-base\)/')
            ->and($css)->toMatch('/\.'.$button.' \{[^}]*font-weight: 600/');
    }
});

it('gives the section link an affordance that is not its colour', function () {
    // "All news" was a control because it was in capitals. Take the capitals
    // away with the rest and it has its colour and a small arrow left, and
    // colour alone is the one distinction a link may not rely on — WCAG
    // 1.4.1, and the readers it fails are the ones who cannot see the green.
    $css = controlsCss();

    expect($css)->toMatch('/\.more \{[^}]*text-decoration: underline/s')
        ->and($css)->toMatch('/\.more \{[^}]*text-underline-offset: 5px/s')
        ->and($css)->toMatch('/\.more \{[^}]*text-transform: none/s');
});

it('keeps the underline off the arrow', function () {
    // A text decoration propagates to in-flow descendants, so while the arrow
    // was a flex item of this box the underline drew a second short rule
    // beneath the arrowhead — which reads as a rendering fault rather than as
    // a link. Decorations do not propagate to out-of-flow boxes, so the arrow
    // is positioned out of flow and the rule stays under the words.
    //
    // Rendered and looked at, not only asserted: checked against "All
    // programmes", "Read publication" and "Contact the university", whose
    // descenders the underline now breaks around.
    $css = controlsCss();

    expect($css)->toMatch('/\.more::after \{[^}]*position: absolute/')
        ->and($css)->toMatch('/\.more::after \{[^}]*top: 50%/')
        // translate centres it and transform slides it. One property for both
        // would make the hover throw the centring away.
        ->and($css)->toMatch('/\.more::after \{[^}]*translate: 0 -50%/')
        ->and($css)->toMatch('/\.more:hover::after \{[^}]*transform: translateX\(4px\)/');
});

it('leaves the colours alone, so the measured contrast still stands', function () {
    // Nothing here touches a colour: white on --action stays 8.29:1 and the
    // light button's label on its own ground stays 16.21:1. A restyle that
    // quietly moved a contrast figure would be the expensive kind of tidy.
    $css = controlsCss();

    expect($css)->toMatch('/\.btn-primary \{[^}]*background: var\(--action\)/')
        ->and($css)->toMatch('/\.btn-primary \{[^}]*color: #fff/')
        ->and($css)->toMatch('/\.btn-light \{[^}]*color: var\(--green-deep\)/')
        ->and($css)->toMatch('/\.fh-btn \{[^}]*background: var\(--action\)/');
});
