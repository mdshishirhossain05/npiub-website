@props(['article'])

@php
    $cover = \App\Support\Picture::from($article, 'cover', 'thumb');
@endphp

<a href="{{ url('/research/'.$article->slug) }}" class="publication-entry group block">
    @if ($cover)<x-ui.image-frame :src="$cover" :alt="$article->title" ratio="aspect-16/10" />@endif
    <div class="mt-4">
        <div class="flex items-center gap-3 text-xs uppercase tracking-wider" style="color:var(--muted)">
            <span class="font-semibold" style="color:var(--gold)">{{ \App\Support\CategoryLabel::for($article->category ?: 'Research') }}</span>
            <span class="h-1 w-1 rounded-full" style="background:var(--line)"></span>
            <span>{{ $article->published_at?->format('M d, Y') }}</span>
        </div>
        <h3 class="mt-2 font-serif text-lg font-semibold leading-snug tracking-tight transition group-hover:opacity-80" style="color:var(--ink)">{{ $article->title }}</h3>
        @if ($article->excerpt)
            <p class="mt-2 line-clamp-2 text-sm leading-relaxed" style="color:var(--muted)">{{ $article->excerpt }}</p>
        @endif
        @if ($article->author_name)
            <p class="mt-3 text-xs" style="color:var(--muted)">By <span style="color:var(--ink-soft)">{{ $article->author_name }}</span></p>
        @endif
    </div>
</a>
