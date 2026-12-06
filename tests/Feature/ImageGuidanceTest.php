<?php

use App\Support\ImageGuidance;

/**
 * Every image field used to carry its own sentence of advice, and they
 * disagreed: "about 1920 × 900 pixels" on one banner, "about 1200 × 900" on
 * another, nothing at all on four more. None of it was enforced, so the panel
 * accepted whatever was offered and the site went soft for a reason nobody
 * could see from the admin — which is the most ordinary way a carefully built
 * site ends up looking cheap.
 *
 * Advice and a rule, together, on every field. The advice names the actual
 * cause, which is almost never that nobody owns a good photograph: it is that
 * the one to hand was saved from Facebook or WhatsApp, where it had already
 * been reduced. On a phone screen in the chat it looks perfect; across a
 * 2560px banner it is a blur, and nothing on this site can put back detail
 * that is not in the file.
 */
it('asks for a 4K original where the picture fills a screen', function () {
    $help = ImageGuidance::help(ImageGuidance::BANNER);

    expect($help)->toContain('fills a whole screen')
        ->and($help)->toContain('3840 × 2160 (4K)')
        ->and($help)->toContain('at least 1920 pixels wide')
        // The reason a bigger file is never wasted, which is what stops
        // somebody helpfully shrinking it first.
        ->and($help)->toContain('makes its own smaller copies');
});

it('names the thing that actually made the pictures small', function () {
    foreach ([ImageGuidance::BANNER, ImageGuidance::COVER, ImageGuidance::GALLERY, ImageGuidance::PORTRAIT] as $kind) {
        expect(ImageGuidance::help($kind))->toContain('Facebook, WhatsApp or a web page')
            ->and(ImageGuidance::messages($kind)['dimensions'])->toContain('Facebook or WhatsApp');
    }
});

it('asks for more where more is drawn, and no more where it is not', function () {
    // A portrait is shown small, so demanding 4K of it would be a refusal with
    // no purpose. The floor still allows for a 2× screen.
    expect(ImageGuidance::minimum(ImageGuidance::BANNER))->toBe(1920)
        ->and(ImageGuidance::minimum(ImageGuidance::GALLERY))->toBe(1400)
        ->and(ImageGuidance::minimum(ImageGuidance::COVER))->toBe(1200)
        ->and(ImageGuidance::minimum(ImageGuidance::PORTRAIT))->toBe(700);
});

it('refuses on width alone', function () {
    // A height rule would turn away a perfectly good panorama, and the fault
    // being guarded against — a picture stretched across a screen it has no
    // pixels for — is a width problem.
    expect(ImageGuidance::rules(ImageGuidance::BANNER))->toBe(['dimensions:min_width=1920'])
        ->and(ImageGuidance::rules(ImageGuidance::PORTRAIT))->toBe(['dimensions:min_width=700']);
});

it('says what to do instead, rather than that something is invalid', function () {
    $message = ImageGuidance::messages(ImageGuidance::COVER)['dimensions'];

    expect($message)->toContain('Please upload one at least 1200 pixels wide')
        // :attribute is the field's name, not the picture's size, so the
        // obvious wording produces "This picture is only cover".
        ->and($message)->not->toContain(':attribute');
});

it('leaves no image field carrying its own private advice', function () {
    // The point is that they cannot drift apart again. A field configured by
    // hand is a field whose numbers will disagree with these within a year.
    $forms = glob(app_path('Filament/Resources/*/Schemas/*Form.php'))
        + glob(app_path('Filament/Resources/*/RelationManagers/*.php'));

    foreach ($forms as $path) {
        $source = file_get_contents($path);

        preg_match_all('/SpatieMediaLibraryFileUpload::make\(\'([a-z_]+)\'\)(.*?)(?=SpatieMediaLibraryFileUpload::make|\z)/s', $source, $matches, PREG_SET_ORDER);

        foreach ($matches as [$whole, $field, $tail]) {
            // Attachments and CVs are documents, not pictures: no width
            // applies and no advice about photographs would make sense.
            if (in_array($field, ['attachment', 'cv', 'file', 'avatar'], true)) {
                continue;
            }

            expect($tail)->not->toContain('pixels.');
        }

        if (str_contains($source, 'SpatieMediaLibraryFileUpload::make(\'cover\')')
            || str_contains($source, 'SpatieMediaLibraryFileUpload::make(\'hero\')')) {
            expect($source)->toContain('ImageGuidance::apply(');
        }
    }
});

it('makes the slideshow thumbnails a stamp rather than a fourth photograph', function () {
    // At 128px they were three pictures in the corner of a picture, competing
    // with the one they sit on. Their job is to say there is more and roughly
    // what, which a stamp does as well. The strip the headline reserves for
    // them came down with them: 340px, now 240px.
    $css = file_get_contents(base_path('resources/css/app.css'));

    expect($css)->toMatch('/\.fh-deck button \{[^}]*width: clamp\(62px, 5\.4vw, 82px\)/')
        ->and($css)->toContain('.fh--deck .fh-words { max-width: min(38rem, calc(100% - 240px)); }')
        // 48px on a phone, not 76px. On a desktop the deck sits in the corner
        // of the picture; stacked under the headline it is the first thing
        // below the words, and three 76px pictures there read as a second
        // gallery arguing with the photograph above. The control is 48x43
        // including its progress rail, so it clears the 24x24 WCAG 2.5.8 asks
        // for with room to spare.
        ->and($css)->toContain('.fh-deck button { width: 48px; flex: 0 0 auto; }');
});
