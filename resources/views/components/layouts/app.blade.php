@props([
    'title' => null,
    'description' => null,
    'ogImage' => null,
    'ogType' => 'website',
])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    {{-- Light is primary; apply saved theme before paint to avoid a flash. --}}
    <script>(function(){try{var t=localStorage.getItem('npiub-theme');document.documentElement.setAttribute('data-theme',t==='dark'?'dark':'light');}catch(e){document.documentElement.setAttribute('data-theme','light');}})();</script>

    {{-- The scroll-reveal animation hides [data-reveal] until it scrolls into
         view. Turning that on here, before paint, means the content is hidden
         only once this browser has said it has what is needed to show it
         again; anywhere else it is simply visible, unanimated.

         The timer is the dead man's switch. If the bundle never arrives, or
         throws, nothing would ever set is-revealed and a third of the page
         would stay at zero opacity for good — which is how a section can be
         "blank" while sitting correctly in the markup. --}}
    <script>(function(){var d=document.documentElement;try{if(!('IntersectionObserver' in window))return;d.classList.add('js-reveal');setTimeout(function(){if(!window.__npiubReveal)d.classList.remove('js-reveal');},4000);}catch(e){d.classList.remove('js-reveal');}})();</script>

    <x-seo :title="$title" :description="$description" :image="$ogImage" :type="$ogType" />

    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('images/favicon-32.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/apple-touch-icon.png') }}">

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    {{-- The chrome colour, when somebody has chosen one. Nothing is printed
         for the default, so a site nobody has touched carries not one byte it
         did not carry before this setting existed. --}}
    @php($chromeCss = \App\Support\ChromeScheme::css())
    @if ($chromeCss)
        <style>{!! $chromeCss !!}</style>
    @endif
    @livewireStyles
    @stack('head')
</head>
<body id="site-top" data-page="{{ request()->route()?->getName() }}" class="university min-h-screen font-sans antialiased">
    <a href="#main"
       class="sr-only focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-50 focus:rounded focus:bg-primary-600 focus:px-4 focus:py-2 focus:text-white">
        Skip to content
    </a>

    <x-site.navbar />

    <main id="main">
        {{ $slot }}
    </main>

    <x-site.footer />

    @livewireScripts
</body>
</html>
