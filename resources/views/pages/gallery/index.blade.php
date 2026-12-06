<x-layouts.app :title="'Gallery — '.config('app.name')" description="Photographs from convocations, laboratories, campus events and student life at NPI University of Bangladesh in Manikganj, Dhaka.">
    <x-ui.page-hero section="galleries" title="Gallery" eyebrow="Campus in Pictures" :breadcrumbs="[['label' => 'Gallery']]"
        intro="Moments from campus life, events, and academic activities." />

    <section class="wrap page">
        {{-- Filter albums by department / section --}}
        @if ($departments->isNotEmpty())
            <x-ui.filter-bar>
                <x-ui.filter-select label="Section" param="department" :current="$deptSlug"
                    all="All sections"
                    :options="$departments->mapWithKeys(fn ($d) => [$d->slug => $d->name])->all()" />
            </x-ui.filter-bar>
        @endif

        @if ($albums->isNotEmpty())
            <h2 class="sr-only">Photo albums</h2>
            <div class="album-collection grid gap-x-8 gap-y-12 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($albums as $album)
                    @php
                        $cover = \App\Support\Picture::from($album, 'cover', 'large')
                            ?: \App\Support\Picture::from($album->images->first(), 'image', 'thumb');
                    @endphp
                    <a href="{{ url('/galleries/'.$album->slug) }}" class="group block">
                        <div class="relative overflow-hidden rounded" style="aspect-ratio:4/3;background:var(--ground-2)">
                            <div class="absolute inset-0 flex items-center justify-center">
                                <img loading="lazy" decoding="async" src="{{ \App\Support\Crest::at(300) }}" alt="" class="h-1/2 w-1/2 object-contain opacity-25">
                            </div>
                            @if ($cover)
                                <img src="{{ $cover }}" alt="{{ $album->title }}" loading="lazy" onerror="this.remove()"
                                     class="relative z-[1] h-full w-full object-cover transition duration-500 group-hover:scale-105">
                            @endif
                            <div class="absolute inset-x-0 bottom-0 z-[2] flex items-center justify-between px-4 py-2.5 text-xs font-medium text-white"
                                 style="background:linear-gradient(0deg,rgba(6,17,11,.85),transparent)">
                                <span>{{ $album->images_count }} photos</span>
                                @if ($album->event_date)<span>{{ $album->event_date->format('M Y') }}</span>@endif
                            </div>
                        </div>
                        <div class="mt-4">
                            <h3 class="font-serif text-lg font-semibold tracking-tight transition group-hover:opacity-80" style="color:var(--ink)">{{ $album->title }}</h3>
                            @if ($album->location)
                                <p class="mt-0.5 text-sm" style="color:var(--muted)">{{ $album->location }}</p>
                            @endif
                        </div>
                    </a>
                @endforeach
            </div>
            <div class="mt-12">{{ $albums->links() }}</div>
        @else
            <x-site.empty
                title="No albums yet"
                note="Photographs from convocations, campus events and student life will be collected here."
                :action="url('/news')"
                action-label="Read the latest news" />
        @endif
    </section>
</x-layouts.app>
