<?php

namespace App\Mail;

use App\Models\ContactMessage;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Branded acknowledgement sent to anyone who submits the contact form, so they
 * know their message reached us and when to expect a reply.
 */
class ContactMessageReceived extends Mailable
{
    use Queueable;
    use SerializesModels;

    public function __construct(public ContactMessage $message) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Thank you for contacting NPI University of Bangladesh',
        );
    }

    public function content(): Content
    {
        return new Content(markdown: 'emails.contact-message-received');
    }
}
