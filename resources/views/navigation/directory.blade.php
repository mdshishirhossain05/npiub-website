<x-layouts.app title="Site directory — NPI University of Bangladesh">
    <x-ui.page-hero title="Site directory" :breadcrumbs="[['label' => 'Site directory']]" />
    @php($menus = \App\Models\MenuItem::tree('primary'))
    <div class="wrap directory-layout">
        <nav class="directory-rail" aria-label="Directory sections">
            @foreach ($menus as $menu)
                <a href="#menu-{{ $loop->iteration }}">{{ $menu['label'] }}</a>
            @endforeach
            <a href="#university-services">University services</a>
            <a href="{{ route('navigation.pages') }}">Browse all public pages</a>
        </nav>
    <div class="directory-content">
        @foreach ($menus as $menu)
            <section id="menu-{{ $loop->iteration }}">
                <h2>@if ($menu['url'] !== '#')<a href="{{ $menu['url'] }}">{{ $menu['label'] }}</a>@else{{ $menu['label'] }}@endif</h2>
                <div class="directory-items">
                    @foreach ($menu['items'] ?? [] as $item)
                        @if (! empty($item['heading']))
                            <h3>@isset($item['url'])<a href="{{ $item['url'] }}">{{ $item['heading'] }}</a>@else{{ $item['heading'] }}@endisset</h3>
                        @elseif (isset($item['url']))
                            <a href="{{ $item['url'] }}" @if (! empty($item['target']))target="{{ $item['target'] }}" rel="noopener"@endif>{{ $item['label'] }}</a>
                        @endif
                    @endforeach
                </div>
            </section>
        @endforeach
        <section id="university-services"><h2>University services</h2><div class="directory-items">
            @foreach (\App\Models\MenuItem::tree('topbar') as $item)
                <a href="{{ $item['url'] }}" @if (! empty($item['target']))target="{{ $item['target'] }}" rel="noopener"@endif>{{ $item['label'] }}</a>
            @endforeach
        </div></section>
    </div>
    </div>
</x-layouts.app>
