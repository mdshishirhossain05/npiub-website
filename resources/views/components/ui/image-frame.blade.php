@props([
    'src' => null,
    'alt' => '',
    'ratio' => 'aspect-4/3',
    'rounded' => '',
    'grayscale' => false,
])

<div {{ $attributes->merge(['class' => "relative overflow-hidden $ratio $rounded"]) }} style="background:var(--ground-2)">
    {{-- Restrained academic fallback: muted ground with the university crest.
         It sits behind the photo, so a missing or broken image reveals it. --}}
    <div class="absolute inset-0 flex items-center justify-center">
        <img loading="lazy" decoding="async" src="{{ \App\Support\Crest::at(300) }}" alt="" class="h-1/2 w-1/2 object-contain opacity-25">
    </div>
    @if ($src)
        <img src="{{ $src }}" alt="{{ $alt }}" loading="lazy" onerror="this.remove()"
             class="relative z-[1] h-full w-full object-cover {{ $grayscale ? 'grayscale transition duration-500 hover:grayscale-0' : '' }}">
    @endif
    {{ $slot }}
</div>
