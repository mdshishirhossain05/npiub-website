@props(['article'])

@php
    $cover = \App\Support\Picture::from($article, 'cover', 'thumb');
@endphp

<a href="{{ url('/news/'.$article->slug) }}" class="group block">
    <x-ui.image-frame :src="$cover ?: null" :alt="$article->title" ratio="aspect-16/10" />
    <div class="mt-4">
        <div class="flex items-center gap-3 text-xs uppercase tracking-wider" style="color:var(--muted)">
            <span class="font-semibold" style="color:var(--gold)">{{ $article->category }}</span>
            <span class="h-1 w-1 rounded-full" style="background:var(--line)"></span>
            <span>{{ $article->published_at?->format('M d, Y') }}</span>
        </div>
        <h3 class="mt-2 font-serif text-lg font-semibold leading-snug tracking-tight transition group-hover:opacity-80" style="color:var(--ink)">{{ $article->title }}</h3>
        @if ($article->excerpt)
            <p class="mt-2 line-clamp-2 text-sm leading-relaxed" style="color:var(--muted)">{{ $article->excerpt }}</p>
        @endif
    </div>
</a>
