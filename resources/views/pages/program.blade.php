<x-layouts.app :title="$program->seoTitle().' — '.config('app.name')" :description="$program->seoDescription()">
    {{-- Header --}}
    <section class="degree-cover">
        <div class="wrap page">
            <x-ui.breadcrumbs :items="[
                ['label' => 'Academics', 'url' => url('/academics')],
                $program->department ? ['label' => $program->department->name, 'url' => url('/departments/'.$program->department->slug)] : ['label' => 'Programmes'],
                ['label' => $program->name],
            ]" />
            <div class="degree-spread">
            <div class="degree-heading">
            <div class="mt-8 flex flex-wrap items-center gap-3">
                <span class="glabel">{{ $program->levelLabel() }}{{ $program->degree ? ' · '.$program->degree : '' }}</span>
                @if ($program->is_admission_open && (! $program->application_deadline || $program->application_deadline->gte(today())))
                    <span class="rounded-full px-3 py-1 text-xs font-bold uppercase tracking-wide" style="background:var(--action);color:#fff">Admission open</span>
                @endif
            </div>
            <h1 class="mt-3 font-serif text-3xl font-semibold tracking-tight sm:text-[2.6rem]" style="color:var(--ink)">{{ $program->name }}</h1>

            </div>
            <dl class="degree-facts">
                @foreach ([
                    'Duration' => empty($program->entry_routes) ? $program->duration : null,
                    'Credits' => empty($program->entry_routes) && $program->credit_hours ? $program->credit_hours.' credit hours' : null,
                    'Seats' => $program->seats,
                    'Department' => $program->department?->name,
                    'Apply by' => $program->application_deadline?->format('d M Y'),
                ] as $label => $value)
                    @if (filled($value))
                        <div>
                            <dt>{{ $label }}</dt>
                            <dd>{{ $value }}</dd>
                        </div>
                    @endif
                @endforeach
            </dl>
            </div>

            @if ($program->entry_routes)
                <section class="entry-routes">
                    <h2>Compare entry routes</h2>
                    <table><thead><tr><th scope="col">Entry qualification</th><th scope="col">Duration</th><th scope="col">Credits</th></tr></thead>
                    <tbody>@foreach ($program->entry_routes as $row)
                        <tr><th scope="row">{{ $row['qualification'] }}</th><td>{{ $row['duration'] }}</td><td>{{ $row['credits'] }}</td></tr>
                    @endforeach</tbody></table>
                </section>
            @endif
            <div class="mt-8 flex flex-wrap gap-3">
                @php
                    $requirements = match ($program->level) {
                        'undergraduate' => 'admissions.undergraduate',
                        'graduate', 'postgraduate' => 'admissions.graduate',
                        default => 'admissions',
                    };
                    $dept = $program->department;
                    $feeAnchor = $dept?->is_active && $dept->faculty?->is_active && filled($dept->fee_intake)
                        && (! empty($dept->fee_items) || filled($dept->fee_structure)) ? '#fees-'.$dept->slug : '';
                @endphp
                <a class="btn-primary" href="{{ route($requirements) }}">Admission requirements</a>
                <a class="btn-outline" href="{{ route('admissions.fees').$feeAnchor }}">Tuition &amp; fees</a>
                <a class="btn-outline" href="{{ route('admissions.financial-aid') }}">Scholarships</a>
                @if ($program->department)
                    <a class="btn-outline" href="{{ url('/departments/'.$program->department->slug) }}">Visit department</a>
                @endif
            </div>
        </div>
    </section>

    {{-- Body --}}
    <section class="wrap page">
        <div class="space-y-12">
            @foreach ([
                'Overview' => $program->overview,
                'Curriculum' => $program->curriculum,
                'Career Prospects' => $program->career_prospects,
                'Admission Requirements' => $program->admission_requirements,
                'Fees & Funding' => $program->fees,
            ] as $heading => $content)
                @if (filled($content))
                    <div data-reveal>
                        <h2 class="border-b pb-3 font-serif text-2xl font-semibold" style="border-color:var(--line);color:var(--ink)">{{ $heading }}</h2>
                        <div class="prose prose-academic mt-5 max-w-none">{!! $content !!}</div>
                    </div>
                @endif
            @endforeach

            @if ($related->isNotEmpty())
                <div data-reveal>
                    <h2 class="border-b pb-3 font-serif text-2xl font-semibold" style="border-color:var(--line);color:var(--ink)">Other programmes in {{ $program->department?->name }}</h2>
                    <div class="mt-6 grid gap-4 sm:grid-cols-2">
                        @foreach ($related as $r)
                            <a class="rounded border p-5 transition hover:border-[color:var(--gold)]" style="border-color:var(--line);background:var(--surface)" href="{{ url('/programmes/'.$r->slug) }}">
                                <div class="text-xs font-semibold uppercase tracking-wider" style="color:var(--gold)">{{ ucfirst($r->level) }}</div>
                                <h3 class="mt-1.5 font-serif text-lg" style="color:var(--ink)">{{ $r->name }}</h3>
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    </section>
</x-layouts.app>
