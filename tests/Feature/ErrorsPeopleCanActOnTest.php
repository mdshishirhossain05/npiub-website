<?php

use App\Filament\Support\SaysWhatWentWrong;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Filament\Pages\BasePage;
use Illuminate\Validation\ValidationException;

/**
 * "এরর মেসেজ গুলো স্পস্ট নয়, মানুষ বুঝে না" — the messages are not clear,
 * people do not understand them.
 *
 * Two separate failures sat behind that. The messages were Laravel's
 * defaults, written for the person who built the form: "The slug has already
 * been taken" names a column rather than a thing, and says nothing about what
 * to do next. And when a save was refused, Filament marked the field red and
 * showed nothing else — on a form with eleven sections, most of them
 * collapsed, the field is usually off screen, so an editor presses Create,
 * watches nothing happen, and reports that the panel is broken. Which is
 * exactly what was reported.
 */
it('puts the real sentence in the message that pops up', function () {
    SaysWhatWentWrong::register();

    expect(BasePage::$reportValidationErrorUsing)->not->toBeNull();

    // Called the way Filament calls it, without standing up a page.
    (BasePage::$reportValidationErrorUsing)(ValidationException::withMessages([
        'slug' => '“Maraj Miah” still holds this web address, even though it was deleted.',
    ]));

    // Read the session first: assertNotified mounts the notifications
    // component, which pulls what it finds out of the session on the way past,
    // so anything read after it is reading an empty list.
    $body = collect(session('filament.notifications'))->pluck('body')->implode(' ');

    Notification::assertNotified(SaysWhatWentWrong::title(1));

    // The whole point is the sentence, not that something popped up.
    expect($body)->toContain('Maraj Miah')
        ->and($body)->toContain('still holds this web address');
});

it('counts the problems, so nobody fixes one and presses Create again', function () {
    expect(SaysWhatWentWrong::title(1))->toContain('one thing')
        ->and(SaysWhatWentWrong::title(3))->toContain('3 things')
        ->and(SaysWhatWentWrong::title(1))->toStartWith('Not saved');
});

it('stops before the toast becomes a wall of text', function () {
    $body = SaysWhatWentWrong::body(['One.', 'Two.', 'Three.', 'Four.', 'Five.', 'Six.']);

    expect($body)->toContain('One.')
        ->and($body)->toContain('Four.')
        ->and($body)->not->toContain('Five.')
        // The ones left out are still findable: they are red on the form.
        ->and($body)->toContain('2 more')
        ->and($body)->toContain('marked in red on the form');
});

it('escapes what it puts in the toast', function () {
    // A person's name can carry an ampersand, and the body is rendered as
    // HTML so that each message can sit on its own line.
    expect(SaysWhatWentWrong::body(['Smith & Sons <b>bold</b>']))
        ->toContain('&amp;')
        ->and(SaysWhatWentWrong::body(['a', 'b']))->toContain('<br>');
});

it('is registered once, above every page in the panel', function () {
    // BasePage, not CreateRecord: the settings screens and anything added
    // later are covered by the same line.
    expect(file_get_contents(app_path('Providers/AppServiceProvider.php')))
        ->toContain('SaysWhatWentWrong::register();')
        ->and(file_get_contents(app_path('Filament/Support/SaysWhatWentWrong.php')))
        ->toContain('BasePage::$reportValidationErrorUsing');
});

it('replaces the messages written for developers', function () {
    // The ones an editor meets on an ordinary day. Each has to say what
    // happened and what to do, in a sentence somebody who has never heard the
    // word "field" can act on.
    $messages = require base_path('lang/en/validation.php');

    expect($messages['required'])->toContain('is needed')
        ->and($messages['required'])->not->toContain('field is required')
        ->and($messages['url'])->toContain('https://')
        ->and($messages['email'])->toContain('@')
        ->and($messages['image'])->toContain('JPG')
        ->and($messages['mimes'])->toContain('upload it again')
        ->and($messages['unique'])->toContain('already in use')
        ->and($messages['max']['file'])->toContain('too large')
        ->and($messages['max']['string'])->toContain('too long');
});

it('capitalises the field name where a message opens with it', function () {
    // :attribute prints the label as given; at the start of a sentence that
    // reads as a typo. :Attribute is the same value with its first letter up.
    $messages = require base_path('lang/en/validation.php');

    foreach (['required', 'url', 'email', 'image', 'mimes', 'dimensions'] as $rule) {
        expect($messages[$rule])->toStartWith(':Attribute');
    }

    expect($messages['max']['file'])->toStartWith(':Attribute')
        ->and($messages['max']['string'])->toStartWith(':Attribute');
});

it('keeps every message Laravel ships, so none of them prints as its own key', function () {
    // A partial validation.php does not fall back to the framework's copy —
    // a missing key renders as "validation.before_or_equal" on screen. This
    // file is Laravel 12.62's own, with ten lines rewritten.
    $messages = require base_path('lang/en/validation.php');

    foreach (['accepted', 'after', 'before', 'between', 'date', 'exists', 'in', 'integer', 'min', 'numeric', 'regex', 'same', 'size', 'string'] as $rule) {
        expect($messages)->toHaveKey($rule);
    }

    expect($messages)->toHaveKey('attributes')
        ->and($messages)->toHaveKey('custom');
});

it('says the account is already there, rather than that an address was taken', function () {
    // "The Email address has already been taken" reads as though somebody
    // grabbed a username. What it means is that this person already has an
    // account — a different thing to do about.
    $source = file_get_contents(app_path('Filament/Resources/Users/Schemas/UserForm.php'));

    expect($source)->toContain('Somebody already has an account with this email address')
        ->and($source)->toContain('inactive');
});

it('tells each kind of server failure apart', function () {
    // One message for every failure is wrong on most of them: "try again
    // later" does nothing about an expired session, and nothing about a
    // duplicate web address either. It is also what three editors saw while
    // adding faculty members, and it told them so little that none of them
    // could say which field had caused it.
    $panel = Filament::getPanel('admin');
    $notifications = $panel->getErrorNotifications();

    expect($notifications)->toHaveKeys([419, 403, 404, 500]);

    expect($notifications[419]['title'])->toContain('session')
        ->and($notifications[419]['body'])->toContain('sign in')
        // What they typed is still on screen; losing it is the real cost.
        ->and($notifications[419]['body'])->toContain('Copy');

    expect($notifications[403]['body'])->toContain('Nothing was changed')
        ->and($notifications[404]['body'])->toContain('refresh')
        ->and($notifications[500]['body'])->toContain('Nothing has been saved')
        ->and($notifications[500]['body'])->toContain('screenshot')
        // "Please try again later" was advice that fixed nothing.
        ->and($notifications[500]['body'])->not->toContain('try again later');
});
