@php
    use App\Models\MenuItem;

    $iems = 'https://npiub.pipilikasoft.com/';
    // 74px in the masthead, 48px below 940. The file is sized for that.
    $logo = \App\Support\Crest::at(74);

    // The whole navigation is managed from the admin panel (Appearance →
    // Navigation Menu). Page-group and academic items expand themselves.
    $menus = MenuItem::tree('primary');
    $topbar = MenuItem::tree('topbar');
@endphp

{{-- Masthead (two bands).

     The crest used to be its own absolutely-positioned element, 132px tall —
     exactly the two 66px bands added together — hanging across both of them on
     a white plate. That is why it read as a third thing competing with the name
     and the menu, and why a renamed menu item could slide underneath it.

     It sits inside the name row now, at its own size, with no plate: the PNG
     already carries an alpha channel, so the white box was only ever CSS. The
     menu row below can no longer collide with it, whatever anybody types into
     the admin panel, because there is nothing left hanging over it. --}}
{{-- The Alpine scope is on this wrapper rather than on <header>, because the
     header is about to carry a transform, and a transformed ancestor turns a
     position:fixed descendant into an absolutely positioned one — which would
     leave the mobile drawer hanging off the header instead of covering the
     screen, with its height:100dvh measured against the wrong box. The drawer
     is a sibling of the header now, inside the same scope. --}}
<div class="mast-scope" x-data="{ open: false }" x-effect="document.documentElement.classList.toggle('mnav-lock', open)">
<header class="site-mast" data-mast>
{{-- Utility strip --}}
<div class="u-bar">
    <div class="wrap flex min-h-[42px] items-center justify-between gap-4">
        <div class="u-left tracking-wide opacity-90">{{ \App\Models\SiteSetting::get('site', 'topbar_text', 'UGC & Govt. Approved') }}</div>
        <nav class="u-links flex items-center">
            @foreach ($topbar as $t)
                <a href="{{ $t['url'] }}" @if ($t['target'])target="{{ $t['target'] }}" rel="noopener"@endif>{{ $t['label'] }}</a>
            @endforeach
            {{-- A "বাংলা" link sat here pointing at "#". Nothing on this site is
                 translated, and there is no locale machinery behind it, so it
                 only ever jumped to the top of the page — which reads as a
                 broken site rather than as a feature not built yet. It belongs
                 back here the day there is a Bengali version to switch to. --}}
            <button type="button" class="theme-btn" data-theme-toggle aria-label="Toggle dark mode">
                <svg class="ico-moon" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M21 12.8A9 9 0 1111.2 3 7 7 0 0021 12.8z"/></svg>
                <svg class="ico-sun" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="4.5"/><path d="M12 2v2M12 20v2M4 12H2M22 12h-2M5 5l1.5 1.5M17.5 17.5L19 19M19 5l-1.5 1.5M6.5 17.5L5 19"/></svg>
            </button>
        </nav>
    </div>
</div>
    <div class="mast-head">
        <div class="mast-head-in wrap">
            <a class="mast-brand" href="{{ url('/') }}" aria-label="NPI University of Bangladesh — home">
                <img class="mast-crest" src="{{ $logo }}" alt="NPI University of Bangladesh crest">
                <span class="mast-title">
                    <span class="wm">NPI University of Bangladesh</span>
                    <span class="wm-sub">North Pacific International University of Bangladesh</span>
                </span>
            </a>
            <div class="mast-actions">
                {{-- A field, not an icon. The name row had 615px of nothing
                     across the middle of it at every desktop width, and a
                     40px circle at the end of that is what made the row read
                     as unfinished. It is also the search somebody uses: 63
                     pages, 65 people, 18 notices and six programmes behind an
                     icon that gives no hint there is anything to search.

                     A plain GET to the search page, which binds ?q= — so it
                     works with JavaScript off and the result is a real URL
                     somebody can send to somebody else.

                     The placeholder names what is in the search rather than
                     repeating what the magnifier already says. "Search the
                     site" spends its whole width telling somebody what the
                     icon told them; this tells them there is a staff
                     directory in here, which is the thing people do not
                     expect to find and therefore do not look for. Three of
                     the five the search actually covers — the other two are
                     news and pages, which nobody needs naming. --}}
                <a class="nav-index-link" href="{{ route('navigation.directory') }}">Site directory</a>
                <form class="head-find" role="search" method="get" action="{{ url('/search') }}">
                    <label class="sr-only" for="head-q">Search this site</label>
                    <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="11" cy="11" r="7"/><path d="M21 21l-4-4"/></svg>
                    <input id="head-q" type="search" name="q" placeholder="Programmes, people, notices" autocomplete="off">
                </form>
                <a class="btn-primary" href="{{ url('/admissions') }}">Admissions</a>
                <button type="button" class="burger" @click="open = ! open" :class="{ 'is-open': open }" :aria-expanded="open" aria-controls="mobile-nav" aria-label="Menu">
                    <span class="burger-box"><span class="burger-line"></span><span class="burger-line"></span><span class="burger-line"></span></span>
                </button>
            </div>
        </div>
    </div>

    <div class="mast-nav-band">
        <div class="mast-nav-wrap wrap">
            <ul class="mast-nav" aria-label="University navigation">
                @foreach ($menus as $menu)
                    <li @if (! empty($menu['items'])) x-data="{ expanded: false }" :class="{ 'menu-open': expanded, 'menu-enhanced': true }" @pointerenter="if ($event.pointerType === 'mouse') expanded = true" @pointerleave="if ($event.pointerType === 'mouse' && !$el.contains(document.activeElement)) expanded = false" @click.outside="expanded = false" @keydown.escape.stop="expanded = false; $refs.toggle.focus()" @focusout="if (!$el.contains($event.relatedTarget)) expanded = false" @endif>
                        <a href="{{ $menu['url'] === '#' ? route('navigation.directory').'#menu-'.$loop->iteration : $menu['url'] }}" @if (! empty($menu['target']))target="{{ $menu['target'] }}" rel="noopener"@endif>{{ $menu['label'] }}
                        </a>
                        @if (! empty($menu['items']))
                            <button type="button" class="nav-disclose" x-ref="toggle" @click="expanded = !expanded" :aria-expanded="expanded.toString()" aria-expanded="false" aria-label="Show {{ $menu['label'] }} links" aria-controls="nav-panel-{{ $loop->iteration }}">
                                <svg width="10" height="10" viewBox="0 0 12 12" aria-hidden="true"><path d="m2 4 4 4 4-4" fill="none" stroke="currentColor" stroke-width="1.5"/></svg>
                            </button>
                            <div id="nav-panel-{{ $loop->iteration }}" class="mast-drop {{ count($menu['items']) > 8 ? 'mast-drop-wide' : '' }}">
                                @foreach ($menu['items'] as $item)
                                    @if (! empty($item['heading']))
                                        @if (isset($item['url']))
                                        <a class="drop-head faculty-section" href="{{ $item['url'] }}" @if ($item['url'] === url()->current()) aria-current="page" @endif>{{ $item['heading'] }}</a>
                                    @else
                                        <span class="drop-head">{{ $item['heading'] }}</span>
                                    @endif
                                    @elseif (! empty($item['divider']))
                                        <span class="drop-div"></span>
                                    @else
                                        <a href="{{ $item['url'] }}" @if ($item['url'] === url()->current()) aria-current="page" @endif @if (! empty($item['target']))target="{{ $item['target'] }}" rel="noopener"@endif>{{ $item['label'] }}</a>
                                    @endif
                                @endforeach
                            </div>
                        @endif
                    </li>
                @endforeach
            </ul>
            <a class="nav-iems" href="{{ $iems }}" target="_blank" rel="noopener">i-EMS</a>
        </div>
    </div>
</header>

{{-- Mobile slide-in drawer with collapsible sub-menus.

     The drawer covers the page, so it has to behave like a dialog rather than
     like a panel that happens to be on top. It did not: Tab from the open
     drawer walked straight past the close button into the masthead and then
     into every link on the page behind it, which is still there and still
     focusable — somebody on a keyboard or a screen reader was tabbing through
     a page they could not see. Escape closed it and the backdrop closed it;
     neither of those helps a Tab key.

     x-trap keeps Tab inside, moves focus in when it opens, and puts focus back
     on the burger when it closes. It comes from the Alpine focus plugin in
     Livewire's bundle — the same bundle x-collapse below is already using, so
     this adds no dependency. role="dialog" with aria-modal takes the page
     behind out of a screen reader's reach as well, which is the half x-trap
     does not cover. --}}
    <div x-show="open" x-cloak class="mnav-backdrop" @click="open = false"
        x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
        x-transition:leave="transition ease-in duration-200" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"></div>

    <nav x-show="open" x-cloak x-trap="open" class="mnav" @keydown.escape.window="open = false"
        id="mobile-nav" role="dialog" aria-modal="true" aria-label="Mobile menu"
        x-transition:enter="transition ease-out duration-300" x-transition:enter-start="translate-x-full" x-transition:enter-end="translate-x-0"
        x-transition:leave="transition ease-in duration-250" x-transition:leave-start="translate-x-0" x-transition:leave-end="translate-x-full">
        <div class="mnav-top">
            <span class="mnav-brand">NPI University of Bangladesh</span>
            <button type="button" class="mnav-close" @click="open = false" aria-label="Close menu">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><path d="M6 6l12 12M18 6L6 18"/></svg>
            </button>
        </div>

        <div class="mnav-body">
            @foreach ($menus as $menu)
                <div class="mnav-group" x-data="{ o: false }">
                    <div class="mnav-row {{ empty($menu['items']) ? 'is-plain' : '' }}">
                        <a href="{{ $menu['url'] === '#' ? route('navigation.directory').'#menu-'.$loop->iteration : $menu['url'] }}" class="mnav-link" @if (! empty($menu['target']))target="{{ $menu['target'] }}" rel="noopener"@endif>{{ $menu['label'] }}</a>
                        @if (! empty($menu['items']))
                            <button type="button" class="mnav-caret" :class="{ 'is-open': o }" @click="o = ! o" :aria-expanded="o" aria-controls="mobile-panel-{{ $loop->iteration }}" aria-label="{{ $menu['label'] }} links">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M6 9l6 6 6-6"/></svg>
                            </button>
                        @endif
                    </div>
                    @if (! empty($menu['items']))
                        <div id="mobile-panel-{{ $loop->iteration }}" class="mnav-sub" x-show="o" x-collapse x-cloak>
                            @foreach ($menu['items'] as $item)
                                @if (! empty($item['heading']))
                                    @if (isset($item['url']))
                                        <a class="mnav-subhead faculty-section" href="{{ $item['url'] }}" @if ($item['url'] === url()->current()) aria-current="page" @endif>{{ $item['heading'] }}</a>
                                    @else
                                        <span class="mnav-subhead">{{ $item['heading'] }}</span>
                                    @endif
                                @elseif (! empty($item['divider']))
                                    <span class="mnav-subdiv"></span>
                                @else
                                    <a href="{{ $item['url'] }}" @if ($item['url'] === url()->current()) aria-current="page" @endif class="mnav-sublink" @if (! empty($item['target']))target="{{ $item['target'] }}" rel="noopener"@endif>{{ $item['label'] }}</a>
                                @endif
                            @endforeach
                        </div>
                    @endif
                </div>
            @endforeach
        </div>

        <div class="mnav-foot">
            <a href="{{ url('/admissions') }}" class="btn-primary mnav-apply">Admissions guide</a>
            <div class="mnav-utils">
                @foreach ($topbar as $item)
                    <a href="{{ $item['url'] }}" @if ($item['url'] === url()->current()) aria-current="page" @endif @if (! empty($item['target']))target="{{ $item['target'] }}" rel="noopener"@endif>{{ $item['label'] }}</a>
                @endforeach
                <a href="{{ route('navigation.directory') }}">Site directory</a>
                <a href="{{ url('/search') }}">Search</a>
            </div>
        </div>
    </nav>
</div>
