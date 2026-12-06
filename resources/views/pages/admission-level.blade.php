<x-layouts.app :title="$page->seoTitle().' — '.config('app.name')" :description="$page->seoDescription()">
    @php
        $levelLabel = ucfirst($level);
        $office = fn ($k) => \App\Models\SiteSetting::get('contact', $k);
    @endphp

    <x-ui.page-hero :title="$page->title" eyebrow="Admissions" :intro="$page->excerpt"
        :breadcrumbs="[['label' => 'Admissions', 'url' => url('/admissions')], ['label' => $page->title]]" />

    <section class="wrap page">
        {{-- Overview & requirements (editable from the CMS page) --}}
        @if (filled(trim(strip_tags((string) $page->content))))
            <div class="prose prose-academic max-w-none" data-reveal>
                {!! $page->content !!}
            </div>
        @endif

        {{-- Programmes at this level --}}
        @if ($programs->isNotEmpty())
            <div class="mt-16" data-reveal>
                <x-ui.section-header eyebrow="Programmes" :title="$levelLabel.' programmes offered'" />
                <div class="mt-8 grid gap-5 sm:grid-cols-2">
                    @foreach ($programs as $program)
                        <a href="{{ url('/programmes/'.$program->slug) }}" class="group flex items-start justify-between gap-4 rounded border p-6 transition hover:shadow-sm" style="border-color:var(--line);background:var(--surface)">
                            <div class="min-w-0">
                                <h3 class="font-serif text-lg font-semibold" style="color:var(--ink)">{{ $program->name }}</h3>
                                <p class="mt-1.5 text-sm" style="color:var(--muted)">
                                    {{ collect([$program->degree, $program->duration, $program->department?->name])->filter()->implode(' · ') }}
                                </p>
                                @if ($program->is_admission_open)
                                    <span class="mt-3 inline-block rounded-full px-2.5 py-0.5 text-[.62rem] font-bold uppercase tracking-wide" style="background:var(--action);color:#fff">Admission open</span>
                                @endif
                            </div>
                            <svg class="mt-1 flex-none" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="var(--green)" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 8l4 4m0 0l-4 4m4-4H3"/></svg>
                        </a>
                    @endforeach
                </div>
            </div>
        @endif

        {{-- How to apply + required documents --}}
        <div class="mt-16 grid gap-12 lg:grid-cols-2" data-reveal>
            <div>
                <h2 class="font-serif text-xl font-semibold tracking-tight" style="color:var(--ink)">How to apply</h2>
                <ol class="mt-6 space-y-6">
                    @foreach ($steps as $i => $step)
                        <li class="flex gap-4">
                            <span class="flex h-10 w-10 flex-none items-center justify-center border font-serif font-semibold" style="border-color:var(--gold);color:var(--green);border-radius:2px">{{ $i + 1 }}</span>
                            <div>
                                <h3 class="font-serif font-semibold" style="color:var(--ink)">{{ $step['title'] }}</h3>
                                @if (filled($step['description'] ?? null))
                                    <p class="mt-0.5 text-sm" style="color:var(--muted)">{{ $step['description'] }}</p>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ol>
            </div>

            <div>
                <h2 class="font-serif text-xl font-semibold tracking-tight" style="color:var(--ink)">Required documents</h2>
                <ul class="mt-6 space-y-2.5">
                    @foreach ($documents as $doc)
                        <li class="flex gap-3 text-sm" style="color:var(--ink-soft)"><span style="color:var(--gold)">✓</span><span>{{ $doc }}</span></li>
                    @endforeach
                </ul>
            </div>
        </div>

        {{-- Fees & financial aid --}}
        <div class="mt-16 border-t pt-12" style="border-color:var(--line)" data-reveal>
            <h2 class="font-serif text-xl font-semibold tracking-tight" style="color:var(--ink)">Fees &amp; financial aid</h2>
            <p class="mt-3 max-w-2xl leading-relaxed" style="color:var(--ink-soft)">Quality education kept affordable, with merit- and need-based tuition waivers. See the full details for every department:</p>
            <div class="mt-6 grid gap-3 sm:grid-cols-2">
                <a href="{{ url('/tuition-fees') }}" class="group block rounded border p-5 transition hover:shadow-sm" style="border-color:var(--line);background:var(--surface)">
                    <h3 class="font-serif text-base font-semibold" style="color:var(--ink)">Tuition Fees</h3>
                    <p class="mt-1 text-sm" style="color:var(--muted)">Per-credit costs for every department.</p>
                    <span class="mt-3 inline-block text-sm font-semibold" style="color:var(--green)">View fees →</span>
                </a>
                <a href="{{ url('/financial-aid') }}" class="group block rounded border p-5 transition hover:shadow-sm" style="border-color:var(--line);background:var(--surface)">
                    <h3 class="font-serif text-base font-semibold" style="color:var(--ink)">Financial Aid</h3>
                    <p class="mt-1 text-sm" style="color:var(--muted)">Scholarships and tuition waivers.</p>
                    <span class="mt-3 inline-block text-sm font-semibold" style="color:var(--green)">View aid →</span>
                </a>
            </div>
        </div>

        {{-- Apply CTA + office --}}
        <div class="mt-16 rounded border p-8 sm:p-10" style="border-color:var(--line);background:var(--ground-2)" data-reveal>
            <div class="flex flex-col items-start justify-between gap-6 sm:flex-row sm:items-center">
                <div>
                    <h2 class="font-serif text-2xl font-semibold tracking-tight" style="color:var(--ink)">Ready to apply?</h2>
                    <p class="mt-2 max-w-xl leading-relaxed" style="color:var(--ink-soft)">Submit an inquiry and our admissions team will guide you through every step. You can also reach the Admission Office directly at <span class="font-medium" style="color:var(--ink)">{{ $office('phone') }}</span> or <span class="font-medium" style="color:var(--ink)">{{ $office('email') }}</span>.</p>
                </div>
                <a class="btn-primary flex-none" href="{{ url('/admissions') }}">Apply for Admission</a>
            </div>
        </div>
    </section>
</x-layouts.app>
