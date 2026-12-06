@props(['root', 'pages', 'current'])
{{--
    The list of pages in a section, and the one you are on.

    Drawn twice by the page that uses it — open down the side on a desktop,
    folded behind a summary on a phone — because a <details> cannot be forced
    open by CSS reliably enough to be the same element in both places, and a
    navigation that sometimes does not open is worse than one written twice.
--}}
<nav {{ $attributes->merge(['class' => 'flex flex-col border-l']) }} style="border-color:var(--line)">
    @foreach ($pages as $item)
        @php $active = $item->id === $current->id; @endphp
        <a href="{{ url('/'.$item->slug) }}"
           @if ($active) aria-current="page" @endif
           class="-ml-px border-l-2 py-2 pl-4 text-sm transition"
           style="{{ $active
               ? 'border-color:var(--gold);color:var(--green);font-weight:600'
               : 'border-color:transparent;color:var(--muted)' }}">
            {{ $item->title }}
        </a>
    @endforeach
</nav>
