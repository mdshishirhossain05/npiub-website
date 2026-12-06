<?php

namespace App\Livewire;

use App\Mail\AdmissionInquiryReceived;
use App\Models\AdmissionInquiry;
use App\Models\Program;
use App\Models\SiteSetting;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Livewire\Attributes\Validate;
use Livewire\Component;

/**
 * Admission inquiry form with inline, real-time validation — each field is
 * checked as the applicant leaves it, and the form submits without a full page
 * reload. Includes a honeypot to quietly absorb bot submissions.
 */
class AdmissionInquiryForm extends Component
{
    #[Validate('required|string|max:255')]
    public string $name = '';

    #[Validate('required|email|max:255')]
    public string $email = '';

    #[Validate('nullable|string|max:50')]
    public string $phone = '';

    #[Validate('nullable|integer|exists:programs,id')]
    public ?string $program_id = null;

    #[Validate('nullable|string|max:2000')]
    public string $message = '';

    /** Honeypot — real users never fill this. */
    public string $website = '';

    public bool $sent = false;

    /** Validate a single field as soon as the user finishes with it. */
    public function updated(string $field): void
    {
        // An unselected <select> binds as an empty string; store it as null so
        // the nullable/exists rules and the foreign key behave correctly.
        if ($field === 'program_id' && $this->program_id === '') {
            $this->program_id = null;
        }

        if ($field !== 'website') {
            $this->validateOnly($field);
        }
    }

    public function submit(): void
    {
        // Silently succeed for bots without persisting anything.
        if ($this->website !== '') {
            $this->sent = true;

            return;
        }

        if ($this->program_id === '') {
            $this->program_id = null;
        }

        $data = $this->validate();
        unset($data['website']);

        if (! empty($data['program_id'])) {
            $data['program_label'] = optional(Program::find($data['program_id']))->name;
        }

        $inquiry = AdmissionInquiry::create($data);

        // Notify the admissions team, but never let a mail failure (e.g. an
        // SMTP hiccup on shared hosting) break the applicant's submission —
        // the inquiry is already saved and visible in the admin panel.
        $to = SiteSetting::get('contact', 'email', config('mail.from.address'));
        if ($to) {
            try {
                Mail::raw(
                    "New admission inquiry from {$inquiry->name} <{$inquiry->email}>\nProgramme: {$inquiry->program_label}\n\n{$inquiry->message}",
                    fn ($m) => $m->to($to)->replyTo($inquiry->email, $inquiry->name)->subject('New admission inquiry — NPIUB')
                );
            } catch (\Throwable $e) {
                Log::warning('Admission inquiry notification email failed: '.$e->getMessage());
            }
        }

        // Send the applicant a branded acknowledgement — also non-fatal.
        try {
            Mail::to($inquiry->email)->send(new AdmissionInquiryReceived($inquiry));
        } catch (\Throwable $e) {
            Log::warning('Admission inquiry acknowledgement email failed: '.$e->getMessage());
        }

        $this->reset(['name', 'email', 'phone', 'program_id', 'message']);
        $this->sent = true;
    }

    public function getProgramsProperty()
    {
        return Program::query()->where('is_active', true)->orderBy('level')->orderBy('name')->get();
    }

    public function render()
    {
        return view('livewire.admission-inquiry-form', [
            'programs' => $this->programs,
        ]);
    }
}
