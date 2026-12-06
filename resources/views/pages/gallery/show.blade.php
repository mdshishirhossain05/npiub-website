<x-layouts.app :title="$album->title.' — '.config('app.name')" :description="$album->description">
    <x-ui.page-hero :title="$album->title" eyebrow="Gallery"
        :intro="$album->description"
        :breadcrumbs="[['label' => 'Gallery', 'url' => url('/galleries')], ['label' => $album->title]]" />

    <section class="wrap page">
        @php
            $meta = collect([
                $album->images->count().' '.\Illuminate\Support\Str::plural('photo', $album->images->count()),
                $album->event_date?->format('F Y'),
                $album->location,
                $album->department?->name,
            ])->filter();
        @endphp
        @if ($meta->isNotEmpty())
            <div class="mb-9 flex flex-wrap items-center gap-x-3 gap-y-1 text-sm" style="color:var(--muted)">
                @foreach ($meta as $i => $m)
                    @if ($i > 0)<span class="h-1 w-1 rounded-full" style="background:var(--line)"></span>@endif
                    <span>{{ $m }}</span>
                @endforeach
            </div>
        @endif

        @if ($album->images->isNotEmpty())
            <div class="gal-grid">
                @foreach ($album->images as $image)
                    @php
                        $full = \App\Support\Picture::from($image, 'image', 'large');
                        $thumb = \App\Support\Picture::from($image, 'image', 'thumb') ?: $full;
                        $cap = $image->title ?: $album->title;
                    @endphp
                    <figure class="album-photo">
                    <button type="button" class="gal-cell" data-lb-open data-full="{{ $full }}" data-cap="{{ $cap }}" aria-label="View “{{ $cap }}”">
                        <x-ui.image-frame :src="$thumb ?: null" :alt="$cap" ratio="aspect-square" />
                        <span class="gal-zoom" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M15 3h6v6"/><path d="M9 21H3v-6"/><path d="M21 3l-7 7"/><path d="M3 21l7-7"/></svg>
                        </span>
                    </button>
                    @if (filled($image->title) && $image->title !== $album->title)<figcaption>{{ $image->title }}</figcaption>@endif
                    </figure>
                @endforeach
            </div>

            <x-ui.lightbox />
        @else
            <div class="border-y py-16 text-center" style="border-color:var(--line)">
                <x-site.empty compact
                    title="No photographs in this album yet"
                    note="They will appear here once the album has been filled in." />
                <p class="mt-1 text-sm" style="color:var(--muted)">Photos will appear here once they are added.</p>
            </div>
        @endif

        <div class="mt-12">
            <a href="{{ url('/galleries') }}" class="inline-flex items-center gap-2 text-sm font-medium" style="color:var(--green)">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M15 6l-6 6 6 6"/></svg>
                All albums
            </a>
        </div>
    </section>
</x-layouts.app>
