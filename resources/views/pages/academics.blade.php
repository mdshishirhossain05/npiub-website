<x-layouts.app :title="'Academics — '.config('app.name')" description="Faculties, departments and programmes at NPI University of Bangladesh.">
    {{-- The wording here is only the fallback; what the page shows is the
         row in `pages`, which an editor owns. Both say the same thing, and
         neither counts the faculties out loud any more. --}}
    <x-ui.page-hero section="academics" title="Academics" eyebrow="Faculties & Departments" :breadcrumbs="[['label' => 'Academics']]"
        intro="The university teaches through its faculties and their departments. Every programme it offers is listed here, with the degree it leads to, its length and the credits it carries." />

    <section class="wrap page">
        <form class="programme-finder" method="get" action="{{ route('academics.index') }}">
            <label for="degree-term">Find a programme<input id="degree-term" type="search" name="q" maxlength="200" value="{{ $term }}" placeholder="Degree, subject or department"></label>
            <label for="degree-level">Degree level<select id="degree-level" name="level"><option value="">All levels</option>
                @foreach (['undergraduate', 'graduate', 'postgraduate', 'diploma', 'certificate'] as $option)
                    <option value="{{ $option }}" @selected($level === $option)>{{ ucfirst($option) }}</option>
                @endforeach
            </select></label>
            <button class="btn-primary" type="submit">Find programmes</button>
        </form>
        @if ($term !== '' || $level !== '')
            <p class="finder-count">{{ $programs->count() }} matching {{ \Illuminate\Support\Str::plural('programme', $programs->count()) }} · <a href="{{ route('academics.index') }}">Clear filters</a></p>
            @forelse ($programs as $program)
                <a class="degree-result" href="{{ route('programs.show', $program->slug) }}">
                    <span><small>{{ $program->levelLabel() }} · {{ $program->department?->name }}</small>{{ $program->name }}</span><span aria-hidden="true">→</span>
                </a>
            @empty
                <p>Try the department abbreviation, such as CSE, or choose another degree level.</p>
            @endforelse
        @else
        @foreach ($faculties as $faculty)
            @php $deptCount = $faculty->departments->count(); @endphp
            <div class="acad-fac" data-reveal>
                <div class="acad-fac-h">
                    {{-- The faculty's own page, which holds its vision, its
                         mission and its dean. Nothing linked to it before,
                         because there was nothing to link to. --}}
                    <h2><a href="{{ route('faculty.show', $faculty->slug) }}">{{ $faculty->name }}</a></h2>
                    <span class="acad-fac-n">{{ $deptCount }} {{ \Illuminate\Support\Str::plural('department', $deptCount) }}</span>
                </div>

                @foreach ($faculty->departments as $dept)
                    @php
                        $deptPrograms = $programs->where('department_id', $dept->id);
                        // Cast, because a department with neither would hand
                        // strip_tags() a null and earn a deprecation notice.
                        $blurb = \Illuminate\Support\Str::limit(trim(strip_tags((string) ($dept->tagline ?: $dept->summary))), 160);
                    @endphp
                    <div class="acad-dept @if ($deptPrograms->isEmpty()) is-solo @endif" style="--accent: {{ $dept->accent() }}">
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

                        @if ($deptPrograms->isNotEmpty())
                            {{-- Each programme has a page of its own, which this
                                 page used to print as plain text. --}}
                            <ul class="acad-progs">
                                @foreach ($deptPrograms as $program)
                                    @php
                                        $meta = array_filter([
                                            $program->levelLabel(),
                                            empty($program->entry_routes) ? $program->duration : count($program->entry_routes).' entry pathways',
                                            empty($program->entry_routes) && $program->credit_hours ? $program->credit_hours.' credits' : null,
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
                @endforeach
            </div>
        @endforeach
        @endif
    </section>
</x-layouts.app>
