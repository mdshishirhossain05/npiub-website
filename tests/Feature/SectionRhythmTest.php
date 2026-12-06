<?php

/**
 * Six sections opened with the same breath.
 *
 * Every one of them: the gold eyebrow, a heading at the same
 * clamp(2rem, 4vw, 3rem), and the same "All …" link pushed to the same far
 * right — with the only difference between them being whether the background
 * was paper or the grey one step down from it. The brief names both faults by
 * name: "repetitive section layouts", and "sections that differ only in
 * background color". It also says, of typography, not to give every heading
 * the same size, weight and treatment.
 *
 * A page has a middle. Three weights say which parts of it matter most: the
 * two a visitor came for, the standing sections, and an aside that should not
 * interrupt. Measured in Chromium at 1280px: 60px, 35px, 22px.
 */
function sectionCss(): string
{
    return file_get_contents(base_path('resources/css/app.css'));
}

function sectionHome(): string
{
    return file_get_contents(resource_path('views/pages/home.blade.php'));
}

it('gives the sections three weights instead of one', function () {
    $css = sectionCss();

    expect($css)->toMatch('/\.sec-h h2 \{[^}]*font-size: clamp\(1\.7rem/')
        ->and($css)->toMatch('/\.sec-h--lead h2 \{[^}]*font-size: clamp\(2\.5rem/')
        ->and($css)->toMatch('/\.sec-h--quiet h2 \{[^}]*font-size: clamp\(1\.2rem/');
});

it('keeps the size out of the markup, where it was written six times', function () {
    // The same hard-coded clamp on every h2 on the page: duplicated styling,
    // and a layout value in the markup, both of which the brief rules out.
    expect(sectionHome())->not->toContain('text-[clamp(2rem,4vw,3rem)]');
});

it('uses the lead weight for what a visitor came for', function () {
    $home = sectionHome();

    // News and Academics lead; the rest do not.
    expect(substr_count($home, 'sec-h sec-h--lead'))->toBe(2)
        ->and(substr_count($home, 'sec-h sec-h--quiet'))->toBe(1);

    $news = strpos($home, 'news_eyebrow');
    $academics = strpos($home, 'academics_eyebrow');

    foreach ([$news, $academics] as $at) {
        $header = strrpos(substr($home, 0, $at), '<div class="sec-h');
        expect(substr($home, $header, 40))->toContain('sec-h--lead');
    }
});

it('orders the lead header heading, rule, link', function () {
    // In document order the link comes first, and left there it floated
    // between the headline and the rule — a stray line of small caps in the
    // middle of the opening.
    $css = sectionCss();

    expect($css)->toMatch('/\.sec-h--lead::after \{[^}]*order: 2/')
        ->and($css)->toMatch('/\.sec-h--lead \.more \{[^}]*order: 3/');
});

it('stops separating one section from the next with a tint', function () {
    // "Sections that differ only in background color" — the brief's words.
    // A rule and the space above it do the separating now.
    $home = sectionHome();

    expect($home)->not->toContain('background:var(--surface);border-top:1px solid var(--line);border-bottom:1px solid var(--line)')
        ->and($home)->not->toContain('background:var(--ground-2);border-top:1px solid var(--line);border-bottom:1px solid var(--line)');
});
