<x-layouts.app :title="'Research &amp; Publications — '.config('app.name')" description="Research, publications and scholarly work from NPI University of Bangladesh.">
    <x-ui.page-hero section="research" title="Research & Publications" eyebrow="Scholarship" :breadcrumbs="[['label' => 'Research']]"
        intro="Papers, projects and scholarly work from the faculty and students of NPI University of Bangladesh." />

    <section class="wrap page">
        {{-- Category filter --}}
        @if ($categories->isNotEmpty())
            <x-ui.filter-bar>
                <x-ui.filter-select label="Category" param="category" :current="$category"
                    all="All categories"
                    :options="\App\Support\CategoryLabel::map($categories)" />
            </x-ui.filter-bar>
        @endif

        {{-- Featured item --}}
        @if ($featured)
            @php $fcover = \App\Support\Picture::from($featured, 'cover', 'large'); @endphp
            <a href="{{ url('/research/'.$featured->slug) }}" class="publication-lead group mb-14 grid overflow-hidden border md:grid-cols-2" style="border-color:var(--line)">
                <div class="relative overflow-hidden" style="aspect-ratio:16/10;background:var(--ground-2)">
                    <img src="{{ $fcover ?: \App\Support\Crest::at(300) }}" alt="{{ $featured->title }}" class="h-full w-full object-cover transition duration-500 group-hover:scale-105" style="{{ $fcover ? '' : 'object-fit:contain;padding:12%' }}"
                         onerror="this.onerror=null;this.src='{{ \App\Support\Crest::at(300) }}';this.classList.remove('object-cover','group-hover:scale-105');this.style.cssText='object-fit:contain;padding:12%;opacity:.4'">
                </div>
                <div class="flex flex-col justify-center p-8 lg:p-10">
                    <div class="flex items-center gap-3 text-xs uppercase tracking-wider" style="color:var(--muted)">
                        <span class="font-semibold" style="color:var(--gold)">{{ \App\Support\CategoryLabel::for($featured->category ?: 'Research') }}</span>
                        <span class="h-1 w-1 rounded-full" style="background:var(--line)"></span>
                        <span>{{ $featured->published_at?->format('M d, Y') }}</span>
                    </div>
                    <h2 class="mt-3 font-serif text-2xl font-semibold leading-snug tracking-tight lg:text-3xl" style="color:var(--ink)">{{ $featured->title }}</h2>
                    @if ($featured->excerpt)
                        <p class="mt-3 line-clamp-3 leading-relaxed" style="color:var(--muted)">{{ $featured->excerpt }}</p>
                    @endif
                    @if ($featured->author_name)
                        <p class="mt-4 text-sm" style="color:var(--muted)">By <span style="color:var(--ink-soft)">{{ $featured->author_name }}</span></p>
                    @endif
                    <span class="more mt-5">Read publication</span>
                </div>
            </a>
        @endif

        @if ($items->isNotEmpty())
            <div class="publication-list">
                @foreach ($items as $item)
                    <x-cards.research-card :article="$item" />
                @endforeach
            </div>
            <div class="mt-12">{{ $items->links() }}</div>
        @elseif (! $featured)
            <x-site.empty
                title="No publications yet"
                note="Papers, projects and other work by our faculty and students will be listed here as they are published."
                :action="url('/faculty')"
                action-label="Meet our faculty" />
        @endif
    </section>
</x-layouts.app>
