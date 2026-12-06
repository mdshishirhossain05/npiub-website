<?php

namespace App\Http\Controllers;

use App\Filament\Pages\AdmissionsSettings;
use App\Mail\AdmissionInquiryReceived;
use App\Models\AdmissionInquiry;
use App\Models\Faculty;
use App\Models\Page;
use App\Models\Program;
use App\Models\SiteSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;

class AdmissionController extends Controller
{
    public function index(): View
    {
        $programs = Program::query()->where('is_active', true)->with('department')
            ->orderBy('level')->orderBy('name')->get();

        // Editable text (admin panel → Admissions Page), with sensible defaults.
        $steps = SiteSetting::get('admissions', 'steps');
        $documents = SiteSetting::get('admissions', 'documents');

        return view('pages.admissions', [
            'programs' => $programs,
            'intro' => SiteSetting::get('admissions', 'intro', AdmissionsSettings::DEFAULT_INTRO),
            'steps' => filled($steps) ? json_decode($steps, true) : AdmissionsSettings::DEFAULT_STEPS,
            'documents' => filled($documents) ? json_decode($documents, true) : AdmissionsSettings::DEFAULT_DOCUMENTS,
        ]);
    }

    /**
     * University-wide tuition fees, aggregated live from each department's own
     * admission data (the single source of truth edited from the department
     * form). The editable intro comes from the tuition-fees CMS page.
     */
    public function tuitionFees(): View
    {
        return view('pages.tuition-fees', [
            'page' => Page::query()->where('slug', 'tuition-fees')->first(),
            'faculties' => Faculty::activeNav(),
        ]);
    }

    /**
     * University-wide financial aid: the editable scholarship policy (from the
     * financial-aid CMS page) plus each department's waiver tables, aggregated
     * live from the same department admission data.
     */
    public function financialAid(): View
    {
        return view('pages.financial-aid', [
            'page' => Page::query()->where('slug', 'financial-aid')->first(),
            'faculties' => Faculty::activeNav(),
        ]);
    }

    /** Comprehensive undergraduate admission details page. */
    public function undergraduate(): View
    {
        return $this->levelPage('admission-undergraduate', 'undergraduate');
    }

    /** Comprehensive graduate admission details page. */
    public function graduate(): View
    {
        return $this->levelPage('admission-graduate', 'graduate');
    }

    /**
     * A single, self-contained admission details page for one level — the
     * editable overview/requirements (CMS page) plus that level's programmes,
     * the shared how-to-apply steps and required documents, and links to the
     * fee and scholarship pages. Everything a prospective student needs, in
     * one place.
     */
    protected function levelPage(string $slug, string $level): View
    {
        $page = Page::query()->where('slug', $slug)->where('is_published', true)->firstOrFail();

        $steps = SiteSetting::get('admissions', 'steps');
        $documents = SiteSetting::get('admissions', 'documents');

        return view('pages.admission-level', [
            'page' => $page,
            'level' => $level,
            'programs' => Program::query()->where('is_active', true)->where('level', $level)
                ->with('department')->orderBy('name')->get(),
            'steps' => filled($steps) ? json_decode($steps, true) : AdmissionsSettings::DEFAULT_STEPS,
            'documents' => filled($documents) ? json_decode($documents, true) : AdmissionsSettings::DEFAULT_DOCUMENTS,
        ]);
    }

    public function storeInquiry(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'program_id' => ['nullable', 'exists:programs,id'],
            'message' => ['nullable', 'string', 'max:2000'],
            'website' => ['prohibited'],
        ], [], ['website' => 'spam field']);

        unset($data['website']);
        if (! empty($data['program_id'])) {
            $data['program_label'] = optional(Program::find($data['program_id']))->name;
        }

        $inquiry = AdmissionInquiry::create($data);

        $to = SiteSetting::get('contact', 'email', config('mail.from.address'));
        if ($to) {
            try {
                Mail::raw(
                    "New admission inquiry from {$inquiry->name} <{$inquiry->email}>\nProgram: {$inquiry->program_label}\n\n{$inquiry->message}",
                    fn ($m) => $m->to($to)->replyTo($inquiry->email, $inquiry->name)->subject('New admission inquiry — NPIUB')
                );
            } catch (\Throwable $e) {
                Log::warning('Admission inquiry notification email failed: '.$e->getMessage());
            }
        }

        try {
            Mail::to($inquiry->email)->send(new AdmissionInquiryReceived($inquiry));
        } catch (\Throwable $e) {
            Log::warning('Admission inquiry acknowledgement email failed: '.$e->getMessage());
        }

        return back()->with('status', 'Thank you — your inquiry has been received. Our admissions team will contact you shortly.');
    }
}
