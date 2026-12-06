@props(['person', 'body' => ''])

@php
    $photo = \App\Support\Picture::from($person, 'photo', 'thumb');
    $ini = \App\Support\Initials::of($person->name);

    // Single source of truth: the message comes from the person's own
    // "Leadership message" (edited under People). The page body is only a
    // fallback for older data. Plain text is wrapped into paragraphs.
    $message = filled($person->home_message) ? $person->home_message : $body;
    if (filled($message) && strip_tags($message) === $message) {
        $message = collect(preg_split('/\n{2,}/', trim($message)))
            ->filter()
            ->map(fn ($para) => '<p>'.nl2br(e(trim($para))).'</p>')
            ->implode('');
    }
@endphp

<div class="lmsg not-prose">
    <aside class="lmsg-aside">
        <div class="lmsg-photo">
            <span class="lmsg-ini">{{ $ini ?: '·' }}</span>
            @if ($photo)<img src="{{ $photo }}" alt="{{ $person->name }}" onerror="this.remove()">@endif
        </div>
        <div class="lmsg-id">
            <span class="lmsg-name">{{ $person->name }}</span>
            <span class="lmsg-role">{{ $person->designation ?: $person->position }}</span>
            <x-cards.contact-icons :person="$person" align="start" />
        </div>
    </aside>

    <div class="lmsg-body">
        <span class="lmsg-quote" aria-hidden="true">&ldquo;</span>
        <div class="prose prose-academic max-w-none">
            {!! $message !!}
        </div>
        <div class="lmsg-sign">
            <span class="lmsg-sign-name">{{ $person->name }}</span>
            <span class="lmsg-sign-role">{{ $person->designation ?: $person->position }}, NPI University of Bangladesh</span>
        </div>
    </div>
</div>
