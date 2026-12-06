@props([
    'param' => 'q',
    'placeholder' => 'Search…',
])

{{-- Search box that submits as a GET query while preserving other filters. --}}
<form method="GET" role="search" class="fbar-search">
    @foreach (request()->except([$param, 'page']) as $k => $v)
        <input type="hidden" name="{{ $k }}" value="{{ is_array($v) ? implode(',', $v) : $v }}">
    @endforeach
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M21 21l-4-4"/></svg>
    <input type="search" name="{{ $param }}" value="{{ request($param) }}" placeholder="{{ $placeholder }}" class="fbar-input" aria-label="{{ $placeholder }}">
</form>
