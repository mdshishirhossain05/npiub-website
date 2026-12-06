@props(['page'])

{{--
    A message written on one page and shown on another.

    No portrait: wherever this is used the page already carries the person's
    card, and the same face twice on one screen is what makes a page look like
    two pages stitched together. What comes across is the words, the quotation
    mark that says they are somebody's own, and the signature.
--}}
@php
    $author = $page->featurePerson;

    // A page on the message layout ignores its own content box: the words live
    // on the person. Read the box and this page tells a different story from
    // the profile it links to.
    $words = filled($author?->home_message) ? $author->home_message : $page->content;
@endphp

<section class="carried not-prose" data-reveal>
    <span class="glabel">{{ $page->eyebrow ?: $page->title }}</span>

    <div class="carried-body">
        <span class="carried-mark" aria-hidden="true">&ldquo;</span>
        <div class="prose prose-academic max-w-none">{!! $words !!}</div>

        @if ($author)
            <div class="carried-sign">
                <span class="carried-name">{{ $author->name }}</span>
                <span class="carried-role">{{ $author->designation ?: $author->position }}</span>
            </div>
        @endif
    </div>
</section>
