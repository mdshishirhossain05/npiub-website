{{-- The caller may pass its own, but it no longer has to: the default is the
     one rule, so a new caller cannot introduce an eleventh version of it. --}}
@props(['people', 'initials' => null, 'office' => false])

@php $initials ??= fn ($name) => \App\Support\Initials::of($name); @endphp

{{--
    One group of people from the administration directory.

    This used to be a plain row — a small round avatar, a name, a role, and a
    green pill reading "Office Holder" above the name, competing with it. Set
    beside the Board of Trustees page, where the same site draws an arched
    portrait in a gold ring under a quiet gold eyebrow, it read as a different
    and much cheaper website. The university said so, and was right.

    The same language as that page, laid out along the row rather than down it,
    because an administration has many people and long job titles. The office
    holder is marked by a gold cap along the top of the card — the mark this
    site already uses for rank, on the Adviser's panel — rather than by a badge
    shouting above the name.
--}}
<div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
    @foreach ($people as $person)
        @php $photo = \App\Support\Picture::from($person, 'photo', 'thumb'); @endphp
        <article wire:key="p-{{ $person->id }}" class="staff-card group {{ $person->is_office_head ? 'staff-card--head' : '' }}">
            <span class="staff-portrait" aria-hidden="true">
                <span class="staff-ini">{{ $initials($person->name) ?: '·' }}</span>
                @if ($photo)<img src="{{ $photo }}" alt="" loading="lazy" onerror="this.remove()">@endif
            </span>

            <div class="staff-body">
                @if ($office)
                    <span class="staff-eyebrow">{{ $person->officePage?->title }}</span>
                @elseif ($person->is_office_head)
                    <span class="staff-eyebrow">Office Holder</span>
                @endif

                <h3 class="staff-name"><a href="{{ $person->profileUrl() }}" class="pcard-cover">{{ $person->name }}</a></h3>

                @if (filled($person->designation ?: $person->position))
                    <p class="staff-role">{{ $person->designation ?: $person->position }}</p>
                @endif

                {{-- Pushed to the foot of the card, so the icons of every card
                     in a row sit on one line however long the names above
                     them run. --}}
                <x-cards.contact-icons :person="$person" />
            </div>

            <span class="staff-go" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 8l4 4m0 0l-4 4m4-4H3"/></svg>
            </span>
        </article>
    @endforeach
</div>
