<?php

namespace App\Support;

use App\Models\User;
use App\Notifications\StaffInvitationNotification;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

/**
 * Bringing a new member of staff into the panel.
 *
 * No password is ever chosen for somebody else and none is ever put in an
 * email. The account is created with a random secret nobody knows, and the
 * person is sent a link that lets them set their own password once. That way a
 * password never exists anywhere it could be read later — not in an inbox, not
 * in a chat message, not in this codebase.
 *
 * The link is a Laravel password-reset token: stored hashed, replaced whenever
 * a new one is issued, deleted the moment it is used, and expired after a day
 * (config/auth.php). Reusing the framework's machinery here is deliberate —
 * hand-rolled invitation tokens are exactly the kind of thing that quietly gets
 * security wrong.
 */
class StaffInvitation
{
    /**
     * A password nobody holds. The account cannot be signed into until the
     * person follows their link and chooses one.
     */
    public static function unusablePassword(): string
    {
        return Str::random(64);
    }

    /**
     * Issue a fresh sign-in link. Any link issued earlier stops working, so a
     * "resend" also cancels an invitation that went to the wrong address.
     */
    public static function link(User $user): string
    {
        $token = Password::broker()->createToken($user);

        return Filament::getPanel('admin')->getResetPasswordUrl($token, $user);
    }

    /** The invitation reached the person's inbox. */
    public const SENT = 'sent';

    /** This site has no mail set up, so nothing was attempted. */
    public const NOT_CONFIGURED = 'not_configured';

    /** Mail is set up but the server refused it. */
    public const FAILED = 'failed';

    /**
     * Whether email leaving this site can actually reach anybody.
     *
     * Laravel's "log" and "array" mailers accept every message and quietly
     * discard it — no exception, no delivery. Without this check the panel
     * reports a sent invitation that only ever reached a log file, which is
     * worse than an error: the administrator stops looking for the problem.
     */
    public static function canDeliverEmail(): bool
    {
        $mailer = config('mail.default');
        $transport = config("mail.mailers.{$mailer}.transport", $mailer);

        return ! in_array($transport, ['log', 'array', 'null'], true);
    }

    /**
     * Send the invitation, and say what actually happened.
     *
     * Mail on shared hosting fails for dull reasons — an SMTP password typed
     * wrong, a mailbox not created yet, or none configured at all. In every one
     * of those cases the caller shows the link on screen instead, so nobody is
     * left waiting for an email that is never coming.
     *
     * invited_at is recorded either way: the account is waiting to be let in
     * regardless of how its link travels.
     *
     * @return self::SENT|self::NOT_CONFIGURED|self::FAILED
     */
    public static function send(User $user, ?User $invitedBy = null): string
    {
        $user->forceFill(['invited_at' => now()])->save();

        if (! self::canDeliverEmail()) {
            return self::NOT_CONFIGURED;
        }

        try {
            $user->notify(new StaffInvitationNotification(
                self::link($user),
                $invitedBy?->name,
            ));

            return self::SENT;
        } catch (\Throwable $e) {
            Log::warning('Staff invitation email could not be sent', [
                'user' => $user->email,
                'error' => $e->getMessage(),
            ]);

            return self::FAILED;
        }
    }
}
