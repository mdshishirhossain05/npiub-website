@props(['page', 'withHead' => true])

@php
    // The holder is drawn here unless the page has already drawn them inside
    // the message panel. The staff grid below is drawn either way — it lived in
    // this component, and swapping the component out for the panel took the
    // whole office's staff off the page with it.
    $head = $withHead ? $page->headPerson : null;
    $staff = $page->staffPeople();
@endphp

@if ($head || $staff->isNotEmpty())
    <div class="not-prose mb-12" data-reveal>
        @if ($head)
            @php
                $photo = \App\Support\Picture::from($head, 'photo', 'thumb');
                $rows = array_filter([
                    'email' => $head->email,
                    'phone' => $head->contact,
                    'room' => $head->office_room ?? null,
                    'hours' => $head->office_hours ?? null,
                ]);
            @endphp
            <div class="ofc-head">
                <div class="ofc-head-photo">
                    <span class="ofc-initials">{{ \App\Support\Initials::of($head->name) }}</span>
                    @if ($photo)<img loading="lazy" decoding="async" src="{{ $photo }}" alt="{{ $head->name }}" onerror="this.remove()">@endif
                </div>
                <div class="ofc-head-body">
                    <span class="ofc-eyebrow">Office Holder</span>
                    <h3 class="ofc-name">{{ $head->name }}</h3>
                    <p class="ofc-role">{{ $head->designation ?: $head->position }}</p>
                    @if ($head->department)
                        <p class="ofc-dept">{{ $head->department->name }}</p>
                    @endif

                    @if (! empty($rows))
                        <ul class="ofc-contacts">
                            @isset($rows['email'])
                                <li>
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg>
                                    <a href="mailto:{{ $rows['email'] }}">{{ $rows['email'] }}</a>
                                </li>
                            @endisset
                            @isset($rows['phone'])
                                <li>
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M4 5c0-1 1-2 2-2h2l2 5-2 1a11 11 0 0 0 5 5l1-2 5 2v2c0 1-1 2-2 2A16 16 0 0 1 4 5z"/></svg>
                                    <a href="tel:{{ preg_replace('/\s+/', '', $rows['phone']) }}">{{ $rows['phone'] }}</a>
                                </li>
                            @endisset
                            @isset($rows['room'])
                                <li>
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M12 21s-6-5.2-6-10a6 6 0 1 1 12 0c0 4.8-6 10-6 10z"/><circle cx="12" cy="11" r="2"/></svg>
                                    <span>{{ $rows['room'] }}</span>
                                </li>
                            @endisset
                            @isset($rows['hours'])
                                <li>
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                                    <span>{{ $rows['hours'] }}</span>
                                </li>
                            @endisset
                        </ul>
                    @endif

                    <a href="{{ $head->profileUrl() }}" class="ofc-profile-link">
                        View full profile
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                    </a>
                </div>
            </div>
        @endif

        @if ($staff->isNotEmpty())
            @php $ini = fn ($name) => \App\Support\Initials::of($name); @endphp
            {{-- Not "Officers & Staff". The admin panel has a list by that
                 name, and this heading is not it: anybody attached to this
                 office is drawn here, whichever list they are filed in. The
                 university read the two as the same thing and asked how the
                 people in Offices had moved into Officers & Staff — they had
                 not moved at all, the counts were unchanged. Two things wanted
                 two names. --}}
            <div class="ofc-staff-head">
                <span class="ofc-staff-label">Others in this office</span>
                <span class="ofc-rule"></span>
            </div>
            <div class="ofc-team-grid">
                @foreach ($staff as $member)
                    @php $mp = \App\Support\Picture::from($member, 'photo', 'thumb'); @endphp
                    <article class="ofc-member">
                        <a class="ofc-member-photo" href="{{ $member->profileUrl() }}" aria-label="{{ $member->name }}">
                            <span class="ofc-member-ini">{{ $ini($member->name) }}</span>
                            @if ($mp)<img loading="lazy" decoding="async" src="{{ $mp }}" alt="{{ $member->name }}" onerror="this.remove()">@endif
                        </a>
                        <a href="{{ $member->profileUrl() }}" class="ofc-member-name">{{ $member->name }}</a>
                        <div class="ofc-member-role">{{ $member->designation ?: $member->position }}</div>
                        @if ($member->email || $member->contact)
                            <div class="ofc-member-contact">
                                @if ($member->email)<a href="mailto:{{ $member->email }}" title="Email" aria-label="Email {{ $member->name }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg></a>@endif
                                @if ($member->contact)<a href="tel:{{ preg_replace('/\s+/', '', $member->contact) }}" title="Call" aria-label="Call {{ $member->name }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M4 5c0-1 1-2 2-2h2l2 5-2 1a11 11 0 0 0 5 5l1-2 5 2v2c0 1-1 2-2 2A16 16 0 0 1 4 5z"/></svg></a>@endif
                            </div>
                        @endif
                        <a class="ofc-member-btn" href="{{ $member->profileUrl() }}">View profile</a>
                    </article>
                @endforeach
            </div>
        @endif
    </div>
@endif
