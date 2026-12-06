{{-- $body is the name of the body this roster belongs to. It is accepted
     and no longer printed: the spotlight used to put it under the head's
     post, but this roster only ever appears on that body's own page, under
     a heading that already says it, so the card read "Chief Advisor ·
     Advisory Body" on the page titled Advisory Body. The owner asked why it
     was there. It once printed "Board of Trustees" whatever the roster was,
     which is the fault that made it a parameter; leaving it out cannot
     bring that back. --}}
@props(['people', 'body' => null])

@php
    // Rank the governance roles so the hierarchy is clear: chairman first, then
    // the executive (vice-chairs, secretary, treasurer), then ordinary members.
    // "Chairman" was the only word that earned the spotlight, which was true
    // while the trustees were the only roster that had one. The Advisory Body
    // is led by a Chief Advisor, that word is not "chairman", and so the page
    // drew no spotlight at all: Engr. Md. Shamsur Rahman, Chief Advisor, was
    // listed as the first of seven equal cards under "Honorable Members".
    //
    // Both spellings, because the site uses both — the person type is
    // "adviser" and the posts read "Advisor".
    $rank = function ($position) {
        $p = \Illuminate\Support\Str::lower((string) $position);
        $leads = (str_contains($p, 'chairman') || str_contains($p, 'advisor') || str_contains($p, 'adviser'))
            && str_contains($p, 'chief');

        return match (true) {
            $leads => 0,
            str_contains($p, 'chairman') && ! str_contains($p, 'vice') => 0,
            str_contains($p, 'vice') && str_contains($p, 'chairman') => 1,
            str_contains($p, 'secretary') => 2,
            str_contains($p, 'treasurer') => 3,
            default => 4,
        };
    };

    $initials = fn ($name) => \App\Support\Initials::of($name);

    $sorted = $people->sortBy(fn ($m) => $rank($m->position))->values();
    $chair = $sorted->first(fn ($m) => $rank($m->position) === 0);
    $exec = $sorted->filter(fn ($m) => $rank($m->position) >= 1 && $rank($m->position) < 4)->values();
    $members = $sorted->filter(fn ($m) => $rank($m->position) >= 4)->values();
    // Pages with no distinct chairman (e.g. Academic Council) just list everyone.
    if (! $chair) {
        $members = $sorted;
        $exec = collect();
    }
@endphp

@if ($people->isNotEmpty())
    <div class="not-prose roster">
        {{-- The head of the body, alone and centred above everyone else — the
             same card the department page gives its dean above the faculty,
             at the owner's request, so the two read as one hand. --}}
        @if ($chair)
            @php $cp = \App\Support\Picture::from($chair, 'photo', 'thumb'); @endphp
            <div class="tchair group">
                <img loading="lazy" decoding="async" class="tchair-crest" src="{{ \App\Support\Crest::at(150) }}" alt="" aria-hidden="true">
                <div class="tchair-portrait">
                    <span class="tchair-ini">{{ $initials($chair->name) ?: '·' }}</span>
                    @if ($cp)<img src="{{ $cp }}" alt="{{ $chair->name }}" onerror="this.remove()">@endif
                </div>
                <span class="tchair-rule" aria-hidden="true"></span>
                <div class="tchair-body">
                    <span class="tchair-kicker">{{ $chair->position }}</span>
                    <h3 class="tchair-name"><a href="{{ $chair->profileUrl() }}" class="pcard-cover">{{ $chair->name }}</a></h3>
                    @php $cq = \Illuminate\Support\Str::of((string) $chair->home_quote)->squish()->limit(150); @endphp
                    @if (filled((string) $cq))
                        <p class="tchair-quote">{{ $cq }}</p>
                    @endif
                    <x-cards.contact-icons :person="$chair" align="center" />
                </div>
            </div>
        @endif

        {{-- Executive committee --}}
        @if ($exec->isNotEmpty())
            <div class="roster-grid roster-exec">
                @foreach ($exec as $m)
                    <x-cards.roster-card :person="$m" :initials="$initials" />
                @endforeach
            </div>
        @endif

        {{-- Members --}}
        @if ($members->isNotEmpty())
            @if ($chair || $exec->isNotEmpty())
                {{-- "Members" is right for a board and wrong for the Advisory
                     Body, where the people under the Chief Advisor are
                     advisers rather than members of anything. --}}
                @php
                    $membersLabel = $sorted->first()?->type === \App\Models\Person::TYPE_ADVISER
                        ? 'Advisors'
                        : 'Members';
                @endphp
                <div class="roster-head"><span class="roster-label">{{ $membersLabel }}</span><span class="roster-rule"></span></div>
            @endif
            <div class="roster-grid roster-members">
                @foreach ($members as $m)
                    <x-cards.roster-card :person="$m" :initials="$initials" />
                @endforeach
            </div>
        @endif
    </div>
@endif
