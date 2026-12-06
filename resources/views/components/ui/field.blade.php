@props(['label' => null, 'name', 'required' => false])

<div class="{{ $attributes->get('class') }}">
    @if ($label)
        <label for="{{ $name }}" class="mb-1.5 block text-sm font-medium" style="color:var(--ink)">
            {{ $label }}@if ($required)<span style="color:var(--crimson)"> *</span>@endif
        </label>
    @endif
    {{ $slot }}
    @error($name)
        <p class="mt-1 text-sm" style="color:var(--crimson)">{{ $message }}</p>
    @enderror
</div>
