<x-layouts.app :title="($page?->meta_title ?: $page?->title ?: 'Academic Calendar').' — '.config('app.name')"
    description="Semester dates, registration, examinations and holidays at NPI University of Bangladesh.">

    @php
        $intro = $page?->excerpt ?: 'Semester dates, registration, examinations and holidays for the academic year.';
    @endphp

    <x-ui.page-hero :title="$page?->title ?: 'Academic Calendar'" :eyebrow="$page?->eyebrow ?: 'Academic Year'" :intro="$intro"
        :breadcrumbs="[['label' => 'Academics', 'url' => url('/academics')], ['label' => $page?->title ?: 'Academic Calendar']]" />

    <section class="acal-wrap wrap-read page">
        @if ($page && filled(trim(strip_tags((string) $page->content))))
            <div class="acal-lead prose prose-academic max-w-none" data-reveal>
                {!! $page->content !!}
            </div>
        @endif

        @if ($terms->count() > 1)
            <nav class="term-links" aria-label="Academic terms">
                @foreach ($terms as $term)
                    <a href="#term-{{ $term->getKey() }}">{{ $term->title }}</a>
                @endforeach
            </nav>
        @endif
        @forelse ($terms as $term)
            @php
                $events = collect($term->events ?? [])->filter(fn ($e) => filled($e['event'] ?? null));
            @endphp
            <article id="term-{{ $term->getKey() }}" class="acal-term {{ $term->is_current ? 'is-current' : '' }}" data-reveal>
                <header class="acal-term-head">
                    <div class="acal-term-id">
                        <h2 class="acal-term-title">{{ $term->title }}</h2>
                        @if (filled($term->session))
                            <span class="acal-term-session">{{ $term->session }}</span>
                        @endif
                    </div>
                    @if ($term->is_current)
                        <span class="acal-term-pill">
                            <span class="acal-pill-dot" aria-hidden="true"></span>
                            Current semester
                        </span>
                    @endif
                </header>

                @if ($events->isNotEmpty())
                    <ol class="acal-events">
                        @foreach ($events as $e)
                            <li class="acal-event">
                                <span class="acal-date">{{ $e['date'] ?? '' }}</span>
                                <span class="acal-body">
                                    <span class="acal-name">{{ $e['event'] }}</span>
                                    @if (filled($e['note'] ?? null))
                                        <span class="acal-note">{{ $e['note'] }}</span>
                                    @endif
                                </span>
                            </li>
                        @endforeach
                    </ol>
                @else
                    <p class="acal-empty">Dates for this term will be published soon.</p>
                @endif
            </article>
        @empty
            <div class="acal-blank" data-reveal>
                <p>The academic calendar for the current year will be published here soon. Please check back, or contact the Registrar’s office for term dates.</p>
            </div>
        @endforelse

        <p class="acal-foot" data-reveal>
            Dates are indicative and may be revised. For the official schedule and any updates, please refer to notices from the Registrar and the Controller of Examinations.
        </p>
    </section>
</x-layouts.app>
