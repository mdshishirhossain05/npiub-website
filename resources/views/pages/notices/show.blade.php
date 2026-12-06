<x-layouts.app :title="$notice->seoTitle().' — '.config('app.name')" :description="$notice->seoDescription()">
    <article class="wrap-read page">
        <x-ui.breadcrumbs :items="[['label' => 'Notices', 'url' => url('/notices')], ['label' => $notice->title]]" />

        <div class="mt-8 flex flex-wrap items-center gap-3 text-sm uppercase tracking-wider" style="color:var(--muted)">
            <span class="font-semibold" style="color:var(--gold)">{{ \App\Support\CategoryLabel::for($notice->category) }}</span>
            <span class="h-1 w-1 rounded-full" style="background:var(--line)"></span>
            <span>{{ $notice->notice_date?->format('F d, Y') }}</span>
            @if ($notice->isPinned())
                <span class="h-1 w-1 rounded-full" style="background:var(--line)"></span>
                <span class="font-semibold" style="color:var(--crimson)">Important</span>
            @endif
        </div>

        <h1 class="mt-4 font-serif text-3xl font-semibold tracking-tight sm:text-4xl" style="color:var(--ink)">{{ $notice->title }}</h1>
        @if ($notice->published_by)
            <p class="mt-2 text-sm" style="color:var(--muted)">Published by {{ $notice->published_by }}</p>
        @endif

        @php $file = $notice->getFirstMedia('attachment'); @endphp
        @if ($file)
            <a href="{{ $file->getUrl() }}" target="_blank" rel="noopener"
               class="mt-8 inline-flex items-center gap-2 border px-4 py-2.5 text-sm font-medium transition" style="border-color:var(--line);color:var(--ink);border-radius:2px">
                <svg class="h-5 w-5" style="color:var(--green)" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 10v6m0 0l-3-3m3 3l3-3m2 6H7a2 2 0 01-2-2V6a2 2 0 012-2h5l5 5v9a2 2 0 01-2 2z"/></svg>
                Open attachment <span class="file-spec">{{ \App\Support\FileKind::label($file->file_name) ?: 'File' }} · {{ $file->humanReadableSize }}</span>
            </a>
        @endif

        <div class="prose prose-academic mt-8 max-w-none">
            {!! $notice->description !!}
        </div>

        @if ($related->isNotEmpty())
            <div class="mt-16 border-t pt-10" style="border-color:var(--line)">
                <h2 class="font-serif text-xl font-semibold tracking-tight" style="color:var(--ink)">More notices</h2>
                <div class="mt-4">
                    @foreach ($related as $notice)
                        <x-cards.notice-item :notice="$notice" />
                    @endforeach
                </div>
            </div>
        @endif
    </article>
</x-layouts.app>
