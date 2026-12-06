@props(['person'])

@php
    $photo = \App\Support\Picture::from($person, 'photo', 'thumb');
    $initials = \App\Support\Initials::of($person->name);
    $dept = $person->department?->short_name ?: $person->department?->name;
@endphp

<div class="pcard group">
    <div class="pcard-photo">
        <span class="fac-monogram" aria-hidden="true">{{ $initials ?: '·' }}</span>
        @if ($photo)
            <img src="{{ $photo }}" alt="{{ $person->name }}" loading="lazy"
                 class="fac-img grayscale transition duration-500 group-hover:grayscale-0"
                 onerror="this.remove()">
        @endif
    </div>

    <div class="pcard-body">
        @if ($dept)
            <span class="pcard-tag">{{ $dept }}</span>
        @endif
        <h3 class="pcard-name"><a href="{{ $person->profileUrl() }}" class="pcard-cover">{{ $person->name }}</a></h3>
        <p class="pcard-role">{{ $person->designation ?: $person->position }}</p>

        <div class="pcard-foot">
            <x-cards.contact-icons :person="$person" />
            <span class="pcard-go" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 8l4 4m0 0l-4 4m4-4H3"/></svg>
            </span>
        </div>
    </div>
</div>
