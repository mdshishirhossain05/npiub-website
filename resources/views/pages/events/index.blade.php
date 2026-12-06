<x-layouts.app :title="'Events — '.config('app.name')" description="Upcoming and past events at NPI University of Bangladesh.">
    <x-ui.page-hero section="events" title="Events" eyebrow="What's On" :breadcrumbs="[['label' => 'Events']]"
        intro="Convocations, seminars, workshops, and cultural programmes at NPIUB." />

    <section class="wrap page">
        @if ($upcoming->isNotEmpty())
            <h2 class="font-serif text-2xl font-semibold tracking-tight" style="color:var(--ink)">Upcoming</h2>
            @php $byMonth = $upcoming->groupBy(fn ($e) => $e->starts_at?->format('F Y')); @endphp
            <div class="mt-8">
                @foreach ($byMonth as $month => $events)
                    <div class="evt-month">
                        <h3 class="evt-month-label">{{ $month }}</h3>
                        @foreach ($events as $event)
                            <a href="{{ url('/events/'.$event->slug) }}" class="evt-row group">
                                <span class="evt-date">
                                    <span class="evt-day">{{ $event->starts_at?->format('d') }}</span>
                                    <span class="evt-dow">{{ $event->starts_at?->format('D') }}</span>
                                </span>
                                <span class="evt-body">
                                    <span class="evt-title">{{ $event->title }}</span>
                                    <span class="evt-meta">{{ $event->starts_at?->format('g:i A') }}@if ($event->venue) · {{ $event->venue }}@endif</span>
                                </span>
                                <svg class="evt-go" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                            </a>
                        @endforeach
                    </div>
                @endforeach
            </div>
        @endif

        <div class="{{ $upcoming->isNotEmpty() ? 'mt-16' : '' }}">
            <h2 class="font-serif text-2xl font-semibold tracking-tight" style="color:var(--ink)">Past events</h2>
            @if ($past->isNotEmpty())
                <div class="mt-8 grid gap-x-8 gap-y-10 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($past as $event)
                        <a href="{{ url('/events/'.$event->slug) }}" class="group block">
                            <div class="framed"><x-ui.image-frame :src="\App\Support\Picture::from($event, 'cover', 'thumb')" :alt="$event->title" ratio="aspect-16/10" /></div>
                            <p class="mt-3 text-xs uppercase tracking-wider" style="color:var(--gold)">{{ $event->starts_at?->format('M d, Y') }}</p>
                            <h3 class="mt-1 font-serif font-semibold tracking-tight transition group-hover:opacity-80" style="color:var(--ink)">{{ $event->title }}</h3>
                        </a>
                    @endforeach
                </div>
                <div class="mt-10">{{ $past->links() }}</div>
            @else
                <x-site.empty compact
                    title="No past events yet"
                    note="Once an event has taken place it moves here, so you can look back over the year." />
            @endif
        </div>
    </section>
</x-layouts.app>
