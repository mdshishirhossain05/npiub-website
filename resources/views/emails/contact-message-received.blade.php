@php
    $phone = \App\Models\SiteSetting::get('contact', 'phone');
    $email = \App\Models\SiteSetting::get('contact', 'email');
    $regarding = filled($message->subject) ? ' regarding **'.$message->subject.'**' : '';
@endphp
<x-mail::message>
# Thank you, {{ $message->name }}

We have received your message{!! $regarding !!} and appreciate you reaching out to **NPI University of Bangladesh**.

A member of our team will review your message and respond within **two working days**.

If your matter is urgent, please contact us directly at **{{ $phone }}** or **{{ $email }}**.

Warm regards,<br>
NPI University of Bangladesh

<x-slot:subcopy>
This is an automated acknowledgement — there is no need to reply to this email. Our team will get back to you personally.
</x-slot:subcopy>
</x-mail::message>
