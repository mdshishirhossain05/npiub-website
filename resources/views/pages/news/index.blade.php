<x-layouts.app :title="'News — '.config('app.name')" description="Latest news and stories from NPI University of Bangladesh.">
    <x-ui.page-hero section="news" title="News" eyebrow="Campus Life" :breadcrumbs="[['label' => 'News']]"
        intro="Stories, achievements, and happenings across the NPIUB community." />

    <section class="wrap page">
        {{-- Category filter --}}
        @if ($categories->isNotEmpty())
            <x-ui.filter-bar>
                <x-ui.filter-select label="Category" param="category" :current="$category"
                    all="All categories"
                    :options="\App\Support\CategoryLabel::map($categories)" />
            </x-ui.filter-bar>
        @endif

        {{-- Featured article --}}
        @if ($featured)
            @php $fcover = \App\Support\Picture::from($featured, 'cover', 'large'); @endphp
            <a href="{{ url('/news/'.$featured->slug) }}" class="news-lead group mb-14 grid overflow-hidden md:grid-cols-2" style="border-color:var(--line)">
                <div class="relative overflow-hidden" style="aspect-ratio:16/10;background:var(--ground-2)">
                    <img src="{{ $fcover ?: \App\Support\Crest::at(300) }}" alt="{{ $featured->title }}" class="h-full w-full object-cover transition duration-500 group-hover:scale-105" style="{{ $fcover ? '' : 'object-fit:contain;padding:12%' }}"
                         onerror="this.onerror=null;this.src='{{ \App\Support\Crest::at(300) }}';this.classList.remove('object-cover','group-hover:scale-105');this.style.cssText='object-fit:contain;padding:12%;opacity:.4'">
                </div>
                <div class="flex flex-col justify-center p-8 lg:p-10">
                    <div class="flex items-center gap-3 text-xs uppercase tracking-wider" style="color:var(--muted)">
                        <span class="font-semibold" style="color:var(--gold)">{{ \App\Support\CategoryLabel::for($featured->category) }}</span>
                        <span class="h-1 w-1 rounded-full" style="background:var(--line)"></span>
                        <span>{{ $featured->published_at?->format('M d, Y') }}</span>
                    </div>
                    <h2 class="mt-3 font-serif text-2xl font-semibold leading-snug tracking-tight lg:text-3xl" style="color:var(--ink)">{{ $featured->title }}</h2>
                    @if ($featured->excerpt)
                        <p class="mt-3 line-clamp-3 leading-relaxed" style="color:var(--muted)">{{ $featured->excerpt }}</p>
                    @endif
                    <span class="more mt-5">Read story</span>
                </div>
            </a>
        @endif

        @if ($news->isNotEmpty())
            <div class="grid gap-x-8 gap-y-12 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($news as $article)
                    <x-cards.news-card :article="$article" />
                @endforeach
            </div>
            <div class="mt-12">{{ $news->links() }}</div>
        @elseif (! $featured)
            <x-site.empty
                title="No news yet"
                note="Announcements and stories from around the university will appear here."
                :action="url('/notices')"
                action-label="See official notices" />
        @endif
    </section>
</x-layouts.app>
