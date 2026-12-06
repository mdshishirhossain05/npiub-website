{{-- The top of a page that is read start to finish.

     The news article and the research article were built separately and
     drifted: research had a byline under the headline, an abstract set off
     with a gold rule and an author card at the foot; news had the author's
     name in small type at the bottom and nothing else. Two article pages in
     one university's site, one of them plainly better made.

     One component, so they cannot drift again. --}}
@props([
    'title',
    'category' => null,
    'date' => null,
    'minutes' => null,
    'author' => null,
    'authorInfo' => null,
    'cover' => null,
    'standfirst' => null,
])

<div class="art-meta">
    @if ($category)<span class="art-cat">{{ $category }}</span>@endif
    @if ($date)
        <span class="art-dot" aria-hidden="true"></span><span>{{ $date }}</span>
    @endif
    {{-- The one piece of metadata a reader acts on: read it now, or come
         back to it. --}}
    @if ($minutes)
        <span class="art-dot" aria-hidden="true"></span><span>{{ $minutes }} min read</span>
    @endif
</div>

<h1 class="art-title">{{ $title }}</h1>

@if ($author)
    <p class="art-by">By <span>{{ $author }}</span>@if ($authorInfo), {{ $authorInfo }}@endif</p>
@endif

@if ($standfirst)
    <p class="art-lede">{{ $standfirst }}</p>
@endif

@if ($cover)
    <div class="framed mt-9"><img src="{{ $cover }}" alt="{{ $title }}" class="w-full object-cover" onerror="this.closest('.framed').remove()"></div>
@endif
