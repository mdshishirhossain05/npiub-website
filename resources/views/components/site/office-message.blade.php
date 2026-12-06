@props(['page', 'person', 'message'])

{{--
    The office holder and their message, as one thing, at the top of the page.

    They were two blocks with the description of the office between them, and
    the message — the only part written in the holder's own voice, and the
    reason most people open this page — came last, after the boilerplate. The
    name and the role were printed three times over on one screen: on the card,
    in the body's sign-off, and under the message.

    One panel: who on the left, what they say on the right, one name, one
    portrait, one signature. The description of the office follows below, which
    is the right order — the office is the context for the person, not the
    thing somebody came to read.
--}}
@php
    $photo = \App\Support\Picture::from($person, 'photo', 'thumb');
    $initials = \App\Support\Initials::of($person->name);

    // The same words the message page and the profile show. A page on the
    // message layout ignores its own content box — the words live on the
    // person, which is where they belong — and this was reading the box, so
    // the office page told one story and "View full profile" told another.
    $words = filled($person->home_message) ? $person->home_message : $message->content;

    $contacts = array_filter([
        'email' => $person->email,
        'phone' => $person->contact,
        'room' => $person->office_room ?? null,
    ]);
@endphp

<section class="omsg not-prose" data-reveal>
    <div class="omsg-who">
        <div class="omsg-photo">
            <span class="omsg-initials" aria-hidden="true">{{ $initials ?: '·' }}</span>
            @if ($photo)<img src="{{ $photo }}" alt="{{ $person->name }}" onerror="this.remove()">@endif
        </div>

        <span class="omsg-name">{{ $person->name }}</span>
        <span class="omsg-role">{{ $person->designation ?: $person->position }}</span>

        @if (! empty($contacts))
            <ul class="omsg-contacts">
                @isset($contacts['email'])
                    <li>
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg>
                        <a href="mailto:{{ $contacts['email'] }}">{{ $contacts['email'] }}</a>
                    </li>
                @endisset
                @isset($contacts['phone'])
                    <li>
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="M4 5c0-1 1-2 2-2h2l2 5-2 1a11 11 0 0 0 5 5l1-2 5 2v2c0 1-1 2-2 2A16 16 0 0 1 4 5z"/></svg>
                        <a href="tel:{{ preg_replace('/\s+/', '', $contacts['phone']) }}">{{ $contacts['phone'] }}</a>
                    </li>
                @endisset
                @isset($contacts['room'])
                    <li>
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="M12 21s-6-5.2-6-10a6 6 0 1 1 12 0c0 4.8-6 10-6 10z"/><circle cx="12" cy="11" r="2"/></svg>
                        <span>{{ $contacts['room'] }}</span>
                    </li>
                @endisset
            </ul>
        @endif

        <a class="omsg-link" href="{{ $person->profileUrl() }}">Full profile
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M17 8l4 4m0 0l-4 4m4-4H3"/></svg>
        </a>
    </div>

    <div class="omsg-says">
        <span class="omsg-label">{{ $message->eyebrow ?: $message->title }}</span>
        <span class="omsg-mark" aria-hidden="true">&ldquo;</span>

        <div class="omsg-body prose prose-academic max-w-none">{!! $words !!}</div>

        {{-- One signature, and it is this one. The portrait and the name are
             already on the left, so this is the rule and the role only. --}}
        <span class="omsg-sign">{{ $person->designation ?: $person->position }}</span>
    </div>
</section>
