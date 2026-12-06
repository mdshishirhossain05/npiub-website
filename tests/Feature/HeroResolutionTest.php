<?php

use App\Models\Department;
use App\Models\Slider;
use App\Support\ImageGuidance;
use App\Support\Picture;

/**
 * The front page was reported as reading cheap, and one of the reasons was
 * neither layout nor colour: the banner was served at one width.
 *
 * A single 1920px file has to cover a 390px phone, which downloads six times
 * the pixels it can draw, and a 1920px laptop at 2× device pixel ratio, which
 * wants 3840 and is handed half of that to stretch. Stretched is what "low
 * resolution" looks like, and it is why a page can be carefully composed and
 * still look like a template.
 *
 * None of it helps if what was uploaded is small to begin with, so the panel
 * stops that at the door instead of letting the front page go soft for a
 * reason nobody can see from the admin.
 */
function heroPolishCss(): string
{
    return file_get_contents(base_path('resources/css/app.css'));
}

it('offers the banner at the widths a screen actually asks for', function () {
    expect(Slider::WIDTHS)->toBe(['phone' => 960, 'tab' => 1440, 'web' => 1920, 'wide' => 2560]);

    // 'hero' keeps its old name at its old width. Renaming it would orphan
    // every conversion already generated and empty the banner on every
    // department page — a steep price for a tidier key.
    expect(Department::HERO_WIDTHS)->toBe(['hero_phone' => 960, 'hero_tab' => 1440, 'hero' => 1920, 'hero_wide' => 2560])
        ->and(array_values(Department::HERO_WIDTHS))->toBe(array_values(Slider::WIDTHS));
});

it('never blows a small photograph up and serves it as though it were sharp', function () {
    // width() resizes in both directions, so a 1600px original would come back
    // as a 2560px file carrying no more detail than it started with — a bigger
    // download and the same softness, which is the exact fault these widths
    // exist to fix. Fit::Max only ever reduces.
    $slider = file_get_contents(app_path('Models/Slider.php'));
    $department = file_get_contents(app_path('Models/Department.php'));

    expect($slider)->toContain('->fit(Fit::Max, $width, $width)')
        ->and($slider)->not->toContain("addMediaConversion('web')->width(1920)")
        ->and($department)->toContain('->fit(Fit::Max, $width, $width)')
        ->and($department)->not->toContain("addMediaConversion('hero')->width(1920)");

    // And the compression is written down rather than left to whatever the
    // library's default happens to be in the version that is installed.
    expect($slider)->toContain('->quality(82)')
        ->and($department)->toContain('->quality(82)');
});

it('offers no srcset when there is nothing to choose between', function () {
    // One candidate is not a choice: the browser would take it whatever the
    // screen, which is what src already does. Saying so only adds bytes.
    expect(Picture::srcset(null, 'image', Slider::WIDTHS))->toBeNull();
});

it('tells the browser the picture is the width of the window', function () {
    $hero = file_get_contents(resource_path('views/components/hero.blade.php'));

    // Without `sizes` the browser assumes 100vw anyway, but only after layout;
    // stating it lets the preload scanner choose before any CSS has been read,
    // which for the largest image on the site is the whole point.
    expect($hero)->toContain('srcset="{{ $slide[\'srcset\'] }}" sizes="100vw"')
        // A department page passes no srcset for a banner with one conversion,
        // and an attribute of nothing is worse than no attribute.
        ->and($hero)->toContain("@if (! empty(\$slide['srcset']))");
});

it('refuses a photograph too small to fill a screen, with the reason', function () {
    // "High resolution" is advice nobody can check against the file in front
    // of them. A width the upload enforces is a rule.
    $slider = file_get_contents(app_path('Filament/Resources/Sliders/Schemas/SliderForm.php'));
    $department = file_get_contents(app_path('Filament/Resources/Departments/Schemas/DepartmentForm.php'));

    // Both banners go through the shared guidance rather than writing a rule
    // of their own, so the floor, the message and the sentence under the field
    // cannot drift apart from the rest of the site's picture fields.
    foreach ([$slider, $department] as $form) {
        expect($form)->toContain('ImageGuidance::apply(')
            ->and($form)->toContain('ImageGuidance::BANNER');
    }

    expect(ImageGuidance::minimum(ImageGuidance::BANNER))->toBe(1920)
        // The message has to say what to do, not that something is invalid.
        ->and(ImageGuidance::messages(ImageGuidance::BANNER)['dimensions'])->toContain('it would be stretched and look blurred')
        ->and(ImageGuidance::messages(ImageGuidance::BANNER)['dimensions'])->toContain('Facebook or WhatsApp');
});

it('sets the opening larger without changing what the page is', function () {
    // The headline was capped at 2.25rem — 36px under a photograph nearly
    // 900px tall, which is a caption rather than the thing the page is saying.
    // Desktop only: on a phone the words and the photograph already take the
    // same height from each other and the photograph loses. Measured at
    // 1600px it is 54px, at 1024px 37px, and on a 390px phone it is unchanged.
    $css = heroPolishCss();

    expect($css)->toContain('@media (min-width: 941px) {')
        ->and($css)->toMatch('/\.fh--deck \.fh-title,\s*\n    \.fh--index \.fh-title \{[^}]*font-size: clamp\(2\.3rem, 3\.4vw, 3\.4rem\)/')
        ->and($css)->toMatch('/\.fh--deck \.fh-title,\s*\n    \.fh--index \.fh-title \{[^}]*--fh-lh: 1\.06/')
        // The curtain keeps its own size: a 400px column decides the measure
        // there, and display type at this scale breaks a sentence into pieces.
        ->and($css)->toContain('.fh--curtain .fh-title { --fh-lines: 2; max-width: 32ch; font-size: clamp(1.55rem, 2.3vw, 2.25rem); }');
});

it('reserves enough lines for the sentence the panel actually permits', function () {
    // Two lines were reserved at every width. The panel accepts 140 characters,
    // which is a little over three lines on the 46ch desktop measure and four
    // on a 342px phone — so the longest sentence it accepts ended in an
    // ellipsis mid-word everywhere, on a site whose own admin help calls this
    // limit "one sentence, and this limit fits it".
    //
    // Checked in a browser at 1600px, 1024px and 390px with a sentence of
    // exactly the permitted length: nothing is clipped at any of them.
    $css = heroPolishCss();

    expect($css)->toMatch('/\.fh--deck \.fh-sub,\s*\n    \.fh--index \.fh-sub \{[^}]*--fh-sub-lines: 3/')
        ->and($css)->toContain('.fh-sub { --fh-sub-lines: 4; }')
        ->and($css)->toContain('@media (min-width: 480px) and (max-width: 940px) {');
});

it('shows the other frames instead of three black boxes', function () {
    // They were dimmed three times over — .58 opacity, 72% saturation and 82%
    // brightness — at the foot of the picture, where the scrim is darkest.
    // Three photographs reduced that far over black read as empty frames,
    // which is the one thing this arrangement exists to avoid.
    $css = heroPolishCss();

    expect($css)->toMatch('/\.fh-deck button \{[^}]*opacity: \.82/')
        ->and($css)->not->toMatch('/\.fh-deck img \{[^}]*brightness\(\.82\)/')
        ->and($css)->toContain('.fh-deck button.on img { outline-color: var(--gold); }');
});

it('drops the one colour that appears nowhere else on the site', function () {
    // The ticker's tag was #856419, a mustard written in hex. The same value
    // had already been rejected once, as --gold-ink, with the verdict recorded
    // beside it in this stylesheet: it passed 4.66:1 and was "ugly rather than
    // illegible". It went on sitting at the top of the front page.
    //
    // It survived once after that, in the comment recording why it went. The
    // palette was re-grounded since and that comment was rewritten, so the
    // value is gone from the file altogether. Nought rather than one: what
    // this test is for is that the colour is not used, and a count that
    // insists on the comment surviving is a test of prose, not of CSS.
    $css = heroPolishCss();

    expect(substr_count($css, '#856419'))->toBe(0)
        ->and($css)->toMatch('/\.ticker-tag \{[^}]*background: var\(--navy-deep\)/')
        ->and($css)->toMatch('/\.ticker-tag \.tk-dot \{[^}]*background: var\(--gold\)/');
});

it('leaves the page the shape it was', function () {
    // An overlapping panel under the photograph was tried and taken out: the
    // hero is a photograph, and the less that is stacked on it the better it
    // carries. Nothing here moves a section or changes a structure — the
    // numbers are where they were, below the ticker and the quick-access row.
    $home = file_get_contents(resource_path('views/pages/home.blade.php'));

    expect($home)->not->toContain('has-plinth')
        ->and($home)->not->toContain('plinth-wrap--lift')
        ->and(strpos($home, 'ANNOUNCEMENT TICKER'))->toBeLessThan(strpos($home, 'PLINTH (stats)'))
        ->and(heroPolishCss())->toMatch('/\.plinth \{ background: var\(--navy\)/');
});
