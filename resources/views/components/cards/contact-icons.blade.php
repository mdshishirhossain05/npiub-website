@props(['person', 'align' => 'start'])

@php
    $tel = preg_replace('/[^0-9+]/', '', (string) $person->contact);
@endphp

@if (filled($person->email) || filled($tel))
    <div class="pcard-contacts" style="justify-content: {{ $align === 'center' ? 'center' : 'flex-start' }}">
        @if (filled($person->email))
            <a href="mailto:{{ $person->email }}" class="pcard-ic" aria-label="Email {{ $person->name }}" title="{{ $person->email }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2.5"/><path d="m3.5 7 8.5 6 8.5-6"/></svg>
            </a>
        @endif
        @if (filled($tel))
            <a href="tel:{{ $tel }}" class="pcard-ic" aria-label="Call {{ $person->name }}" title="{{ $person->contact }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M6.5 3.5h3l1.5 4-2 1.5a12 12 0 0 0 5 5l1.5-2 4 1.5v3a2 2 0 0 1-2.2 2A16.5 16.5 0 0 1 4.5 5.7 2 2 0 0 1 6.5 3.5z"/></svg>
            </a>
        @endif
    </div>
@endif
