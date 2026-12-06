@props(['person', 'initials' => null])

@php
    $initials ??= fn ($name) => \App\Support\Initials::of($name);
    $photo = \App\Support\Picture::from($person, 'photo', 'thumb');
@endphp

<article class="rcard group">
    <span class="rcard-go" aria-hidden="true">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 8l4 4m0 0l-4 4m4-4H3"/></svg>
    </span>
    <div class="rcard-photo">
        <span class="rcard-ini">{{ $initials($person->name) ?: '·' }}</span>
        @if ($photo)<img src="{{ $photo }}" alt="{{ $person->name }}" loading="lazy" onerror="this.remove()">@endif
    </div>
    {{-- Name first, post under it. A roster is read by name: somebody opens
         the Advisory Body looking for a person, and reading "Member" fourteen
         times before each of them is reading the same word fourteen times.
         The post still matters, which is why it is still there — under the
         name, where it belongs to the name rather than announcing it. --}}
    <div class="rcard-body">
        <h3 class="rcard-name"><a href="{{ $person->profileUrl() }}" class="pcard-cover">{{ $person->name }}</a></h3>
        <span class="rcard-role">{{ $person->position }}</span>
        <x-cards.contact-icons :person="$person" align="center" />
    </div>
</article>
