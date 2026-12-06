@props(['type' => 'success'])

@php
    $styles = [
        'success' => 'border-color:var(--green);background:color-mix(in srgb, var(--green) 10%, transparent);color:var(--green)',
        'error' => 'border-color:var(--crimson);background:color-mix(in srgb, var(--crimson) 10%, transparent);color:var(--crimson)',
    ];
@endphp

<div {{ $attributes->merge(['class' => 'border px-4 py-3 text-sm', 'style' => 'border-radius:2px;'.($styles[$type] ?? $styles['success'])]) }}>
    {{ $slot }}
</div>
