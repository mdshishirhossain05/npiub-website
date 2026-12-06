<?php

use App\Filament\Resources\Users\Tables\UsersTable;
use App\Models\User;
use App\Support\StaffInvitation;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
});

function invitedStaffMember(): User
{
    $user = User::create([
        'name' => 'Tania Begum',
        'email' => 'tania@npiub.edu.bd',
        'password' => Hash::make(StaffInvitation::unusablePassword()),
        'is_active' => true,
    ]);

    $user->assignRole('editor');

    return $user;
}

it('issues a link that actually goes somewhere', function () {
    $link = StaffInvitation::link(invitedStaffMember());

    expect($link)->not->toBe('')
        ->and($link)->toStartWith('http')
        ->and($link)->toContain('password-reset');
});

it('puts the link in the box for copying', function () {
    $user = invitedStaffMember();
    $link = StaffInvitation::link($user);

    $html = view('filament.resources.users.sign-in-link', ['link' => $link, 'user' => $user])->render();

    // The link carries query parameters, so it appears in the value attribute
    // with its ampersands escaped — which is correct HTML, and what the input
    // hands back when the box is read.
    expect($html)->toContain(e($link))
        ->and($html)->toContain($user->name);
});

it('can still be copied where the browser refuses to do it for the page', function () {
    // navigator.clipboard exists only in a secure context, so over plain http
    // it is undefined. The old version threw there, copied nothing, and still
    // reported success — a button that lies is worse than one that fails.
    $user = invitedStaffMember();

    $html = view('filament.resources.users.sign-in-link', [
        'link' => StaffInvitation::link($user),
        'user' => $user,
    ])->render();

    expect($html)->toContain('isSecureContext')          // the clipboard path is guarded
        ->and($html)->toContain('execCommand')            // and there is a fallback
        ->and($html)->toContain('press')                  // and an instruction if both fail
        ->and($html)->toContain("state === 'copied'")     // success is reported, not assumed
        // Plain selectable text, not a readonly input: one click selects the
        // whole link and the browser's own copy works even where a script
        // cannot copy at all.
        ->and($html)->toContain('user-select:all')
        ->and($html)->not->toContain('<input');
});

it('does not submit the surrounding form when clicked', function () {
    // A submit button inside the modal closes it before anything is copied.
    $user = invitedStaffMember();

    $html = view('filament.resources.users.sign-in-link', [
        'link' => StaffInvitation::link($user),
        'user' => $user,
    ])->render();

    expect($html)->toContain('type="button"');
});

it('cancels the previous link each time a new one is issued', function () {
    $user = invitedStaffMember();

    $first = StaffInvitation::link($user);
    $second = StaffInvitation::link($user);

    expect($first)->not->toBe($second);
});

it('gives the two copy-link buttons names of their own', function () {
    // Filament finds an action by its name. Two actions sharing a name on one
    // table are one action to that lookup, so a click can resolve the wrong
    // twin — and if that twin is hidden for this row, Filament declines to
    // mount it: a spinner, no modal, and nothing in the log to explain it.
    // That is exactly how this failed, on rows for people who had never
    // signed in.
    $make = new ReflectionMethod(UsersTable::class, 'copySignInLink');
    $make->setAccessible(true);

    expect($make->invoke(null)->getName())->toBe('copySignInLink')
        ->and($make->invoke(null, 'copySignInLinkOnRow')->getName())->toBe('copySignInLinkOnRow');

    // And the row registration must actually pass one. Read from the source,
    // because a Filament table cannot be built outside a Livewire component
    // to be inspected properly.
    $source = file_get_contents(base_path('app/Filament/Resources/Users/Tables/UsersTable.php'));

    expect($source)->toContain("self::copySignInLink('copySignInLinkOnRow')");
});

// These three are security properties, not conveniences. A sign-in link sets
// the password on an account, so anybody holding one holds the account until
// it stops working — which means it has to stop working, exactly when it is
// supposed to.

it('refuses a link that has already been used', function () {
    $user = invitedStaffMember();
    $token = Password::broker()->createToken($user);

    $reset = fn () => Password::broker()->reset([
        'email' => $user->email,
        'password' => 'a-long-enough-password',
        'password_confirmation' => 'a-long-enough-password',
        'token' => $token,
    ], function (User $user, string $password) {
        $user->forceFill(['password' => Hash::make($password)])->save();
    });

    expect($reset())->toBe(Password::PASSWORD_RESET)
        // The second attempt is somebody re-using a link they should not have.
        ->and($reset())->toBe(Password::INVALID_TOKEN);
});

it('cancels the earlier link when a new one is issued', function () {
    $user = invitedStaffMember();

    $first = Password::broker()->createToken($user);
    Password::broker()->createToken($user);

    // Otherwise emailing a link and then copying one leaves two ways in, and
    // the one that was emailed is the one nobody is watching.
    expect(Password::broker()->tokenExists($user, $first))->toBeFalse();
});

it('keeps the link out of the database in a form anybody could use', function () {
    $user = invitedStaffMember();
    $token = Password::broker()->createToken($user);

    $stored = DB::table('password_reset_tokens')->where('email', $user->email)->value('token');

    // Stored hashed, like a password: reading the table must not hand anybody
    // a working link.
    expect($stored)->not->toBe($token)
        ->and($stored)->not->toContain($token);
});
