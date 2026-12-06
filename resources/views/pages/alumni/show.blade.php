<x-layouts.app :title="$person->name.' — '.config('app.name')">
    @php
        $accent = $person->department?->accent() ?: '#0f5a34';
        $photo = $person->getFirstMediaUrl('photo') ?: null;
        $initials = \App\Support\Initials::of($person->name);
        $role = $person->current_position ?: trim(collect([$person->designation, $person->company])->filter()->implode(', '));
        $dept = $person->department?->name ?: $person->department_label;
        $meta = collect([
            $person->batch ? 'Batch '.$person->batch : null,
            $person->graduation_year ? 'Class of '.$person->graduation_year : null,
        ])->filter();
        // WhatsApp sat in the panel beside the email and the two social
        // links, under a section headed "Contact & visibility", and was the
        // only one of the four that reached no page.
        $socials = array_filter([
            'LinkedIn' => $person->linkedin, 'Facebook' => $person->facebook,
            'WhatsApp' => \App\Support\Dial::whatsapp($person->whatsapp),
            'Email' => \App\Support\Dial::mailto($person->email),
        ]);
        // Their words, or none — the same rule the home page uses.
        $quote = \App\Support\OwnWords::quote($person->testimonial, $person->name);
        // Treat "empty" rich-text (e.g. "<p></p>", &nbsp;) as blank so empty
        // sections don't render just a heading.
        $hasText = fn ($v) => filled(trim(preg_replace('/\x{00a0}|&nbsp;/u', ' ', strip_tags((string) $v))));
        // A seeder narrated a career for every graduate whose biography was
        // empty, and credited each of them with the same three achievements.
        // Those paragraphs are not theirs, so the sections stay closed until
        // the university writes something real.
        $bio = \App\Support\OwnWords::prose($person->bio);
        $achievements = \App\Support\OwnWords::prose($person->achievements);
        $hasBio = $hasText($bio);
        $hasAch = $hasText($achievements);
    @endphp

    <div class="dept alp" style="--accent: {{ $accent }};">
        {{-- ===== HEADER ===== --}}
        <section class="dband dband--tint">
            <div class="dband-in">
                <x-ui.breadcrumbs :items="[['label' => 'Alumni', 'url' => url('/alumni')], ['label' => $person->name]]" />
                <div class="alp-head">
                    <div class="alp-photo">
                        <span class="alp-ini">{{ $initials }}</span>
                        @if ($photo)<img src="{{ $photo }}" alt="{{ $person->name }}" onerror="this.remove()">@endif
                    </div>
                    <div class="alp-id">
                        <span class="dhead-kicker">{{ $dept ? $dept.' · Alumnus' : 'Alumnus' }}</span>
                        <h1 class="alp-name">{{ $person->name }}</h1>
                        @if ($role)<p class="alp-role">{{ $role }}</p>@endif
                        @if ($meta->isNotEmpty())<div class="alp-meta">{{ $meta->implode('  ·  ') }}</div>@endif
                        @if (! empty($socials))
                            <div class="alp-socials">
                                @foreach ($socials as $label => $u)
                                    <a class="alp-social" href="{{ $u }}" @if ($label !== 'Email') target="_blank" rel="noopener" @endif>{{ $label }}</a>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </section>

        {{-- ===== BODY ===== --}}
        <section class="dband">
            <div class="dband-in">
                <div class="alp-body">
                    @if ($quote !== '')
                        <blockquote class="alp-quote">
                            <span class="alp-quote-mark" aria-hidden="true">&ldquo;</span>
                            <p>{{ $quote }}</p>
                        </blockquote>
                    @endif

                    @if ($hasBio)
                        <section data-reveal>
                            <h2 class="fprof-h">Biography</h2>
                            <div class="prose prose-academic max-w-none mt-6">
                                <x-ui.rich-text :value="$bio" />
                            </div>
                        </section>
                    @endif

                    @if ($hasAch)
                        <section data-reveal>
                            <h2 class="fprof-h">Achievements</h2>
                            <div class="prose prose-academic max-w-none mt-6">
                                <x-ui.rich-text :value="$achievements" />
                            </div>
                        </section>
                    @endif

                    @unless ($quote !== '' || $hasBio || $hasAch)
                        <p class="alp-empty">More about this graduate is coming soon.</p>
                    @endunless
                </div>
            </div>
        </section>
    </div>
</x-layouts.app>
