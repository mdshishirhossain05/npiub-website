@props(['title' => null, 'eyebrow' => null, 'intro' => null, 'breadcrumbs' => [], 'section' => null])

@php
    // The wording passed in is the fallback; whatever an editor has written
    // for this section in the admin panel wins over it.
    $hero = \App\Support\SectionPages::heading($section, $title, $eyebrow, $intro);
@endphp

<header class="section-mast">
    <div class="wrap">
        @if ($breadcrumbs)<x-ui.breadcrumbs :items="$breadcrumbs" />@endif
        <div class="section-mast-body">
            <div>
                @if ($hero['eyebrow'] && $hero['eyebrow'] !== $hero['title'])
                    <span class="place">{{ $hero['eyebrow'] }}</span>
                @endif
                <h1>{{ $hero['title'] }}</h1>
            </div>
            @if ($hero['intro'])<p>{{ $hero['intro'] }}</p>@endif
        </div>
        @if (request()->routeIs('admissions'))
            <nav class="admission-paths" aria-label="Admission requirements and costs">
                <a href="{{ route('admissions.undergraduate') }}">Undergraduate requirements</a>
                <a href="{{ route('admissions.graduate') }}">Graduate requirements</a>
                <a href="{{ route('admissions.fees') }}">Tuition &amp; fees</a>
            </nav>
        @endif
        {{ $slot }}
    </div>
</header>
