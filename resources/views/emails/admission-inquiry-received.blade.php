@php
    $phone = \App\Models\SiteSetting::get('contact', 'phone');
    $email = \App\Models\SiteSetting::get('contact', 'email');
    $about = filled($inquiry->program_label) ? ' about **'.$inquiry->program_label.'**' : '';
@endphp
<x-mail::message>
# Thank you, {{ $inquiry->name }}

We have received your inquiry{!! $about !!} at **NPI University of Bangladesh**.

Our admissions team will get in touch with you within **two working days**. In the meantime, you may find these pages helpful:

<x-mail::button :url="url('/admissions')" color="success">
Admission Information
</x-mail::button>

- **Tuition fees:** [{{ url('/tuition-fees') }}]({{ url('/tuition-fees') }})
- **Financial aid & scholarships:** [{{ url('/financial-aid') }}]({{ url('/financial-aid') }})

If you have an urgent question, please contact our Admission Office at **{{ $phone }}** or **{{ $email }}**.

Warm regards,<br>
**Admission Office**<br>
NPI University of Bangladesh

<x-slot:subcopy>
This is an automated acknowledgement — there is no need to reply to this email. Our team will contact you personally.
</x-slot:subcopy>
</x-mail::message>
