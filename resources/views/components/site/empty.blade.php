@props([
    'title',
    'note' => null,
    'action' => null,
    'actionLabel' => null,
    'compact' => false,
])

{{--
    What a visitor sees where content has not been published yet.

    Every list page wrote its own version of this — a bare line of grey text in
    the middle of an empty page, saying only that nothing was there. Landing on
    one told you the section was empty and left you to work out the rest.

    So this says three things instead of one: what is missing, when to expect
    it, and where to go now. The mark keeps the space from reading as a page
    that failed to load, which a lone sentence in a wide empty area does.
--}}
<div {{ $attributes->class(['sempty', 'sempty--compact' => $compact]) }}>
    <span class="sempty-mark" aria-hidden="true">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.25"
             stroke-linecap="round" stroke-linejoin="round">
            <path d="M4 6.5A2.5 2.5 0 0 1 6.5 4H10l2 2.5h5.5A2.5 2.5 0 0 1 20 9v8.5a2.5 2.5 0 0 1-2.5 2.5h-11A2.5 2.5 0 0 1 4 17.5Z"/>
        </svg>
    </span>

    <p class="sempty-title">{{ $title }}</p>

    @if ($note)
        <p class="sempty-note">{{ $note }}</p>
    @endif

    @if ($action && $actionLabel)
        <a class="sempty-go" href="{{ $action }}">{{ $actionLabel }}</a>
    @endif
</div>
