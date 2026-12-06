@props([
    'kicker' => '',
    'title' => '',
    'more' => null,
    'moreLabel' => 'View all',
    'center' => false,
])

<div class="dhead {{ $more ? 'dhead-has-more' : '' }} {{ $center ? 'dhead-center' : '' }}">
    <div class="dhead-main">
        @if ($kicker)<span class="dhead-kicker">{{ $kicker }}</span>@endif
        <h2 class="dhead-title">{{ $title }}</h2>
    </div>
    @if ($more)
        <a class="dhead-more" href="{{ $more }}">
            {{ $moreLabel }}
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
        </a>
    @endif
</div>
