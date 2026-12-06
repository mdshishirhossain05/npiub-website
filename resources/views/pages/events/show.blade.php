<x-layouts.app :title="$event->seoTitle().' — '.config('app.name')" :description="$event->seoDescription()"
    :ogImage="$event->getFirstMediaUrl('cover') ?: null" ogType="article">
    @push('schema')
        <script type="application/ld+json">
        {!! json_encode(array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'Event',
            'name' => $event->title,
            'startDate' => optional($event->starts_at)->toAtomString(),
            'endDate' => optional($event->ends_at)->toAtomString(),
            'eventAttendanceMode' => $event->is_online ? 'https://schema.org/OnlineEventAttendanceMode' : 'https://schema.org/OfflineEventAttendanceMode',
            'location' => $event->venue ? ($event->is_online
                ? ['@type' => 'VirtualLocation', 'url' => $event->registration_url ?: url()->current()]
                : ['@type' => 'Place', 'name' => $event->venue]) : null,
            'organizer' => $event->organizer ? ['@type' => 'Organization', 'name' => $event->organizer] : ['@type' => 'Organization', 'name' => config('app.name')],
        ]), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}
        </script>
    @endpush
    <article class="wrap-read page">
        <x-ui.breadcrumbs :items="[['label' => 'Events', 'url' => url('/events')], ['label' => $event->title]]" />
        <div class="mt-8 flex flex-wrap items-center gap-3">
            @if ($event->is_online)
                <span class="rounded-full px-3 py-1 text-xs font-bold uppercase tracking-wide" style="background:var(--action);color:#fff">Online</span>
            @endif
            @if ($event->starts_at && $event->starts_at->isFuture())
                <span class="rounded-full border px-3 py-1 text-xs font-bold uppercase tracking-wide" style="border-color:var(--gold);color:var(--gold)">Upcoming</span>
            @endif
        </div>
        <h1 class="mt-3 font-serif text-3xl font-semibold tracking-tight sm:text-4xl lg:text-[3rem]" style="color:var(--ink)">{{ $event->title }}</h1>

        <div class="event-facts mt-5 flex flex-wrap gap-x-8 gap-y-2 border-y py-4 text-sm" style="border-color:var(--line)">
            <div><span style="color:var(--muted)">Date</span>
                <span class="font-medium" style="color:var(--ink)">{{ $event->starts_at?->format('F d, Y') }}@if ($event->ends_at && $event->ends_at->toDateString() !== $event->starts_at?->toDateString()) – {{ $event->ends_at->format('F d, Y') }}@endif</span>
            </div>
            <div><span style="color:var(--muted)">Time</span>
                <span class="font-medium" style="color:var(--ink)">{{ $event->starts_at?->format('g:i A') }}@if ($event->ends_at) – {{ $event->ends_at->format('g:i A') }}@endif</span>
            </div>
            @if ($event->venue)<div><span style="color:var(--muted)">{{ $event->is_online ? 'Platform' : 'Venue' }}</span> <span class="font-medium" style="color:var(--ink)">{{ $event->venue }}</span></div>@endif
            @if ($event->organizer)<div><span style="color:var(--muted)">Organised by</span> <span class="font-medium" style="color:var(--ink)">{{ $event->organizer }}</span></div>@endif
            @if ($event->capacity)<div><span style="color:var(--muted)">Capacity</span> <span class="font-medium" style="color:var(--ink)">{{ $event->capacity }}</span></div>@endif
        </div>

        @php $cover = $event->getFirstMediaUrl('cover'); @endphp
        @if ($cover)<div class="framed mt-8"><img src="{{ $cover }}" alt="{{ $event->title }}" class="w-full object-cover" onerror="this.closest('.framed').remove()"></div>@endif

        <div class="prose prose-academic mt-8 max-w-none">{!! $event->description !!}</div>

        @if ($event->registration_url && (! ($event->ends_at ?? $event->starts_at) || ($event->ends_at ?? $event->starts_at)->isFuture()))
            <div class="mt-10">
                <a href="{{ $event->registration_url }}" target="_blank" rel="noopener" class="btn-primary inline-flex">Register for this event
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                </a>
            </div>
        @endif

        <div class="mt-10 border-t pt-6" style="border-color:var(--line)">
            <a href="{{ url('/events') }}" class="inline-flex items-center gap-2 text-sm font-semibold" style="color:var(--green)">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M19 12H5M11 18l-6-6 6-6"/></svg>
                All events
            </a>
        </div>

        @if ($related->isNotEmpty())
            <div class="mt-16 border-t pt-10" style="border-color:var(--line)">
                <h2 class="mb-6 font-serif text-xl font-semibold tracking-tight" style="color:var(--ink)">Other events</h2>
                <div class="grid gap-8 sm:grid-cols-3">
                    @foreach ($related as $item)
                        <a href="{{ url('/events/'.$item->slug) }}" class="group block">
                            <div class="framed"><x-ui.image-frame :src="\App\Support\Picture::from($item, 'cover', 'thumb')" :alt="$item->title" ratio="aspect-16/10" /></div>
                            <p class="mt-3 text-xs uppercase tracking-wider" style="color:var(--gold)">{{ $item->starts_at?->format('M d, Y') }}</p>
                            <h3 class="mt-1 font-serif font-semibold leading-snug tracking-tight transition group-hover:opacity-80" style="color:var(--ink)">{{ $item->title }}</h3>
                        </a>
                    @endforeach
                </div>
            </div>
        @endif
    </article>
</x-layouts.app>
