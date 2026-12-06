<?php

use App\Filament\Pages\ColourSettings;
use App\Models\SiteSetting;
use App\Support\ChromeScheme;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function chooseScheme(string $scheme, ?string $chrome = null, ?string $deep = null): void
{
    SiteSetting::updateOrCreate(
        ['group' => ChromeScheme::GROUP, 'key' => ChromeScheme::KEY],
        ['value' => $scheme, 'type' => 'text'],
    );

    foreach (['chrome_custom' => $chrome, 'chrome_custom_deep' => $deep] as $key => $value) {
        if ($value !== null) {
            SiteSetting::updateOrCreate(
                ['group' => ChromeScheme::GROUP, 'key' => $key],
                ['value' => $value, 'type' => 'text'],
            );
        }
    }
}

// Handing a colour control to somebody is only safe if the control cannot
// produce a broken site. Three things make it so, and all three are here.

it('prints nothing at all until somebody chooses something', function () {
    // The most important property. A site nobody has touched must carry not one
    // byte it did not carry before this setting existed.
    expect(ChromeScheme::css())->toBe('');

    $this->get('/')->assertOk()->assertDontSee('--navy:', false);
});

it('applies a scheme that has been chosen', function () {
    chooseScheme('marine');

    $css = ChromeScheme::css();

    expect($css)->toContain('--navy:#0f3562')
        ->and($css)->toContain('--navy-deep:#0b2342');

    $this->get('/')->assertOk()->assertSee('--navy:#0f3562', false);
});

it('serves the shipped scheme from the stylesheet, not from an override', function () {
    // Deep Green is what the site ships with, so choosing it explicitly should
    // still print nothing: the colour is in app.css, and an inline style
    // repeating it on every page would be the same bytes twice.
    chooseScheme('deep-green');

    expect(ChromeScheme::css())->toBe('');

    $css = file_get_contents(base_path('resources/css/app.css'));

    // Re-grounded with the rest of the palette. #06512d was a mid green close
    // enough to a framework's default "success" colour to read as one, which
    // is most of why the chrome looked like a template; --navy is the crest's
    // own dark green now and --navy-deep the near-black beneath it.
    expect($css)->toContain('--navy: #0e3326; --navy-deep: #071c15;');
});

it('offers the crest’s own colours, not invented ones', function () {
    // Crest Navy and Deep Green are the crest's blue and green, darkened to the
    // depth a header band needs. The measured values are kept beside them so
    // the relationship can be checked rather than taken on trust.
    expect(ChromeScheme::CREST)->toHaveKeys(['blue', 'red', 'green']);

    foreach (ChromeScheme::CREST as $hex) {
        expect(ChromeScheme::normalise($hex))->not->toBeNull();
    }

    // Same hue family, darker: a heraldic colour is drawn to be read at the
    // size of a badge, not across the top of a page.
    $hue = function (string $hex): float {
        [$r, $g, $b] = array_map(fn ($i) => hexdec(substr($hex, $i, 2)) / 255, [1, 3, 5]);
        $max = max($r, $g, $b);
        $min = min($r, $g, $b);

        if ($max === $min) {
            return 0.0;
        }

        $d = $max - $min;
        $h = match ($max) {
            $r => fmod((($g - $b) / $d), 6),
            $g => (($b - $r) / $d) + 2,
            default => (($r - $g) / $d) + 4,
        };

        return fmod($h * 60 + 360, 360);
    };

    expect(abs($hue(ChromeScheme::SCHEMES['crest-navy']['chrome']) - $hue(ChromeScheme::CREST['blue'])))
        ->toBeLessThan(12)
        ->and(abs($hue(ChromeScheme::SCHEMES['deep-green']['chrome']) - $hue(ChromeScheme::CREST['green'])))
        ->toBeLessThan(12);
});

it('keeps every scheme it offers readable', function (string $key) {
    // The chrome carries the university's name, the main navigation and the
    // whole footer. A scheme that fails this does not make the site look
    // different; it makes parts of it disappear.
    $scheme = ChromeScheme::SCHEMES[$key];

    expect(ChromeScheme::isReadable($scheme['chrome']))->toBeTrue()
        ->and(ChromeScheme::isReadable($scheme['deep']))->toBeTrue();
})->with(array_keys(ChromeScheme::SCHEMES));

it('catches a mid blue that passes the obvious check and fails the real one', function () {
    // The case that corrected the guard. #206bb6 is the light blue somebody
    // asks for when they want a brighter header. It carries white at 5.47:1 —
    // comfortably readable — so a check that looked only at white would have
    // waved it through. The footer's body text is mixed from the chrome
    // itself, and on that blue it lands at 3.44:1: a footer nobody can read,
    // on a colour that passed.
    expect(ChromeScheme::contrastWithWhite('#206bb6'))->toBeGreaterThan(ChromeScheme::READABLE)
        ->and(ChromeScheme::contrastWithSoftText('#206bb6'))->toBeLessThan(ChromeScheme::READABLE)
        ->and(ChromeScheme::isReadable('#206bb6'))->toBeFalse();
});

it('refuses a colour nothing can be read on', function () {
    expect(ChromeScheme::isReadable('#9fd0ff'))->toBeFalse()
        ->and(ChromeScheme::isReadable('#0f3562'))->toBeTrue();
});

it('says how far off a rejected colour is, not just that it is', function () {
    expect(ChromeScheme::contrastWithWhite('#9fd0ff'))->toBeLessThan(2.5)
        ->and(ChromeScheme::contrastWithWhite('#0f3562'))->toBeGreaterThan(12);
});

it('mixes the footer text the way the stylesheet does', function () {
    // If these drift apart, the guard is checking a colour the site does not
    // use. 32% of the chrome into white — the same figure as --on-chrome-soft.
    expect(ChromeScheme::softText('#000000'))->toBe('#adadad')
        ->and(ChromeScheme::softText('#ffffff'))->toBe('#ffffff');

    $css = file_get_contents(base_path('resources/css/app.css'));

    expect($css)->toContain('--on-chrome-soft: color-mix(in srgb, var(--navy-deep) 32%, #ffffff)');
});

it('reads a colour typed the short way', function () {
    expect(ChromeScheme::normalise('#0F3562'))->toBe('#0f3562')
        ->and(ChromeScheme::normalise('#036'))->toBe('#003366')
        ->and(ChromeScheme::normalise('0f3562'))->toBeNull()
        ->and(ChromeScheme::normalise('rebeccapurple'))->toBeNull()
        ->and(ChromeScheme::normalise(null))->toBeNull();
});

it('falls back to the shipped look when the stored choice is nonsense', function () {
    // A hand-edited settings row, or a scheme removed in a later release.
    chooseScheme('tartan');

    expect(ChromeScheme::current())->toBe(ChromeScheme::DEFAULT)
        ->and(ChromeScheme::css())->toBe('');
});

it('falls back per colour when a custom one is missing or unreadable', function () {
    chooseScheme(ChromeScheme::CUSTOM, '#123456', 'not a colour');

    $colours = ChromeScheme::colours();

    expect($colours['chrome'])->toBe('#123456')
        ->and($colours['deep'])->toBe(ChromeScheme::SCHEMES[ChromeScheme::DEFAULT]['deep']);
});

it('draws every choice rather than describing it', function () {
    // The page this replaced was a list of radio buttons describing colours in
    // sentences, on a page for choosing a colour, with nothing coloured on it.
    // Each scheme is now drawn as the masthead and footer it produces, so the
    // choosing happens by looking.
    $view = file_get_contents(base_path('resources/views/filament/pages/colour-settings.blade.php'));

    expect($view)->toContain('previewFor(')          // every card draws itself
        ->and($view)->toContain('wire:click="choose(')  // and the picture is the control
        ->and($view)->toContain('On the site now')   // which of them is live is visible
        ->and($view)->not->toContain('Radio::make');
});

it('says when what is on screen is not what the site is serving', function () {
    // A preview that can differ from the live site has to admit when it does,
    // or somebody walks away believing they changed something.
    $page = new ColourSettings;

    $page->scheme = ChromeScheme::current();
    expect($page->isUnsaved())->toBeFalse();

    $page->scheme = 'marine';
    expect($page->isUnsaved())->toBeTrue();
});

it('hands a card everything it needs to draw itself', function () {
    $page = new ColourSettings;

    foreach (array_keys(ChromeScheme::SCHEMES) as $key) {
        $preview = $page->previewFor($key);

        expect($preview)->toHaveKeys(['chrome', 'deep', 'soft', 'accent', 'contrast'])
            ->and($preview['chrome'])->toBe(ChromeScheme::SCHEMES[$key]['chrome'])
            ->and($preview['contrast'])->toBeGreaterThan(ChromeScheme::READABLE);
    }

    // And for a custom colour not yet typed, the default rather than an error.
    expect($page->previewFor(ChromeScheme::CUSTOM)['chrome'])
        ->toBe(ChromeScheme::SCHEMES[ChromeScheme::DEFAULT]['chrome']);
});

it('ignores a scheme key that is not one of ours', function () {
    $page = new ColourSettings;

    $page->choose('tartan');

    expect($page->scheme)->toBe(ChromeScheme::DEFAULT);
});

it('catches a deeper shade that is not deeper', function () {
    // Nothing about contrast sees this. A dark masthead with a pale strip and
    // footer passes every readability check one colour at a time, and produces
    // a page with a grey band stuck across the bottom of it — which is what a
    // real pair typed into the form actually did: #2b0606 over #c2c2c2.
    expect(ChromeScheme::isDarkerThan('#c2c2c2', '#2b0606'))->toBeFalse()
        ->and(ChromeScheme::isDarkerThan('#0b2342', '#0f3562'))->toBeTrue()
        // And the pale one fails on its own account too, at 1.8:1.
        ->and(ChromeScheme::isReadable('#c2c2c2'))->toBeFalse();

    $preview = ChromeScheme::preview('#2b0606', '#c2c2c2');

    expect($preview['readable'])->toBeFalse()
        ->and($preview['ordered'])->toBeFalse();
});

it('lets the gold be chosen, because nothing is read in it', function () {
    // The one colour on the site that is pure ornament — rules, dots, card
    // edges. The small-caps labels take --gold-ink, a green, and stay put.
    chooseScheme(ChromeScheme::DEFAULT);

    SiteSetting::updateOrCreate(
        ['group' => ChromeScheme::GROUP, 'key' => 'chrome_accent'],
        ['value' => '#e0b53a', 'type' => 'text'],
    );

    $css = ChromeScheme::css();

    expect($css)->toContain('--gold:#e0b53a')
        // At :root only, so the dark theme's own gold still wins on
        // specificity — it is a lighter value chosen for a dark ground.
        ->and($css)->not->toContain('data-theme="dark"]{--gold')
        ->and($css)->not->toContain('--gold-ink');
});

it('still prints nothing when the gold is left where it was', function () {
    chooseScheme(ChromeScheme::DEFAULT);

    SiteSetting::updateOrCreate(
        ['group' => ChromeScheme::GROUP, 'key' => 'chrome_accent'],
        ['value' => ChromeScheme::ACCENT_DEFAULT, 'type' => 'text'],
    );

    expect(ChromeScheme::css())->toBe('');
});

it('puts everything back where it shipped', function () {
    $page = new ColourSettings;
    $page->scheme = 'marine';
    $page->data = ['chrome_custom' => '#2b0606', 'chrome_accent' => '#e0b53a'];

    $page->resetToDefault();

    expect($page->scheme)->toBe(ChromeScheme::DEFAULT)
        ->and($page->data['chrome_custom'])->toBe(ChromeScheme::SCHEMES[ChromeScheme::DEFAULT]['chrome'])
        ->and($page->data['chrome_accent'])->toBe(ChromeScheme::ACCENT_DEFAULT);
});

it('changes only the chrome, never the colours that carry body text', function () {
    // The content below the masthead was settled against the contrast rules.
    // A picker pointed at it is a way to make the site unreadable from a form.
    chooseScheme('marine');

    $css = ChromeScheme::css();

    foreach (['--ground', '--ink', '--gold', '--green', '--action', '--line', '--surface'] as $token) {
        expect($css)->not->toContain($token.':');
    }
});
