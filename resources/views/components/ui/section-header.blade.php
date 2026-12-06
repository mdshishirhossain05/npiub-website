@props(['title', 'eyebrow' => null, 'subtitle' => null, 'align' => 'left'])

<div class="{{ $align === 'center' ? 'mx-auto max-w-2xl text-center' : 'max-w-3xl' }}">
    @if ($eyebrow)
        <span class="glabel {{ $align === 'center' ? 'justify-center' : '' }}">{{ $eyebrow }}</span>
    @endif
    <h2 class="mt-4 font-serif text-3xl font-semibold tracking-tight sm:text-4xl md:text-[2.6rem]" style="color:var(--ink)">
        {{ $title }}
    </h2>
    @if ($subtitle)
        <p class="mt-4 text-lg leading-relaxed" style="color:var(--muted)">{{ $subtitle }}</p>
    @endif
</div>
