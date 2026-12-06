@php
    // The home page is what a search engine shows first, and it was falling back
    // to a 48-character stub. The welcome text the university already edits in
    // the admin says this better than anything hard-coded here would.
    $metaDescription = \Illuminate\Support\Str::limit(
        trim(collect([
            \App\Models\SiteSetting::get('home', 'welcome_lead', 'A modern private university near Dhaka, dedicated to knowledge, character and national contribution.'),
            \App\Models\SiteSetting::get('home', 'welcome_body_1', ''),
        ])->filter()->map(fn ($line) => strip_tags((string) $line))->implode(' ')),
        158,
        '…',
        preserveWords: true,   // never cut a word in half in a search result
    );
@endphp

<x-layouts.app :title="config('app.name').' — Official Website'" :description="$metaDescription">
    @php
        $iems = 'https://npiub.pipilikasoft.com/';
        $vc = collect($leaders)->first(fn ($l) => \Illuminate\Support\Str::contains(\Illuminate\Support\Str::lower($l['position']), 'vice') && \Illuminate\Support\Str::contains(\Illuminate\Support\Str::lower($l['position']), 'chancellor') && ! \Illuminate\Support\Str::contains(\Illuminate\Support\Str::lower($l['position']), 'pro')) ?? ($leaders[0] ?? null);
        $featured = $news->first();
        $moreNews = $news->skip(1)->take(4);
        $programsByDept = $programs->groupBy(fn ($p) => optional($p->department)->name);
        $romans = ['I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'];

        // The list of icons an admin is allowed to name, used to keep a typo
        // in the panel from reaching <x-dynamic-component> as a class name.
        // It was fetched three separate times further down, each inside a
        // different conditional — the same pure list, defined once per
        // branch, and in scope only where it happened to be written. Once, at
        // the top, where every section can see it.
        $safeIcons = \App\Support\IconChoices::names();

        // Homepage slides come from the "Home Slider" admin; if none are set,
        // fall back to a single editorial slide over the best available photo.
        $slides = $sliders->map(fn ($s) => [
            // The 1920px WebP conversion, which is what a full-bleed picture
            // actually needs — but only when it was actually generated. Asked
            // for one that never was, Media Library returns a well-formed URL
            // to a file that is not there, and the slide draws an empty frame.
            'image' => \App\Support\Picture::from($s, 'image', 'web'),
            // And the same picture at every width that was generated, so the
            // browser can pick one against the real screen. A phone was
            // downloading the 1920px file and drawing 390px of it; a 2× laptop
            // was being handed 1920 for a 3840px slot and stretching it, which
            // is what "low resolution" looks like on an otherwise composed page.
            'srcset' => \App\Support\Picture::srcset($s, 'image', \App\Models\Slider::WIDTHS),
            'alt' => $s->title,
            'focal' => \App\Support\Masthead::focus($s->focal),
            'kicker' => $s->kicker,
            'title' => $s->title,
            'subtitle' => $s->subtitle,
            'cta_label' => $s->cta_label,
            'cta_url' => $s->cta_url,
        ])->filter(fn ($s) => $s['image'])->values();

        if ($slides->isEmpty()) {
            $slides = collect([[
                'image' => asset('images/convocation/graduates.webp'),
                'alt' => 'Graduates in academic dress at NPI University of Bangladesh’s first convocation',
                'focal' => 'center',
                'title' => 'The first convocation',
                'subtitle' => 'NPI University of Bangladesh, 2025',
                'cta_label' => 'University gallery',
                'cta_url' => route('gallery.index'),
            ]]);
        }

        // The strip takes turns through three notices; the board gets the
        // rest.
        //
        // It was an alert bar for a while: one notice, standing still, and
        // only when something was flagged Important. The owner found it
        // stuck, and asked for notices to take turns. The rule from that
        // round still holds — no notice twice on one page — so the board
        // starts after the three the strip shows. The controller orders by
        // is_important then date, so an Important notice leads the strip.
        $stripNotices = $notices->take(3)->values();

        $boardNotices = $notices->slice($stripNotices->count())->take(6)->values();

        // Section eyebrows/titles are editable from the admin (Homepage Text);
        // the current wording is the default, so nothing changes until edited.
        $ht = fn (string $k, string $d) => \App\Models\SiteSetting::get('home', $k, $d);
    @endphp

    <div class="university-front">
        <div class="campus-cover">
            <x-hero heading="h1" :slides="$slides->all()" />
        </div>
        <nav class="front-departments" aria-label="Academic departments">
            <p class="front-place">Singair, Manikganj</p>
            <h2>Study at NPIUB</h2>
            @foreach ($faculties as $faculty)
                @foreach ($faculty->departments as $department)
                    <a href="{{ route('departments.show', $department->slug) }}">{{ $department->name }}</a>
                @endforeach
            @endforeach
            <a class="front-all" href="{{ route('academics.index') }}">Explore all programmes</a>
        </nav>
    </div>
    <nav class="study-rail" aria-label="Study at NPIUB">
        <div class="wrap">
            <span class="study-rail-title">Student services</span>
            <a href="{{ route('academic.calendar') }}">Academic calendar <span aria-hidden="true">→</span></a>
            <a href="{{ route('notices.index') }}">Notice board <span aria-hidden="true">→</span></a>
            <a href="{{ route('downloads.index') }}">Forms &amp; downloads <span aria-hidden="true">→</span></a>
        </div>
    </nav>

    {{-- ===== LATEST NOTICES =====
         Three notices taking turns, one at a time.

         History, because each version answered a real complaint. It was a
         marquee: six titles crawling through a window narrower than any of
         them on a phone, so no notice was ever wholly on screen. Then one
         notice standing still, and then only when something was flagged
         Important. The owner found that stuck — one sentence for weeks — and
         asked for notices to take turns.

         This keeps what the still version got right. Each notice is shown
         whole, with its date, and the strip links to the one on screen. It
         changes every six seconds by fading, not by travelling, and:

           - it waits while a pointer rests on it or focus is inside it, so
             nothing changes under a reader;
           - it has a pause button, because content that starts moving on its
             own for more than five seconds owes the visitor a way to stop it
             (WCAG 2.2.2, Level A);
           - it does not start at all for somebody who has asked for less
             motion, the same rule as the hero;
           - without JavaScript it is the still strip it used to be, showing
             the first notice.

         The three notices are stacked in one grid cell, so the strip is as
         tall as the longest of them and does not jump between turns. A
         hidden notice is visibility: hidden, which takes it out of the tab
         order and out of what a screen reader reads, so only the notice on
         screen is announced. --}}
    @if ($stripNotices->isNotEmpty())
        @php
            $first = $stripNotices->first();
            $turns = $stripNotices->count() > 1;
        @endphp
        <div class="ticker{{ $first->isPinned() ? ' is-important' : '' }}"
            @if ($turns)
                x-data="{
                    i: 0,
                    n: {{ $stripNotices->count() }},
                    playing: true,
                    held: false,
                    t: null,
                    imp: {{ \Illuminate\Support\Js::from($stripNotices->map(fn ($n) => (bool) $n->isPinned())->all()) }},
                    url: {{ \Illuminate\Support\Js::from($stripNotices->map(fn ($n) => url('/notices/'.$n->slug))->all()) }},
                    init() {
                        if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                            this.playing = false;

                            return;
                        }
                        this.run();
                    },
                    run() { clearInterval(this.t); if (this.playing && ! this.held) { this.t = setInterval(() => { this.i = (this.i + 1) % this.n; }, 6000); } },
                    hold() { this.held = true; clearInterval(this.t); },
                    release() { this.held = false; this.run(); },
                    toggle() { this.playing = ! this.playing; this.run(); },
                }"
                x-bind:class="{ 'is-important': imp[i] }"
                x-on:mouseenter="hold()"
                x-on:mouseleave="release()"
                x-on:focusin="hold()"
                x-on:focusout="release()"
            @endif>
            <span class="ticker-tag">
                <span class="tk-dot" aria-hidden="true"></span>
                @if ($turns)
                    {{-- Both words in one cell, only one showing, so the tag
                         is the width of the longer one and the title beside
                         it does not shift when the label changes. --}}
                    <span class="tk-words">
                        <span class="tk-word{{ $first->isPinned() ? ' is-current' : '' }}" x-bind:class="{ 'is-current': imp[i] }">Important</span>
                        <span class="tk-word{{ $first->isPinned() ? '' : ' is-current' }}" x-bind:class="{ 'is-current': ! imp[i] }">Latest</span>
                    </span>
                @else
                    {{ $first->isPinned() ? 'Important' : 'Latest' }}
                @endif
            </span>
            <a class="ticker-now" href="{{ url('/notices/'.$first->slug) }}" @if ($turns) x-bind:href="url[i]" @endif>
                <span class="tk-slides">
                    @foreach ($stripNotices as $k => $latest)
                        <span class="tk-slide{{ $k === 0 ? ' is-current' : '' }}" @if ($turns) x-bind:class="{ 'is-current': i === {{ $k }} }" @endif>
                            @if ($latest->notice_date)
                                {{-- d M Y, which is what the notices index
                                     this links to prints. --}}
                                <time class="tk-date" datetime="{{ $latest->notice_date->toDateString() }}">{{ $latest->notice_date->format('d M Y') }}</time>
                            @endif
                            <span class="tk-title">{{ $latest->title }}</span>
                        </span>
                    @endforeach
                </span>
            </a>
            @if ($turns)
                {{-- hidden until Alpine starts: without script nothing moves,
                     and a button that does nothing is worse than none. One
                     fixed name with aria-pressed is the toggle-button pattern,
                     so a screen reader says "Pause notices, pressed". --}}
                <button type="button" class="tk-pause" hidden x-bind:hidden="false"
                    x-on:click="toggle()"
                    x-bind:aria-pressed="playing ? 'false' : 'true'"
                    aria-label="Pause notices">
                    <svg x-show="playing" width="12" height="12" viewBox="0 0 12 12" aria-hidden="true"><rect x="2" y="1" width="3" height="10" fill="currentColor"/><rect x="7" y="1" width="3" height="10" fill="currentColor"/></svg>
                    <svg x-show="! playing" x-cloak width="12" height="12" viewBox="0 0 12 12" aria-hidden="true"><path d="M3 1l8 5-8 5z" fill="currentColor"/></svg>
                </button>
            @endif
            <a class="ticker-all" href="{{ url('/notices') }}">All notices</a>
        </div>
    @endif

    {{-- ===== ACADEMICS INDEX (grouped by faculty) ===== --}}
    @if ($faculties->isNotEmpty())
        <section style="border-top:1px solid var(--line)">
            <div class="wrap sec-list">
                <div class="sec-h sec-h--lead" data-reveal>
                    <div><span class="glabel">{{ $ht('academics_eyebrow', 'Academics') }}</span><h2 class="mt-3">{{ $ht('academics_title', 'Faculties & Programmes') }}</h2></div>
                    <a class="more" href="{{ route('academics.index') }}">All programmes</a>
                </div>
                @php
                    // Three arrangements, chosen in the panel. Which one is
                    // right depends on whether the departments have photographs
                    // of their own and how many of them there are yet;
                    // App\Support\AcademicsIndex explains each.
                    $acStyle = \App\Support\AcademicsIndex::current();
                @endphp
                @if ($acStyle === 'cards')
                    <div class="faccard-grid" data-reveal>
                        @foreach ($faculties as $faculty)
                            @foreach ($faculty->departments as $dept)
                                @php
                                    $cImg = \App\Support\Picture::from($dept, 'image', 'thumb')
                                        ?: \App\Support\Picture::from($dept, 'hero', 'hero');
                                    $cFac = \Illuminate\Support\Str::of($faculty->name)->replaceFirst('Faculty of ', '');
                                @endphp
                                <a class="faccard" href="{{ url('/departments/'.$dept->slug) }}" style="--accent: {{ $dept->accent() }};">
                                    {{-- A department with no picture yet gets a band of its own
                                         colour with its short name on it, rather than a hole in
                                         the row or a borrowed photograph. --}}
                                    @if ($cImg)
                                        <span class="faccard-pic" style="background-image:url('{{ $cImg }}')"></span>
                                    @else
                                        <span class="faccard-pic faccard-pic--none">{{ $dept->short_name ?: \Illuminate\Support\Str::limit($dept->name, 12, '') }}</span>
                                    @endif
                                    <span class="faccard-body">
                                        <span class="faccard-fac">{{ $cFac }}</span>
                                        <span class="faccard-name">{{ $dept->name }}</span>
                                        <span class="faccard-progs">
                                            @foreach ($dept->programs as $prog)
                                                <span class="faccard-prog">{{ $prog->degree ?: $prog->name }}</span>
                                            @endforeach
                                        </span>
                                    </span>
                                </a>
                            @endforeach
                        @endforeach
                    </div>
                @elseif ($acStyle === 'index')
                    <div class="facx" data-reveal>
                        @foreach ($faculties as $faculty)
                            <div class="facx-fac"><span class="facx-faclabel">{{ \Illuminate\Support\Str::of($faculty->name)->replaceFirst('Faculty of ', '') }}</span></div>
                            @foreach ($faculty->departments as $dept)
                                <a class="facx-row" href="{{ url('/departments/'.$dept->slug) }}" style="--accent: {{ $dept->accent() }};">
                                    <span class="facx-bar" aria-hidden="true"></span>
                                    <span class="facx-name">{{ $dept->name }}</span>
                                    {{-- Always rendered, empty or not: the row is a grid and a
                                         missing cell would slide the arrow under the name. --}}
                                    <span class="facx-progs">
                                        @foreach ($dept->programs as $prog)
                                            <span class="facx-prog">{{ $prog->degree ?: $prog->name }}</span>
                                        @endforeach
                                    </span>
                                    <svg class="facx-go" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                                </a>
                            @endforeach
                        @endforeach
                    </div>
                @else
                <div class="facac-wrap" data-reveal x-data="{ move(dir) { const tr = this.$refs.ftrack; const c = tr.querySelector('.facac-item'); const d = c ? c.clientWidth + 14 : 320; tr.scrollBy({ left: dir * d, behavior: 'smooth' }); } }">
                    <button type="button" class="facac-arrow prev" @click="move(-1)" aria-label="Previous department"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M15 6l-6 6 6 6"/></svg></button>
                    <button type="button" class="facac-arrow next" @click="move(1)" aria-label="Next department"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 6l6 6-6 6"/></svg></button>
                <div class="facac" x-ref="ftrack">
                    @foreach ($faculties as $faculty)
                        @foreach ($faculty->departments as $dept)
                            @php
                                $dAccent = $dept->accent();
                                $dIco = in_array($dept->icon, $safeIcons, true) ? $dept->icon : null;
                                $dImg = \App\Support\Picture::from($dept, 'image', 'thumb')
                                    ?: \App\Support\Picture::from($dept, 'hero', 'hero');
                                $facShort = \Illuminate\Support\Str::of($faculty->name)->replaceFirst('Faculty of ', '');
                            @endphp
                            <a class="facac-item" href="{{ url('/departments/'.$dept->slug) }}" style="--accent: {{ $dAccent }};">
                                @if ($dImg)<span class="facac-img" style="background-image:url('{{ $dImg }}')"></span>@endif
                                <span class="facac-scrim"></span>
                                <span class="facac-rail">{{ $dept->short_name ?: $dept->name }}</span>
                                <span class="facac-content">
                                    <span class="facac-tag">
                                        @if ($dIco)<x-dynamic-component :component="'heroicon-o-'.$dIco" class="h-4 w-4" />@endif
                                        {{ $facShort }}
                                    </span>
                                    <span class="facac-name">{{ $dept->name }}</span>
                                    @if ($dept->programs->isNotEmpty())
                                        <span class="facac-progs">
                                            @foreach ($dept->programs as $prog)
                                                <span class="facac-prog">{{ $prog->degree ?: $prog->name }}</span>
                                            @endforeach
                                        </span>
                                    @endif
                                    <span class="facac-go">Explore department
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                                    </span>
                                </span>
                            </a>
                        @endforeach
                    @endforeach
                </div>
                </div>
                @endif
            </div>
        </section>
    @endif

    {{-- The quick-access row of four stood here: Apply Now, Notices, Academic
         Calendar, i-EMS Portal. Every one of them is in the header now — Apply
         is the button, the other three are links in the utility strip, and the
         search field reaches all of them by name. A row of four boxes repeating
         the navigation directly above it is the most recognisable furniture a
         free template has, and it was costing the page a screen to say nothing
         new. --}}

    {{-- ===== PLINTH (stats) ===== --}}
    @if (! empty($stats))
        <div class="plinth-wrap wrap" data-reveal>
            <div class="plinth"><div class="plinth-in" style="--cols:{{ min(count($stats), 6) }}">
                @foreach ($stats as $stat)
                    <div class="cell">
                        @php $ico = in_array($stat['icon'] ?? '', $safeIcons, true) ? $stat['icon'] : null; @endphp
                        @if ($ico)
                            <x-dynamic-component :component="'heroicon-o-'.$ico" class="stat-ico" />
                        @endif
                        <div class="n num">
                            @if ($stat['count'] ?? false)
                                {{ number_format((int) $stat['value']) }}@if(!empty($stat['suffix']))<span class="u">{{ $stat['suffix'] }}</span>@endif
                            @else
                                {{ $stat['value'] }}@if(!empty($stat['suffix']))<span class="u">{{ $stat['suffix'] }}</span>@endif
                            @endif
                        </div>
                        <div class="t">{{ $stat['label'] }}</div>
                    </div>
                @endforeach
            </div></div>
        </div>
    @endif

    {{-- ===== IDENTITY / WELCOME ===== --}}
    <section style="background:var(--surface);border-bottom:1px solid var(--line)">
        <div class="wrap sec-say">
            {{-- The section is introduced by an eyebrow and a large paragraph
                 rather than a heading, so the outline jumped from the page
                 title straight to the pillars below. This names it for anyone
                 navigating by heading, and changes nothing on screen. --}}
            <h2 class="sr-only">{{ $welcome['eyebrow'] ?: 'Welcome to NPIUB' }}</h2>

            <div class="grid items-start gap-14 lg:grid-cols-[1.05fr_1.35fr]" data-reveal>
                <div>
                    @if (!empty($welcome['eyebrow']))
                        <span class="glabel">{{ $welcome['eyebrow'] }}</span>
                    @endif
                    <p class="mt-5 font-serif text-[1.85rem] font-normal leading-[1.32]" style="color:var(--ink)">{{ $welcome['lead'] }}</p>
                </div>
                <div class="text-[1.04rem] leading-relaxed" style="color:var(--ink-soft)">
                    @if (!empty($welcome['body_1']))
                        <div class="hwel-body"><x-ui.rich-text :value="$welcome['body_1']" /></div>
                    @endif
                    @if (!empty($welcome['body_2']))
                        <div class="hwel-body mt-4"><x-ui.rich-text :value="$welcome['body_2']" /></div>
                    @endif
                </div>
            </div>
            @if (!empty($features))
                <div class="mt-16 grid border-t-2 md:grid-cols-3" style="border-color:var(--ink)" data-reveal>
                    @foreach ($features as $i => $p)
                        @php $ico = in_array($p['icon'] ?? null, $safeIcons, true) ? $p['icon'] : null; @endphp
                        {{-- The column count is fixed at three and the number of
                             items is not: the university adds these in the
                             panel. A fourth and fifth dropped to a second row
                             with no rule above them, so the row that the 2px
                             line across the top defines simply stopped at the
                             third item and the rest floated underneath it.
                             Anything from the fourth on carries its own. --}}
                        <div class="py-8 pr-8 {{ $i % 3 > 0 ? 'md:border-l md:pl-8' : '' }} {{ $i >= 3 ? 'md:border-t' : '' }}" style="border-color:var(--line)">
                            @if ($ico)
                                <x-dynamic-component :component="'heroicon-o-'.$ico" class="h-8 w-8" style="color:var(--gold)" />
                            @else
                                <div class="font-serif text-[1.5rem]" style="color:var(--gold)">{{ $romans[$i] ?? ($i + 1) }}</div>
                            @endif
                            <h3 class="mt-3 text-[1.34rem]">{{ $p['title'] }}</h3>
                            <p class="mt-2.5 text-[.96rem]" style="color:var(--ink-soft)">{{ $p['description'] }}</p>
                        </div>
                    @endforeach
                </div>
            @endif

            {{-- What the university is, rather than how much of it there is.
                 Deliberately not in the statistics plinth: a row of numbers
                 turns recognition into a quantity. --}}
            <x-site.credentials />
        </div>
    </section>

    {{-- ===== LEADERSHIP MESSAGES (Chairman + Vice-Chancellor) ===== --}}
    @php
        $lower = fn ($s) => \Illuminate\Support\Str::lower((string) $s);
        // Chairman (Board of Trustees) on the left, Vice-Chancellor on the
        // right; either is skipped if missing, and so is either who has not
        // written a message. The section is headed "Messages from Our
        // Leadership"; a card in it with no message is an empty promise, and
        // the words that used to fill one were invented here and printed
        // under a real person's name and title.
        $msgLeaders = collect([$chairman, $vc])
            ->filter()
            ->filter(fn ($l) => filled($l['message'] ?? null))
            ->unique(fn ($l) => $l['link'])
            ->values();
        $roleLabel = function ($l) use ($lower) {
            $p = $lower($l['position']);
            if (\Illuminate\Support\Str::contains($p, 'chairman')) {
                return 'From the Chairman';
            }
            if (\Illuminate\Support\Str::contains($p, 'vice') && \Illuminate\Support\Str::contains($p, 'chancellor')) {
                return 'From the Vice-Chancellor';
            }

            return 'Message';
        };

    @endphp
    @if ($msgLeaders->isNotEmpty())
        <section style="background:var(--ground-2)">
            <div class="wrap sec-say">
                <div class="sec-h" data-reveal>
                    <div><span class="glabel">{{ $ht('lead_eyebrow', 'Leadership') }}</span><h2 class="mt-3">{{ $ht('lead_title', 'Messages from Our Leadership') }}</h2></div>
                </div>
                <div class="lead-msg-grid {{ $msgLeaders->count() === 1 ? 'is-single' : '' }}" data-reveal>
                    @foreach ($msgLeaders as $leader)
                        <div class="lead-msg">
                            <div class="lead-msg-top">
                                <div class="framed lead-msg-photo">
                                    <img src="{{ $leader['photo'] ?: \App\Support\Crest::at(300) }}" alt="{{ $leader['name'] }}"
                                         style="{{ $leader['photo'] ? '' : 'object-fit:contain;padding:18%;background:var(--surface)' }}"
                                         onerror="this.onerror=null;this.src='{{ \App\Support\Crest::at(300) }}';this.style.cssText='object-fit:contain;padding:18%;background:var(--surface)'">
                                </div>
                                <div class="lead-msg-id">
                                    <span class="glabel">{{ $roleLabel($leader) }}</span>
                                    <div class="lead-msg-name">{{ $leader['name'] }}</div>
                                    <div class="lead-msg-pos">{{ $leader['position'] }}</div>
                                </div>
                            </div>
                            <p class="lead-msg-body">{{ $leader['message'] }}</p>
                            @if (!empty($leader['link']))
                                <a class="fh-link mt-5 inline-flex" href="{{ $leader['link'] }}">Read the full message
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
                                </a>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- ===== NEWS, NOTICES & EVENTS ===== --}}
    {{-- The section used to open on news alone, which was fine while news was
         the only thing in it. With the notice board inside, that guard would
         have made the notices depend on an article existing: a university
         with notices and no news would have shown neither. Each of the three
         blocks guards itself now, and the section appears if any of them
         has something. --}}
    @if ($news->isNotEmpty() || $boardNotices->isNotEmpty() || $events->isNotEmpty())
        @php
            // Legacy news almost all carry a generic category — "all",
            // "general", "news" — and this used to turn every one of them into
            // the word "News". Measured on the live page, that printed the
            // same badge on the feature and on all four rows beside it: five
            // labels, no information, in the colour reserved for the one thing
            // on a row worth noticing. A badge is now printed only where the
            // category says something the date does not; everywhere else the
            // row carries its date alone.
            $catLabel = fn ($c) => in_array(strtolower(trim((string) $c)), ['', 'all', 'general', 'news'], true)
                ? ''
                : \App\Support\CategoryLabel::for($c);

            // The heading used to read "News & Events" whatever was below it.
            // Every event in the database is dated before today — the events
            // page files all three under "Past events" — so the strip rendered
            // nothing and the heading named something the section did not
            // have. The default now says what is actually there. A title set
            // in the admin still wins: this is only the fallback.
            $has = collect([
                $news->isNotEmpty() ? 'News' : null,
                $boardNotices->isNotEmpty() ? 'Notices' : null,
                $events->isNotEmpty() ? 'Events' : null,
            ])->filter()->values();

            $newsTitle = $has->count() > 1
                ? $has->slice(0, -1)->join(', ').' & '.$has->last()
                : $has->first();
        @endphp
        <section class="wrap sec-list">
            <div class="sec-h sec-h--lead" data-reveal>
                <div><span class="glabel">{{ $ht('news_eyebrow', 'Newsroom') }}</span><h2 class="mt-3">{{ $ht('news_title', $newsTitle) }}</h2></div>
                @if ($news->isNotEmpty())<a class="more" href="{{ url('/news') }}">All news</a>@endif
            </div>
            @if ($news->isNotEmpty())
            <div class="mosaic" data-reveal>
                @php $fCover = \App\Support\Picture::from($featured, 'cover', 'large'); @endphp
                <a class="feat" href="{{ url('/news/'.$featured->slug) }}">
                    <img src="{{ $fCover ?: \App\Support\Crest::at(300) }}" alt="{{ $featured->title }}" style="{{ $fCover ? '' : 'object-fit:contain;padding:12%;background:#0c2c1b' }}"
                         onerror="this.onerror=null;this.src='{{ \App\Support\Crest::at(300) }}';this.style.cssText='object-fit:contain;padding:12%;background:#0c2c1b'">
                    <div class="grad"></div>
                    <div class="cap">
                        <div class="cat">@if ($c = $catLabel($featured->category)){{ $c }} · @endif{{ $featured->published_at?->format('d M Y') }}</div>
                        <h3>{{ \Illuminate\Support\Str::limit($featured->title, 90) }}</h3>
                        @if ($featured->excerpt)<p class="feat-ex">{{ \Illuminate\Support\Str::limit($featured->excerpt, 130) }}</p>@endif
                        <span class="feat-read">Read story</span>
                    </div>
                </a>
                <div class="news-rail">
                    @foreach ($moreNews as $article)
                        @php $cover = \App\Support\Picture::from($article, 'cover', 'thumb'); @endphp
                        <a class="nrow" href="{{ url('/news/'.$article->slug) }}">
                            <div class="th"><img loading="lazy" decoding="async" src="{{ $cover ?: \App\Support\Crest::at(300) }}" alt="" style="{{ $cover ? '' : 'object-fit:contain;padding:16%;background:var(--ground-2)' }}"
                                 onerror="this.onerror=null;this.src='{{ \App\Support\Crest::at(300) }}';this.style.cssText='object-fit:contain;padding:16%;background:var(--ground-2)'"></div>
                            <div class="nrow-body">
                                <div class="meta">@if ($c = $catLabel($article->category))<b>{{ $c }}</b> · @endif{{ $article->published_at?->format('d M Y') }}</div>
                                <h3>{{ \Illuminate\Support\Str::limit($article->title, 84) }}</h3>
                            </div>
                        </a>
                    @endforeach
                </div>
            </div>
            @endif

            {{-- ===== NOTICE BOARD =====
                 Until now a notice appeared on the home page in exactly one
                 place: the strip under the hero, which showed one at a time.
                 Nowhere on the page was there a list of them. On a university
                 site in this country the notice board is the most-visited
                 thing there is — routines, fee deadlines, results — so this
                 is the gap worth closing, not a decoration.

                 The row is <x-cards.notice-item>, which the notices index
                 already uses: the date, the category, the importance mark,
                 the attachment's format and size, and a two-line clamp on the
                 title. Writing a second row here would have meant two
                 definitions of the same thing drifting apart, and this one is
                 already the better of the two. --}}
            @if ($boardNotices->isNotEmpty())
                <div class="nb-wrap" data-reveal>
                    <div class="ev-head">
                        <span class="glabel">{{ $ht('notices_eyebrow', 'Notice Board') }}</span>
                        <a class="more" href="{{ url('/notices') }}">All notices</a>
                    </div>
                    <div class="nb-grid">
                        @foreach ($boardNotices as $n)
                            <x-cards.notice-item :notice="$n" />
                        @endforeach
                    </div>
                </div>
            @endif

            @if ($events->isNotEmpty())
                <div class="ev-wrap" data-reveal>
                    <div class="ev-head">
                        <span class="glabel">{{ $ht('events_eyebrow', 'Upcoming Events') }}</span>
                        <a class="more" href="{{ url('/events') }}">All events</a>
                    </div>
                    <div class="ev-strip">
                        @foreach ($events as $event)
                            <a class="ev-card" href="{{ url('/events/'.$event->slug) }}">
                                <div class="ev-date">
                                    <b>{{ $event->starts_at?->format('d') }}</b>
                                    <span>{{ $event->starts_at?->format('M') }}</span>
                                </div>
                                <div class="ev-body">
                                    <div class="ev-meta">
                                        {{ $event->starts_at?->format('D, g:i A') }}@if ($event->venue) · {{ $event->venue }}@endif
                                    </div>
                                    <h4>{{ \Illuminate\Support\Str::limit($event->title, 70) }}</h4>
                                </div>
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif
        </section>
    @endif

    {{-- ===== RESEARCH ===== --}}
    @if ($research->isNotEmpty())
        <section style="border-top:1px solid var(--line)">
            <div class="wrap sec-list">
                <div class="sec-h" data-reveal>
                    <div><span class="glabel">{{ $ht('research_eyebrow', 'Knowledge') }}</span><h2 class="mt-3">{{ $ht('research_title', 'Research & Publications') }}</h2></div>
                    <a class="more" href="{{ url('/research') }}">All research</a>
                </div>
                <div class="rgrid" data-reveal>
                    @foreach ($research as $item)
                        @php $rc = \App\Support\Picture::from($item, 'cover', 'thumb'); @endphp
                        <a class="rcard" href="{{ url('/research/'.$item->slug) }}">
                            <div class="rthumb"><img loading="lazy" decoding="async" src="{{ $rc ?: \App\Support\Crest::at(300) }}" alt="" style="{{ $rc ? '' : 'object-fit:contain;padding:20%;background:var(--ground-2)' }}"
                                 onerror="this.onerror=null;this.src='{{ \App\Support\Crest::at(300) }}';this.style.cssText='object-fit:contain;padding:20%;background:var(--ground-2)'"></div>
                            <div class="rbody">
                                <div class="rmeta">{{ \App\Support\CategoryLabel::for($item->category ?: 'Research') }} · {{ $item->published_at?->format('M Y') }}</div>
                                <h3>{{ \Illuminate\Support\Str::limit($item->title, 90) }}</h3>
                                @if ($item->excerpt)<p>{{ \Illuminate\Support\Str::limit($item->excerpt, 110) }}</p>@endif
                            </div>
                        </a>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- ===== NOTABLE ALUMNI (testimonial carousel) ===== --}}
    @if ($alumni->isNotEmpty())
        <section style="border-top:1px solid var(--line)">
            <div class="wrap sec-list">
                <div>
                    <div class="sec-h sec-h--quiet" data-reveal>
                        <div><span class="glabel">{{ $ht('alumni_eyebrow', 'Our Graduates') }}</span><h2 class="mt-3">{{ $ht('alumni_title', 'Alumni Spotlight') }}</h2></div>
                        <a class="more" href="{{ url('/alumni') }}">All alumni</a>
                    </div>

                    <div class="alumc-shell" data-reveal data-alumni>
                        @if ($alumni->count() > 1)
                            <button type="button" class="alumc-arrow prev" data-alumni-prev aria-label="Previous alumni">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M15 6l-6 6 6 6"/></svg>
                            </button>
                            <button type="button" class="alumc-arrow next" data-alumni-next aria-label="Next alumni">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 6l6 6-6 6"/></svg>
                            </button>
                        @endif
                        <div class="alumc-viewport">
                        <div class="alumc-track" data-alumni-track>
                            @foreach ($alumni as $alum)
                                @php
                                    $photo = $alum->getFirstMediaUrl('photo');
                                    // Card shows only a short job title; company/department/location live on the details page.
                                    $role = \Illuminate\Support\Str::limit(trim((string) ($alum->designation ?: \Illuminate\Support\Str::before((string) $alum->current_position, ','))), 42);
                                    // Show only the short testimonial quote on the card (the full bio
                                    // lives on the alumnus details page).
                                    //
                                    // Their words, or none. A seeder wrote the same sentence into every
                                    // alumnus whose testimonial was empty — seven of the eight on this
                                    // page carried it, word for word, under seven different faces — and
                                    // OwnWords knows that sentence and the two others it produced. It
                                    // also still drops a "quote" that only repeats the person's name,
                                    // which is how some legacy rows were imported.
                                    $quote = \App\Support\OwnWords::quote($alum->testimonial, $alum->name);
                                    $batch = $alum->batch ? 'Batch '.$alum->batch : ($alum->graduation_year ? 'Class of '.$alum->graduation_year : null);
                                    // On the home page alumni come from every department, so show the
                                    // department (short label) alongside the batch.
                                    $dept = $alum->department_label ?: $alum->department?->name;
                                    $cardMeta = collect([$dept, $batch])->filter()->implode(' · ');
                                @endphp
                                <a class="alumc-card" href="{{ url('/alumni/'.$alum->slug) }}">
                                    {{-- No quote, no quotation. The fallback here read "Proud to be a
                                         graduate of NPI University of Bangladesh." — one more sentence
                                         nobody wrote, set in quotation marks under their photograph. --}}
                                    @if ($quote)
                                        <span class="alumc-mark" aria-hidden="true">&ldquo;</span>
                                        <p class="alumc-quote">{{ \Illuminate\Support\Str::limit($quote, 160) }}</p>
                                    @endif
                                    <div class="alumc-foot">
                                        <span class="alumc-avatar">
                                            <img loading="lazy" decoding="async" src="{{ $photo ?: \App\Support\Crest::at(300) }}" alt="{{ $alum->name }}" style="{{ $photo ? '' : 'object-fit:contain;padding:20%;background:var(--ground-2)' }}"
                                                 onerror="this.onerror=null;this.src='{{ \App\Support\Crest::at(300) }}';this.style.cssText='object-fit:contain;padding:20%;background:var(--ground-2)'">
                                        </span>
                                        <span class="alumc-id">
                                            <span class="alumc-name">{{ $alum->name }}</span>
                                            @if ($role)<span class="alumc-role">{{ $role }}</span>@endif
                                            @if ($cardMeta)<span class="alumc-batch">{{ $cardMeta }}</span>@endif
                                        </span>
                                    </div>
                                </a>
                            @endforeach
                        </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    @endif

    {{-- ===== GALLERY ===== --}}
    @if ($galleryImages->isNotEmpty())
        <section class="wrap sec-list">
            <div class="sec-h" data-reveal>
                <div><span class="glabel">{{ $ht('gallery_eyebrow', 'Campus Life') }}</span><h2 class="mt-3">{{ $ht('gallery_title', 'Moments from NPIUB') }}</h2></div>
                <a class="more" href="{{ url('/galleries') }}">View gallery</a>
            </div>
            {{-- Four, not five: one feature and three beside it. The old grid gave
                 the feature twice the width of the others at the same 1.43 aspect
                 ratio, so it was the same rectangle drawn twice over, and a wide
                 group photograph in it put the faces small and cut the heads. --}}
            <div class="galx" data-reveal>
                @foreach ($galleryImages->take(4) as $img)
                    @php
                        $g = \App\Support\Picture::from($img, 'image', 'large');
                        $album = $img->album;
                        // Each tile goes to the album its photograph is in. They all
                        // went to the index before, so clicking the ribbon-cutting
                        // and clicking the laboratory landed in the same place.
                        $gHref = $album && filled($album->slug) ? url('/galleries/'.$album->slug) : url('/galleries');
                        // What a screen reader hears. The caption if there is one,
                        // then the album's name — never five identical strings,
                        // which is what the single fallback produced.
                        $gAlt = $img->caption ?: ($album->title ?? 'A photograph from NPIUB');
                    @endphp
                    @if ($g)
                        <a href="{{ $gHref }}" class="galx-tile {{ $loop->first ? 'is-latest' : '' }}">
                            <img src="{{ $g }}" alt="{{ $gAlt }}" loading="lazy"
                                 onerror="this.onerror=null;this.src='{{ \App\Support\Crest::at(300) }}';this.classList.add('galx-fallback')">
                            @if ($loop->first)<span class="galx-badge"><span class="galx-badge-dot"></span> Latest</span>@endif
                            {{-- Only when there is something to say. The fallback printed
                                 "Campus life at NPIUB" under all five photographs,
                                 because not one of them has a caption yet. --}}
                            @if (filled($img->caption))
                                <span class="galx-cap">
                                    <span class="galx-cap-line"></span>
                                    {{ $img->caption }}
                                </span>
                            @endif
                        </a>
                    @endif
                @endforeach
            </div>
        </section>
    @endif

    {{-- ===== CTA ===== --}}
    <section class="cta-band">
        <img loading="lazy" decoding="async" class="crestwm" src="{{ \App\Support\Crest::at(300) }}" alt="">
        <div class="relative wrap sec-end text-center" data-reveal>
            <h2 class="mx-auto max-w-[20ch] text-[clamp(2.1rem,4vw,3.1rem)] font-medium text-white">{{ $ht('cta_title', 'Begin your journey at NPIUB.') }}</h2>
            <div class="mx-auto my-6.5 h-[3px] w-[70px]" style="background:var(--gold-soft)"></div>
            <p class="mx-auto max-w-[52ch] text-[1.12rem]" style="color:#d3e2d5">Review entry requirements, tuition fees and scholarship information for your programme.</p>
            <div class="mt-9 flex flex-wrap justify-center gap-4">
                <a class="btn-light" href="{{ url('/admissions') }}">Admissions guide</a>
                <a class="btn-outline-light" href="{{ url('/downloads') }}">Browse forms and downloads</a>
            </div>
        </div>
    </section>
</x-layouts.app>
