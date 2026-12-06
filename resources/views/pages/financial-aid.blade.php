<x-layouts.app :title="($page?->meta_title ?: $page?->title ?: 'Financial Aid & Scholarships').' — '.config('app.name')"
    description="Merit and need-based scholarships and tuition waivers at NPI University of Bangladesh.">

    @php
        $intro = $page?->excerpt ?: 'Merit and need-based waivers available to students.';
    @endphp

    <x-ui.page-hero :title="$page?->title ?: 'Financial Aid & Scholarships'" :eyebrow="$page?->eyebrow ?: 'Admissions'" :intro="$intro"
        :breadcrumbs="[['label' => 'Admissions', 'url' => url('/admissions')], ['label' => $page?->title ?: 'Financial Aid & Scholarships']]" />

    <section class="adm-agg wrap page">
        @if ($page && filled(trim(strip_tags((string) $page->content))))
            <div class="adm-agg-lead prose prose-academic max-w-none" data-reveal>
                {!! $page->content !!}
            </div>
        @endif

        <div class="adm-agg-sub" data-reveal>
            <h2 class="adm-fac-title">Scholarships by department</h2>
            <p class="adm-agg-note">Tuition waivers are awarded on academic results and special categories. The tables below show the indicative waiver for each department — final amounts are confirmed by the Admission Office at enrolment.</p>
        </div>

        @php $anySch = false; @endphp
        @foreach ($faculties as $faculty)
            @php
                $depts = $faculty->departments->filter(fn ($d) => ! empty($d->scholarship_groups) || filled($d->scholarship_info));
            @endphp
            @continue($depts->isEmpty())
            @php $anySch = true; @endphp

            <div class="adm-fac" data-reveal>
                <h3 class="adm-fac-sub">{{ $faculty->name }}</h3>

                @foreach ($depts as $dept)
                    @php $schGroups = collect($dept->scholarship_groups ?? [])->filter(fn ($g) => ! empty($g['rows'] ?? [])); @endphp
                    <article class="adm-dept" style="--accent: {{ $dept->accent() }};">
                        <header class="adm-dept-head">
                            <div class="adm-dept-id">
                                <span class="adm-dept-code">{{ $dept->short_name }}</span>
                                <h3 class="adm-dept-name">{{ $dept->name }}</h3>
                            </div>
                            <a class="adm-dept-link" href="{{ url('/departments/'.$dept->slug.'#admission') }}">
                                Department admission
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M17 8l4 4m0 0l-4 4m4-4H3"/></svg>
                            </a>
                        </header>

                        <div class="adm-sch-grid">
                            @foreach ($schGroups as $g)
                                @php $rows = collect($g['rows'] ?? [])->filter(fn ($r) => filled($r['label'] ?? null)); @endphp
                                @if ($rows->isNotEmpty())
                                    <div class="dadm-rich">
                                        @if (filled($g['title'] ?? null))<p class="dadm-subh">{{ $g['title'] }}</p>@endif
                                        <table>
                                            <thead><tr><th>Criteria</th><th>Waiver</th></tr></thead>
                                            <tbody>
                                                @foreach ($rows as $r)<tr><td>{{ $r['label'] }}</td><td>{{ $r['value'] ?? '' }}</td></tr>@endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                @endif
                            @endforeach
                        </div>

                        @if (filled($dept->scholarship_info))
                            <div class="dadm-rich prose prose-academic max-w-none">{!! $dept->scholarship_info !!}</div>
                        @endif
                    </article>
                @endforeach
            </div>
        @endforeach

        @unless ($anySch)
            <div class="adm-blank" data-reveal>
                <p>Scholarship details are being finalised. Please contact the Admission Office to learn about the waivers you may qualify for.</p>
            </div>
        @endunless

        <div class="adm-agg-foot" data-reveal>
            <p>Only one waiver applies per student (the highest for which they qualify), and a waiver is retained by maintaining the required CGPA. To see the fees these waivers apply to, visit <a href="{{ url('/tuition-fees') }}">Tuition Fees</a>. For eligibility and how to apply, contact the Admission Office.</p>
        </div>
    </section>
</x-layouts.app>
