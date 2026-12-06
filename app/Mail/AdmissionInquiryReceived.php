<?php

namespace App\Mail;

use App\Models\AdmissionInquiry;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Branded acknowledgement sent to a prospective student the moment they submit
 * the Request Information form — a professional first touch that sets clear
 * expectations while the admissions team follows up personally.
 */
class AdmissionInquiryReceived extends Mailable
{
    use Queueable;
    use SerializesModels;

    public function __construct(public AdmissionInquiry $inquiry) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'We have received your inquiry — NPI University of Bangladesh',
        );
    }

    public function content(): Content
    {
        return new Content(markdown: 'emails.admission-inquiry-received');
    }
}
