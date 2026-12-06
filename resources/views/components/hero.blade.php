@props([
    'style' => null,
    'slides' => [],
    'facts' => [],
    'heading' => 'h1',
    'interval' => 7000,
    // Which banner setting this page follows. The home page and the department
    // pages carry different pictures and so choose separately.
    'surface' => 'home',
])

{{--
    A full-bleed hero: the photograph runs edge to edge, and the words are
    arranged around it rather than floated over the middle of it.

    The three arrangements differ by structure, not by where a box of text
    sits — that was the earlier set, and moving a box is not a design:

      index    the frames are named down the side, so the hero is also a menu
      curtain  a column floor to ceiling on one side, the picture full height
      deck     the other frames shown as pictures you can see and click

    The image is an <img>, not a CSS background. That is not tidiness: a
    background image is invisible to the browser's preload scanner and cannot
    carry fetchpriority, and replacing one with an <img> has been measured at
    around a third off the largest-paint time. This is the biggest picture on
    the site, so it is the measurement that matters most.
--}}
@php
    use App\Support\Masthead;
    use Illuminate\Support\Str;

    $style = Masthead::forPage($style, $surface);

    $slides = collect($slides)
        ->filter(fn ($s) => filled($s['title'] ?? null) || filled($s['image'] ?? null))
        ->values();

    if ($slides->isEmpty()) {
        $slides = collect([['image' => null, 'title' => config('app.name')]]);
    }

    $first = $slides->first();
    $many = $slides->count() > 1;
    $facts = Masthead::ledger($facts);
    $noPhoto = $slides->every(fn ($s) => blank($s['image'] ?? null));

    // Only the fields the words swap between frames. Rendered on the server for
    // the first frame, so the headline a search engine reads is in the HTML
    // that arrives rather than assembled afterwards.
    $frames = $slides->map(fn ($s) => [
        'kicker' => (string) ($s['kicker'] ?? ''),
        'title' => (string) ($s['title'] ?? ''),
        'subtitle' => (string) ($s['subtitle'] ?? ''),
        'ctaLabel' => (string) ($s['cta_label'] ?? ''),
        'ctaUrl' => (string) ($s['cta_url'] ?? ''),
    ])->all();

    // A field no frame fills should take no room. Checking the first frame only
    // left an empty line holding its own height on a slider whose later frames
    // do use it — and, worse, an empty line on one that never does.
    $has = fn (string $key) => collect($frames)->contains(fn ($f) => filled($f[$key]));

    // A short name for each frame, for the styles that list them rather than
    // representing them as anonymous dots. The kicker is already written to be
    // two or three words; where there isn't one, the opening of the headline
    // will do.
    $labels = collect($frames)->map(fn ($f) => Str::limit(
        filled($f['kicker']) ? $f['kicker'] : Str::words(strip_tags($f['title']), 3, ''),
        26,
    ))->all();

    // Which styles put a shade on the picture, and therefore render one. The
    // column needs none: its words sit on a surface of their own.
    $scrim = in_array($style, ['index', 'deck'], true);
@endphp

<section {{ $attributes->class([
        'fh',
        'fh--'.$style,
        'is-single' => ! $many,
        'no-photo' => $noPhoto,
    ]) }}
    aria-label="{{ $many ? 'Featured' : 'Page header' }}"
    @if ($many)
        x-data="{
            i: 0,
            n: {{ $slides->count() }},
            playing: true,
            t: null,
            // Flipped on every change of frame. A CSS animation does not
            // restart when a class is taken off an element and put back on in
            // the same frame, so the bar that filled once stayed full — the
            // control worked and looked broken. Alternating the animation's
            // name forces the browser to start it again. The words are revealed
            // by an animation too, and are restarted the same way.
            tick: 0,
            // Whether the pointer is resting on something a reader is using.
            // This is not the same as having stopped it, and the two have to
            // look different — see hold().
            held: false,
            f: {{ \Illuminate\Support\Js::from($frames) }},
            init() {
                // Somebody who has asked their computer for less movement is
                // not asking for a carousel. It waits for them instead.
                if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                    this.playing = false;

                    return;
                }
                this.run();
            },
            show(x) { this.i = ((x % this.n) + this.n) % this.n; this.tick++; },
            run() { clearInterval(this.t); this.t = setInterval(() => this.show(this.i + 1), {{ $interval }}); },
            // Holding stops the clock AND says so, because the progress bar is
            // a CSS animation that knew nothing about this: it went on filling
            // while the frame never changed, so a pause looked exactly like a
            // slideshow refusing to advance.
            hold() { this.held = true; clearInterval(this.t); },
            resume() { this.held = false; if (this.playing) this.run(); },
            // Choosing a frame restarts the clock rather than stopping it for
            // good. Stopping it looked exactly like the control being broken —
            // one tap and nothing ever moved again.
            go(x) { this.show(x); this.resume(); },
        }"
        :class="{ 'is-paused': ! playing || held }"
        style="--dur: {{ $interval }}ms"
    @endif>

    <div class="fh-pics">
        @if ($noPhoto)
            {{-- Nothing uploaded. The field carries the university's own crest
                 at proper scale rather than standing empty. --}}
            <img class="fh-seal" aria-hidden="true" alt=""
                 src="{{ \App\Support\Crest::at(220) }}">
        @endif

        @foreach ($slides as $idx => $slide)
            @if ($slide['image'] ?? null)
                {{-- The live frame drifts slowly closer over its seven seconds.
                     A photograph that is perfectly still for seven seconds reads
                     as a screenshot; this is the smallest amount of movement
                     that stops it doing that, and it is off entirely for anyone
                     who has asked their computer for less of it. --}}
                <img class="fh-pic @if ($idx === 0) live @endif"
                     src="{{ $slide['image'] }}"
                     {{-- The candidates, where a record has more than one. The
                          picture runs edge to edge at every width, so `sizes`
                          is simply the viewport — and saying so is what lets
                          the browser choose before any CSS has been read. --}}
                     @if (! empty($slide['srcset']))
                         srcset="{{ $slide['srcset'] }}" sizes="100vw"
                     @endif
                     alt="{{ $idx === 0 ? ($slide['alt'] ?? '') : '' }}"
                     @if ($idx !== 0) aria-hidden="true" @endif
                     style="object-position: center {{ $slide['focal'] ?? 'center' }}{{ $many && $idx > 0 ? ';opacity:0' : '' }}"
                     @if ($many)
                         :style="{ opacity: i === {{ $idx }} ? 1 : 0 }"
                         :class="{ live: i === {{ $idx }} }"
                     @endif
                     {{-- One high-priority image per page, and this is it. --}}
                     @if ($idx === 0) fetchpriority="high" loading="eager" @else loading="lazy" @endif
                     decoding="async">
            @endif
        @endforeach
    </div>

    @if ($scrim)
        {{-- Directional, not a flat wash: dark where the words are, clear where
             the photograph should be seen. The contrast is measured against
             this, never against the photograph, because photographs change. --}}
        <div class="fh-scrim" aria-hidden="true"></div>
    @endif

    {{-- The controls sit on the picture but outside it in the markup. Inside
         .fh-pics they were sealed into that element's stacking context, which
         put them underneath a shade that is 93% opaque at the bottom of the
         frame — they worked perfectly and were all but invisible, which is
         indistinguishable from broken. --}}
    @if ($many)
        @if ($style === 'index')
            {{-- Not dots. Every frame is named and in order, so the reader can
                 see what else is here and go straight to it — the hero doubles
                 as a short contents page for the three things the university
                 most wants said. --}}
            <ol class="fh-index" @mouseenter="hold()" @mouseleave="resume()">
                @foreach ($slides as $idx => $slide)
                    <li>
                        <button type="button" @click="go({{ $idx }})"
                                :class="{ on: i === {{ $idx }}, alt: tick % 2 === 1 }"
                                aria-label="Show {{ $labels[$idx] ?: 'frame '.($idx + 1) }}">
                            <span class="fh-index-n">{{ str_pad((string) ($idx + 1), 2, '0', STR_PAD_LEFT) }}</span>
                            <span class="fh-index-l">{{ $labels[$idx] }}</span>
                            <span class="fh-index-r" aria-hidden="true"></span>
                        </button>
                    </li>
                @endforeach
            </ol>
        @elseif ($style === 'deck')
            {{-- The other frames shown as what they actually are. A reader can
                 see there is more and what it looks like, which no row of dots
                 has ever managed to say — and which is why the picture needs no
                 caption under it. The name is on the button for a screen
                 reader; printing it as well put a column of cut-off words
                 beside a photograph that had already said it. --}}
            <div class="fh-deck" @mouseenter="hold()" @mouseleave="resume()">
                @foreach ($slides as $idx => $slide)
                    <button type="button" @click="go({{ $idx }})"
                            :class="{ on: i === {{ $idx }}, alt: tick % 2 === 1 }"
                            aria-label="Show {{ $labels[$idx] ?: 'frame '.($idx + 1) }}">
                        @if ($slide['image'] ?? null)
                            <img src="{{ $slide['image'] }}" alt="" loading="lazy" decoding="async">
                        @endif
                        <span class="fh-deck-r" aria-hidden="true"></span>
                    </button>
                @endforeach
            </div>
        @else
            {{-- The column names nothing, so it keeps the plain bars — inside
                 it, on the same baseline as the words. --}}
            <div class="fh-controls" @mouseenter="hold()" @mouseleave="resume()">
                @foreach ($slides as $idx => $slide)
                    <button type="button" :class="{ on: i === {{ $idx }}, done: i > {{ $idx }}, alt: tick % 2 === 1 }"
                            @click="go({{ $idx }})"
                            aria-label="Show frame {{ $idx + 1 }} of {{ $slides->count() }}"></button>
                @endforeach
            </div>
        @endif
    @endif

    {{-- The pointer resting here holds the slideshow; resting on the
         photograph does not. Pause-on-hover is the right courtesy for a
         carousel somebody might be reading, but this photograph fills the
         screen, so the pointer is over it nearly all the time — and the
         slideshow was therefore paused nearly all the time, which is what was
         reported as it not going to the next slide. --}}
    <div class="fh-body" @if ($many) @mouseenter="hold()" @mouseleave="resume()" @endif>
        <div class="fh-wrap">
            <div class="fh-words" @if ($many) :class="{ alt: tick % 2 === 1 }" @endif>
                @if ($has('kicker'))
                    <p class="fh-kicker" @if ($many) x-text="f[i].kicker" @endif>{{ $first['kicker'] ?? '' }}</p>
                @endif

                <{{ $heading }} class="fh-title" @if ($many) x-text="f[i].title" @endif>{{ $first['title'] ?? '' }}</{{ $heading }}>

                @if ($has('subtitle'))
                    <p class="fh-sub" @if ($many) x-text="f[i].subtitle" @endif>{{ $first['subtitle'] ?? '' }}</p>
                @endif

                @if (! empty($facts))
                    <p class="fh-facts">{!! implode('<span> · </span>', array_map('e', $facts)) !!}</p>
                @endif

                @if ($has('ctaLabel') || isset($actions))
                    <div class="fh-cta">
                        @if ($has('ctaLabel'))
                            <a class="fh-btn"
                               href="{{ $first['cta_url'] ?? url('/admissions') }}"
                               @if ($many) :href="f[i].ctaUrl || '{{ url('/admissions') }}'" x-show="f[i].ctaLabel" @endif>
                                <span @if ($many) x-text="f[i].ctaLabel" @endif>{{ $first['cta_label'] ?? '' }}</span>
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                            </a>
                        @endif
                        {{ $actions ?? '' }}
                    </div>
                @endif
            </div>

        </div>
    </div>
</section>
