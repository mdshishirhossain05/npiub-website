@props([
    'label' => null,
    'param',
    'current' => null,
    'all' => 'All',
    'options' => [],
])

{{-- A minimal filter dropdown that navigates on change, preserving any other
     active filters and resetting pagination. `options` is [value => label]. --}}
<div class="fbar-group">
    @if ($label)<label class="fbar-label">{{ $label }}</label>@endif
    <select class="fdept-select" aria-label="{{ $label ?: $param }}" onchange="if (this.value) window.location.href = this.value">
        <option value="{{ request()->fullUrlWithQuery([$param => null, 'page' => null]) }}" @selected(blank($current))>{{ $all }}</option>
        @foreach ($options as $val => $disp)
            <option value="{{ request()->fullUrlWithQuery([$param => $val, 'page' => null]) }}" @selected((string) $current === (string) $val)>{{ $disp }}</option>
        @endforeach
    </select>
</div>
