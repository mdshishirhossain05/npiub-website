@php
    $logo = \App\Support\Crest::at(44);

    // Footer link columns are editable from the admin (Contact & Site Info →
    // Footer links); the arrays below are the defaults if nothing is set.
    $footLinks = function (string $key, array $default) {
        $saved = \App\Models\SiteSetting::get('site', $key);
        $rows = filled($saved) ? json_decode($saved, true) : null;
        $rows = collect($rows ?: $default)
            ->map(fn ($r) => ['label' => $r['label'] ?? '', 'url' => $r['url'] ?? ''])
            ->filter(fn ($r) => filled($r['label']) && filled($r['url']))
            ->values();

        return $rows->isNotEmpty() ? $rows : collect($default);
    };

    $exploreLinks = $footLinks('footer_explore', [
        ['label' => 'About NPIUB', 'url' => '/about'],
        ['label' => 'Academics', 'url' => '/academics'],
        ['label' => 'Admissions', 'url' => '/admissions'],
        ['label' => 'Research', 'url' => '/research'],
        ['label' => 'Notices', 'url' => '/notices'],
    ]);
    $officeLinks = $footLinks('footer_offices', [
        ['label' => 'Vice-Chancellor', 'url' => '/office-vice-chancellor'],
        ['label' => 'Registrar', 'url' => '/office-registrar'],
        ['label' => 'Controller of Exams', 'url' => '/office-controller'],
        ['label' => 'Admission Office', 'url' => '/office-admission'],
    ]);
@endphp
<footer class="site-foot">
    <div class="footer-wayfinding"><div class="wrap">
        <a href="{{ route('navigation.directory') }}">University directory</a>
        <a href="{{ route('search') }}">Search the university</a>
        <a href="#site-top">Back to top ↑</a>
    </div></div>
    <div class="wrap pb-8 pt-16">
        <div class="grid gap-11 md:grid-cols-2 lg:grid-cols-[1.5fr_1fr_1fr_1.1fr]">
            <div>
                <div class="flex items-center gap-3">
                    <span class="flex-none rounded-lg bg-white p-1.5"><img src="{{ $logo }}" alt="NPIUB crest" class="h-11 w-auto"></span>
                    <span class="min-w-0">
                        <span class="block font-serif text-[1.02rem] font-semibold leading-tight text-white">NPI University of Bangladesh</span>
                        <small class="mt-0.5 block font-sans text-[.62rem] leading-snug text-[color:var(--on-chrome-soft)]">North Pacific International University of Bangladesh</small>
                    </span>
                </div>
                <p class="mt-4 max-w-[34ch] text-sm leading-relaxed text-[color:var(--on-chrome-soft)]">
                    {{ \App\Models\SiteSetting::get('site', 'footer_about', 'A private university committed to quality education, research and the formation of skilled, ethical graduates for Bangladesh and beyond.') }}
                </p>
            </div>
            <div>
                <h2>Explore</h2>
                <ul class="space-y-3 text-sm">
                    @foreach ($exploreLinks as $l)
                        <li><a href="{{ url($l['url']) }}" class="text-[color:var(--on-chrome)] transition">{{ $l['label'] }}</a></li>
                    @endforeach
                </ul>
            </div>
            <div>
                <h2>Offices</h2>
                <ul class="space-y-3 text-sm">
                    @foreach ($officeLinks as $l)
                        <li><a href="{{ url($l['url']) }}" class="text-[color:var(--on-chrome)] transition">{{ $l['label'] }}</a></li>
                    @endforeach
                </ul>
            </div>
            <div>
                <h2>Contact</h2>
                <ul class="space-y-3 text-sm text-[color:var(--on-chrome)]">
                    <li>{{ \App\Models\SiteSetting::get('contact', 'address') }}</li>
                    <li><a href="mailto:{{ \App\Models\SiteSetting::get('contact', 'email') }}" class="transition">{{ \App\Models\SiteSetting::get('contact', 'email') }}</a></li>
                    @php
                        $footPhone = \App\Models\SiteSetting::get('contact', 'phone');
                        $footTel = \App\Support\Dial::tel($footPhone);
                    @endphp
                    <li>@if ($footTel)<a href="{{ $footTel }}" class="transition">{{ $footPhone }}</a>@else{{ $footPhone }}@endif (24/7)</li>
                    @php $altPhone = \App\Models\SiteSetting::get('contact', 'phone_alt'); @endphp
                    @if ($altPhone)<li>{{ $altPhone }}</li>@endif
                </ul>
            </div>
        </div>
        @php
            // Locked in code (config/branding.php) — not editable from the admin
            // panel, so it cannot be changed or removed by panel administrators.
            $devName = config('branding.developer_name');
            $devUrl = config('branding.developer_url');
            $studioName = config('branding.studio_name');
            $studioUrl = config('branding.studio_url');
        @endphp
        <div class="mt-12 flex flex-col items-center justify-between gap-3 border-t border-white/10 pt-6 text-xs text-[color:var(--on-chrome-soft)] sm:flex-row">
            <span>&copy; {{ now()->year }} NPI University of Bangladesh. All rights reserved.</span>
            <span class="foot-legal flex items-center gap-4">
                <a href="{{ url('/privacy') }}" class="transition">Privacy</a>
                <a href="{{ url('/terms') }}" class="transition">Terms</a>
                {{-- One sentence, not two credits side by side: the person who
                     built it, and the studio it was built at. "HopeHubTech ·
                     Md. Shishir Hossain" would read as two separate vendors;
                     "by X at Y" says which is which in three words, and keeps
                     the quietest line on the page quiet.

                     Each half degrades on its own. No URL and the name is
                     still there as plain text, so a deployment that has not
                     been given an address yet never ships a link to nowhere;
                     no studio and the sentence simply ends at the name. --}}
                @if ($devName)
                    <span class="hidden text-white/20 sm:inline">&middot;</span>
                    <span class="text-[color:var(--on-chrome-soft)]">
                        Developed by
                        @if ($devUrl)
                            {{-- rel="author" is what this link actually means. --}}
                            <a href="{{ $devUrl }}" target="_blank" rel="noopener author" class="font-medium text-[color:var(--on-chrome)] transition hover:text-white">{{ $devName }}</a>
                        @else
                            <span class="font-medium text-[color:var(--on-chrome)]">{{ $devName }}</span>
                        @endif
                        @if ($studioName)
                            at
                            @if ($studioUrl)
                                <a href="{{ $studioUrl }}" target="_blank" rel="noopener" class="font-medium text-[color:var(--on-chrome)] transition hover:text-white">{{ $studioName }}</a>
                            @else
                                <span class="font-medium text-[color:var(--on-chrome)]">{{ $studioName }}</span>
                            @endif
                        @endif
                    </span>
                @endif
            </span>
        </div>
    </div>
</footer>
