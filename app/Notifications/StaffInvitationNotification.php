<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * The email a new member of staff receives.
 *
 * Deliberately not queued: this site runs on shared hosting where no queue
 * worker is running, so a queued invitation would sit in the jobs table for
 * ever and the administrator would be told it had been sent.
 */
class StaffInvitationNotification extends Notification
{
    public function __construct(
        protected string $link,
        protected ?string $invitedBy = null,
    ) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $site = config('app.name');
        $hours = (int) ceil(config('auth.passwords.users.expire') / 60);

        $mail = (new MailMessage)
            ->subject('Your '.$site.' admin account')
            ->greeting('Hello '.$notifiable->name.',');

        $mail->line($this->invitedBy
            ? $this->invitedBy.' has created an account for you on the '.$site.' website admin panel.'
            : 'An account has been created for you on the '.$site.' website admin panel.');

        return $mail
            ->line('Your sign-in address is **'.$notifiable->email.'**. Choose your password using the button below — nobody else knows it, and nobody else can see it.')
            ->action('Set your password', $this->link)
            ->line('This link works once and expires in '.$hours.' hours. If it has expired, ask whoever invited you to send a new one.')
            ->line('If you were not expecting this email, you can ignore it — the account cannot be used until a password is set.')
            ->salutation('— '.$site);
    }
}
