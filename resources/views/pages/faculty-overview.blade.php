<x-layouts.app :title="$faculty->name.' — '.config('app.name')" :description="$faculty->seoDescription()">
    @php
        $accent = $faculty->accent_color ?: '#0f5a34';
        $cover = \App\Support\Picture::from($faculty, 'cover', 'large');
        $dean = $faculty->dean;

        $departments = $faculty->departments;
        $programCount = $departments->sum(fn ($d) => $d->programs->count());

        // Every fact here is already in the record. None of it was on a page.
        $ledger = \App\Support\Masthead::ledger([
            \App\Support\Masthead::count($departments->count(), 'Department', 'Departments'),
            \App\Support\Masthead::count($programCount, 'Programme', 'Programmes'),
            $dean?->name ? 'Dean: '.$dean->name : null,
        ]);

        $vision = trim((string) $faculty->vision);
        $mission = trim((string) $faculty->mission);
    @endphp

    <div class="dept" style="--accent: {{ $accent }};">
        <x-hero
            surface="department"
            :slides="[[
                'image' => $cover ?: null,
                'alt' => $faculty->name,
                'kicker' => 'Faculty',
                'title' => $faculty->name,
                'subtitle' => $faculty->summary,
            ]]"
            :facts="$ledger">
            <x-slot:actions>
                <a class="fh-link" href="#departments">Departments &amp; programmes
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                </a>
            </x-slot:actions>
        </x-hero>

        {{-- Vision and mission. Two rich editors in the panel that reached no
             page until now; shown only where something has been written. --}}
        @if ($vision || $mission)
            <section class="wrap page">
                <div class="facx-aims">
                    @if ($vision)
                        <div class="facx-aim">
                            <h2 class="glabel">Vision</h2>
                            <div class="prose prose-academic max-w-none">{!! $faculty->vision !!}</div>
                        </div>
                    @endif
                    @if ($mission)
                        <div class="facx-aim">
                            <h2 class="glabel">Mission</h2>
                            <div class="prose prose-academic max-w-none">{!! $faculty->mission !!}</div>
                        </div>
                    @endif
                </div>
            </section>
        @endif

        @if ($dean)
            <section class="wrap page" style="border-top:1px solid var(--line)">
                <x-ui.section-header eyebrow="Leadership" :title="'Dean of the '.$faculty->name" />
                <div class="dlead dlead-only mt-10">
                    {{-- The same card the department pages use for their dean,
                         so the two pages do not describe one person twice over
                         in two different shapes. --}}
                    @php $photo = \App\Support\Picture::from($dean, 'photo', 'thumb'); @endphp
                    <article class="dlead-card">
                        <a class="dlead-photo" href="{{ $dean->profileUrl() }}" aria-label="{{ $dean->name }}">
                            <span class="dlead-ini">{{ \App\Support\Initials::of($dean->name) }}</span>
                            @if ($photo)<img loading="lazy" decoding="async" src="{{ $photo }}" alt="{{ $dean->name }}" onerror="this.remove()">@endif
                        </a>
                        <p class="dlead-role">
                            <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2.6l2.6 5.3 5.8.8-4.2 4.1 1 5.8-5.2-2.7-5.2 2.7 1-5.8L3.6 8.7l5.8-.8z"/></svg>
                            Dean
                        </p>
                        <a class="dlead-name" href="{{ $dean->profileUrl() }}">{{ $dean->name }}</a>
                        @if ($dean->designation)<p class="dlead-desig">{{ $dean->designation }}</p>@endif
                        @if (filled($faculty->dean_quote))
                            <p class="dlead-quote">{{ \Illuminate\Support\Str::limit(trim(strip_tags((string) $faculty->dean_quote)), 220) }}</p>
                        @endif
                        <div class="dlead-foot">
                            <a class="dlead-btn" href="{{ $dean->profileUrl() }}">View Profile</a>
                        </div>
                    </article>
                </div>

                @if (filled($faculty->dean_message))
                    <div class="wrap-read prose prose-academic prose-reading mt-12">{!! $faculty->dean_message !!}</div>
                @endif
            </section>
        @endif

        {{-- The same rows the Academics page uses, so a reader who followed a
             link from it meets the list they already know. --}}
        <section id="departments" class="wrap page" style="border-top:1px solid var(--line)">
            <x-ui.section-header eyebrow="Academics" title="Departments &amp; programmes" />

            @forelse ($departments as $dept)
                @php
                    $blurb = \Illuminate\Support\Str::limit(trim(strip_tags((string) ($dept->tagline ?: $dept->summary))), 160);
                @endphp
                <div class="acad-dept @if ($dept->programs->isEmpty()) is-solo @endif mt-2" style="--accent: {{ $dept->accent() }}">
                    <div>
                        @if ($dept->short_name)
                            <span class="acad-code">{{ $dept->short_name }}</span>
                        @endif
                        <h3 class="acad-name">
                            <a href="{{ route('departments.show', $dept->slug) }}">{{ $dept->name }}<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14M13 6l6 6-6 6"/></svg></a>
                        </h3>
                        @if ($blurb)
                            <p class="acad-sum">{{ $blurb }}</p>
                        @endif
                    </div>

                    @if ($dept->programs->isNotEmpty())
                        <ul class="acad-progs">
                            @foreach ($dept->programs as $program)
                                @php
                                    $meta = array_filter([
                                        $program->levelLabel(),
                                        $program->duration,
                                        $program->credit_hours ? $program->credit_hours.' credits' : null,
                                    ]);
                                @endphp
                                <li class="acad-prog">
                                    <a href="{{ route('programs.show', $program->slug) }}">
                                        <span class="acad-prog-deg">{{ $program->degree ?: $program->levelLabel() }}</span>
                                        <span class="acad-prog-body">
                                            <span class="acad-prog-name">{{ $program->name }}</span>
                                            @if ($meta)
                                                <span class="acad-prog-meta">{{ implode(' · ', $meta) }}</span>
                                            @endif
                                        </span>
                                        <svg class="acad-prog-arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14M13 6l6 6-6 6"/></svg>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            @empty
                <p class="mt-6" style="color:var(--muted)">This faculty has no departments listed yet.</p>
            @endforelse

            <div class="art-back mt-12">
                <a href="{{ route('academics.index') }}">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="M19 12H5M11 18l-6-6 6-6"/></svg>
                    All faculties
                </a>
            </div>
        </section>
    </div>
</x-layouts.app>
