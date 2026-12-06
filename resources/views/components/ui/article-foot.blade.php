{{-- The foot of an article: who wrote it, and the way back to the list it
     came from. The news page had neither. --}}
@props([
    'author' => null,
    'authorInfo' => null,
    'backUrl',
    'backLabel',
])

@if ($author)
    <div class="art-author">
        <p class="art-author-label">Author</p>
        <p class="art-author-name">{{ $author }}</p>
        @if ($authorInfo)
            <p class="art-author-info">{{ $authorInfo }}</p>
        @endif
    </div>
@endif

<div class="art-back">
    <a href="{{ $backUrl }}">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="M19 12H5M11 18l-6-6 6-6"/></svg>
        {{ $backLabel }}
    </a>
</div>
