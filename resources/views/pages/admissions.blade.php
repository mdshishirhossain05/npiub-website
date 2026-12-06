<x-layouts.app :title="'Admissions — '.config('app.name')" description="Admission process, requirements, and inquiry for NPI University of Bangladesh.">
    <x-ui.page-hero section="admissions" title="Admissions" eyebrow="Join NPIUB" :breadcrumbs="[['label' => 'Admissions']]"
        :intro="$intro" />

    <section class="wrap page">
        <div class="grid gap-16 lg:grid-cols-12">
            {{-- Left: process, programmes, requirements --}}
            <div class="lg:col-span-7">
                <x-ui.section-header eyebrow="How to apply" title="A simple, four-step process" />
                <ol class="mt-10 space-y-8">
                    @foreach ($steps as $i => $step)
                        <li class="flex gap-5">
                            <span class="flex h-11 w-11 flex-none items-center justify-center border font-serif text-lg font-semibold" style="border-color:var(--gold);color:var(--green);border-radius:2px">{{ $i + 1 }}</span>
                            <div>
                                <h3 class="font-serif text-lg font-semibold" style="color:var(--ink)">{{ $step['title'] }}</h3>
                                @if (filled($step['description'] ?? null))
                                    <p class="mt-1" style="color:var(--muted)">{{ $step['description'] }}</p>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ol>

                {{-- Programmes grouped by level, linked to their pages --}}
                @if ($programs->isNotEmpty())
                    <div class="mt-16">
                        <h2 class="font-serif text-xl font-semibold tracking-tight" style="color:var(--ink)">Degree programmes</h2>
                        @foreach ($programs->groupBy('level') as $level => $group)
                            <div class="mt-6">
                                <div class="glabel">{{ ucfirst($level ?: 'Programmes') }}</div>
                                <div class="mt-3 border-y" style="border-color:var(--line)">
                                    @foreach ($group as $program)
                                        <a href="{{ url('/programmes/'.$program->slug) }}" class="group flex items-center justify-between gap-4 border-t py-3.5 transition first:border-t-0" style="border-color:var(--line)">
                                            <div class="min-w-0">
                                                <span class="transition group-hover:opacity-80" style="color:var(--ink)">{{ $program->name }}</span>
                                                {{-- The closing date is in the record and was never shown. On
                                                     a page whose whole purpose is to get somebody to apply,
                                                     it is the one fact with a consequence for being late. --}}
                                                @php
                                                    $open = $program->is_admission_open && (! $program->application_deadline || $program->application_deadline->gte(today()));
                                                    $facts = collect([
                                                        $program->duration,
                                                        $program->department?->name,
                                                        $open && $program->application_deadline
                                                            ? 'Apply by '.$program->application_deadline->format('j M Y')
                                                            : null,
                                                    ])->filter();
                                                @endphp
                                                @if ($facts->isNotEmpty())
                                                    <span class="block text-xs" style="color:var(--muted)">{{ $facts->implode(' · ') }}</span>
                                                @endif
                                            </div>
                                            @if ($open)
                                                <span class="flex-none rounded-full px-2.5 py-0.5 text-[.62rem] font-bold uppercase tracking-wide" style="background:var(--action);color:#fff">Open</span>
                                            @endif
                                        </a>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            {{-- Right: inquiry form + office card --}}
            <div class="lg:col-span-5">
                <div class="space-y-8 lg:sticky lg:top-28">
                    <div id="inquiry" tabindex="-1"><livewire:admission-inquiry-form /></div>

                    <div class="rounded border p-6" style="border-color:var(--line);background:var(--surface)">
                        <div class="glabel">Admissions Office</div>
                        @php
                            $officePhone = \App\Models\SiteSetting::get('contact', 'phone');
                            $officeEmail = \App\Models\SiteSetting::get('contact', 'email');
                            $officeTel = \App\Support\Dial::tel($officePhone);
                            $officeMail = \App\Support\Dial::mailto($officeEmail);
                        @endphp
                        <dl class="mt-4 space-y-3 text-sm">
                            <div><dt class="inline" style="color:var(--muted)">Phone:</dt> <dd class="inline font-medium" style="color:var(--ink)">@if ($officeTel)<a href="{{ $officeTel }}" class="hover:underline">{{ $officePhone }}</a>@else{{ $officePhone }}@endif</dd></div>
                            <div><dt class="inline" style="color:var(--muted)">Email:</dt> <dd class="inline font-medium" style="color:var(--ink)">@if ($officeMail)<a href="{{ $officeMail }}" class="hover:underline">{{ $officeEmail }}</a>@else{{ $officeEmail }}@endif</dd></div>
                            <div><dt class="inline" style="color:var(--muted)">Hours:</dt> <dd class="inline font-medium" style="color:var(--ink)">{{ \App\Models\SiteSetting::get('contact', 'hours') }}</dd></div>
                        </dl>
                        <div class="mt-5 flex flex-wrap gap-3 text-sm">
                            <a class="font-semibold" style="color:var(--green)" href="{{ url('/downloads') }}">Forms &amp; Prospectus →</a>
                            <a class="font-semibold" style="color:var(--green)" href="{{ url('/contact') }}">Contact us →</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Full-width: required documents + fees & aid, so the page stays balanced --}}
        <div class="mt-16 grid gap-12 border-t pt-12 lg:grid-cols-2" style="border-color:var(--line)">
            <div>
                <h2 class="font-serif text-xl font-semibold tracking-tight" style="color:var(--ink)">Required documents</h2>
                <ul class="mt-5 grid gap-2.5 sm:grid-cols-2 lg:grid-cols-1 xl:grid-cols-2">
                    @foreach ($documents as $doc)
                        <li class="flex gap-3 text-sm" style="color:var(--ink-soft)"><span style="color:var(--gold)">✓</span><span>{{ $doc }}</span></li>
                    @endforeach
                </ul>
            </div>

            <div>
                <h2 class="font-serif text-xl font-semibold tracking-tight" style="color:var(--ink)">Fees, scholarships &amp; aid</h2>
                <p class="mt-4 leading-relaxed" style="color:var(--ink-soft)">NPI University of Bangladesh keeps quality education affordable, with merit- and need-based waivers, and support for freedom-fighter families, siblings and outstanding results. Explore the full details:</p>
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
        </div>
    </section>
</x-layouts.app>
