{{-- A compact filter row. Drop <x-ui.filter-select> / <x-ui.filter-search>
     inside it. Minimal by design — dropdowns keep many options in little space. --}}
<div {{ $attributes->merge(['class' => 'fbar']) }}>{{ $slot }}</div>
