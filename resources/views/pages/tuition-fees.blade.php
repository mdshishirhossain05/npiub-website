<x-layouts.app :title="($page?->meta_title ?: $page?->title ?: 'Tuition Fees').' — '.config('app.name')"
    description="Programme costs, per-credit tuition and fees for every department at NPI University of Bangladesh.">

    @php
        $intro = $page?->excerpt ?: 'Programme costs, payment schedule and per-credit fees.';
    @endphp

    <x-ui.page-hero :title="$page?->title ?: 'Tuition Fees'" :eyebrow="$page?->eyebrow ?: 'Admissions'" :intro="$intro"
        :breadcrumbs="[['label' => 'Admissions', 'url' => url('/admissions')], ['label' => $page?->title ?: 'Tuition Fees']]" />

    <section class="adm-agg wrap page">
        @if ($page && filled(trim(strip_tags((string) $page->content))))
            <div class="adm-agg-lead prose prose-academic max-w-none" data-reveal>
                {!! $page->content !!}
            </div>
        @endif

        @php $anyFees = false; @endphp
        @foreach ($faculties as $faculty)
            @php
                $depts = $faculty->departments->filter(fn ($d) => filled($d->fee_intake) && (! empty($d->fee_items) || filled($d->fee_structure)));
            @endphp
            @continue($depts->isEmpty())
            @php $anyFees = true; @endphp

            <div class="adm-fac" data-reveal>
                <h2 class="adm-fac-title">{{ $faculty->name }}</h2>

                @foreach ($depts as $dept)
                    @php $feeItems = collect($dept->fee_items ?? [])->filter(fn ($r) => filled($r['description'] ?? null)); @endphp
                    <article id="fees-{{ $dept->slug }}" class="adm-dept" style="--accent: {{ $dept->accent() }};">
                        <header class="adm-dept-head">
                            <div class="adm-dept-id">
                                <span class="adm-dept-code">{{ $dept->short_name }}</span>
                                <h3 class="adm-dept-name">{{ $dept->name }}</h3>
                                <p>Effective intake · {{ $dept->fee_intake }}</p>
                            </div>
                            <a class="adm-dept-link" href="{{ url('/departments/'.$dept->slug.'#admission') }}">
                                Department admission
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M17 8l4 4m0 0l-4 4m4-4H3"/></svg>
                            </a>
                        </header>

                        @if ($feeItems->isNotEmpty())
                            <div class="dadm-rich">
                                <table>
                                    <thead><tr><th>Description</th><th>Cost (BDT)</th></tr></thead>
                                    <tbody>
                                        @foreach ($feeItems as $f)<tr><td>{{ $f['description'] }}</td><td>{{ $f['amount'] ?? '' }}</td></tr>@endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif

                        @if (filled($dept->fee_structure))
                            <div class="dadm-rich prose prose-academic max-w-none">{!! $dept->fee_structure !!}</div>
                        @endif
                    </article>
                @endforeach
            </div>
        @endforeach

        @unless ($anyFees)
            <div class="adm-blank" data-reveal>
                <p>Detailed fee schedules are being finalised. Please contact the Admission Office for current programme costs.</p>
            </div>
        @endunless

        <div class="adm-agg-foot" data-reveal>
            <p>Fees are payable each semester and may be revised. For published waivers, see <a href="{{ url('/financial-aid') }}">Financial Aid &amp; Scholarships</a>. For the official schedule and payment options, contact the <a href="{{ url('/office-admission') }}">Admission Office</a> or the <a href="{{ url('/office-finance-accounts') }}">Finance &amp; Accounts Office</a>.</p>
        </div>
    </section>
</x-layouts.app>
