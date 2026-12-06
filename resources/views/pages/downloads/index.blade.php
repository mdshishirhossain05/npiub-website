<x-layouts.app :title="'Downloads — '.config('app.name')" description="Forms, prospectus, and documents from NPI University of Bangladesh.">
    <x-ui.page-hero section="downloads" title="Downloads" eyebrow="Documents & Forms" :breadcrumbs="[['label' => 'Downloads']]"
        intro="Prospectus, application forms, results, and official documents." />

    <section class="wrap-read page">
        @if ($categories->isNotEmpty() || $q)
            <x-ui.filter-bar>
                <x-ui.filter-search param="q" placeholder="Search documents…" />
                @if ($categories->isNotEmpty())
                    <x-ui.filter-select label="Category" param="category" :current="$cat"
                        all="All categories"
                        :options="\App\Support\CategoryLabel::map($categories)" />
                @endif
            </x-ui.filter-bar>
        @endif

        @forelse ($downloads as $category => $items)
            <div class="dl-group">
                <h2 class="glabel mb-4">{{ $category ? \App\Support\CategoryLabel::for($category) : 'Documents' }}</h2>
                @foreach ($items as $download)
                    @php
                        $file = $download->getFirstMedia('file');
                        $kind = \App\Support\FileKind::label($file?->file_name);
                    @endphp
                    <a @if ($file) href="{{ $file->getUrl() }}" target="_blank" rel="noopener" @endif class="dl-row">
                        {{-- The extension in type, not an outline of a page: it is
                             the one thing that tells two rows apart at a glance.
                             Read aloud rather than hidden, because it is now the
                             only place the format is given. --}}
                        <span class="dl-ext" data-kind="{{ $kind }}">{{ $kind ?: '—' }}</span>
                        <span class="dl-body">
                            <span class="dl-title">{{ $download->title }}</span>
                            @if ($download->description)
                                <span class="dl-desc">{{ $download->description }}</span>
                            @endif
                            <span class="dl-meta">
                                @if ($file)<span>{{ $file->humanReadableSize }}</span>@endif
                                {{-- The file's own date, not the record's. An
                                     edited title should not make a two-year-old
                                     form look like this morning's. --}}
                                @if ($file?->created_at)<span>Added {{ $file->created_at->format('j M Y') }}</span>@endif
                            </span>
                        </span>
                        <span class="dl-go">
                            <span class="dl-go-word">{{ $file ? 'Download' : 'File unavailable' }}</span>
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v12m0 0l-5-5m5 5l5-5M5 20h14"/></svg>
                        </span>
                    </a>
                @endforeach
            </div>
        @empty
            @if ($q || $cat)
                <x-site.empty
                    title="No documents match your search"
                    note="Try a different word, or browse everything from the start."
                    :action="url('/downloads')"
                    action-label="Show all documents" />
            @else
                <x-site.empty
                    title="No documents published yet"
                    note="Prospectuses, application forms and official notices appear here as the university publishes them."
                    :action="url('/contact')"
                    action-label="Ask the office" />
            @endif
        @endforelse
    </section>
</x-layouts.app>
