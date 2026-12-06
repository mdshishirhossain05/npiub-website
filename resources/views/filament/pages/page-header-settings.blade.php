@php
    use App\Support\Masthead;
@endphp

<x-filament-panels::page>
    <style>
        .hs-grid { display: grid; gap: 1rem; grid-template-columns: repeat(auto-fit, minmax(255px, 1fr)); }
        .hs-card { position: relative; display: flex; flex-direction: column; text-align: left; width: 100%;
                   border: 1px solid rgb(228 228 231); border-radius: .75rem; overflow: hidden;
                   background: #fff; cursor: pointer; padding: 0;
                   transition: box-shadow .15s, transform .15s; }
        .hs-card:hover { transform: translateY(-2px); box-shadow: 0 12px 26px -18px rgba(0,0,0,.45); }
        .hs-card:focus-visible { outline: 2px solid rgb(59 130 246); outline-offset: 2px; }
        .hs-card[data-chosen="1"] { border-color: rgb(16 185 129); box-shadow: 0 0 0 2px rgb(16 185 129) inset; }
        .dark .hs-card { background: rgb(24 24 27); border-color: rgb(63 63 70); }

        /* Each hero drawn at about a tenth of its size. The grey field is the
           photograph; the bars are the small line above, the headline, the
           facts and the button. */
        /* A stand-in for an uploaded photograph: enough shape to read as one
           without shipping a picture of somebody's campus into the admin. */
        .hs-shot { position: relative; display: block; height: 158px; overflow: hidden;
                   background: linear-gradient(168deg,#8a99a3 0%,#5b6b74 48%,#33424b 100%); }
        .hs-scrim { position: absolute; inset: 0;
                    background: linear-gradient(to top, rgba(4,8,6,.94) 0%, rgba(4,8,6,.74) 22%,
                                rgba(4,8,6,.3) 46%, transparent 66%); }
        .hs-words { position: absolute; left: 12px; right: 12px; bottom: 12px;
                    display: flex; flex-direction: column; gap: 5px; }
        .hs-kicker { display: block; width: 40px; height: 3px; border-radius: 2px; background: #e2c368; }
        .hs-line { display: block; height: 9px; border-radius: 2px; background: #fff; }
        .hs-thin { display: block; height: 3px; border-radius: 2px; background: rgba(255,255,255,.55); }
        .hs-btn { display: block; width: 46px; height: 11px; background: #14874d; margin-top: 3px; }

        /* The list down the side of the first arrangement. */
        .hs-list { position: absolute; right: 12px; bottom: 12px; width: 76px;
                   display: flex; flex-direction: column; gap: 6px; }
        .hs-row { display: flex; flex-direction: column; gap: 3px;
                  border-top: 1px solid rgba(255,255,255,.28); padding-top: 4px; }
        .hs-row[data-on="1"] { border-top-color: #c9a227; }
        .hs-row span { display: block; height: 3px; border-radius: 2px; background: rgba(255,255,255,.45); }
        .hs-row[data-on="1"] span { background: #fff; }
        .hs-row i { display: block; height: 2px; background: rgba(255,255,255,.16); }
        .hs-row[data-on="1"] i { background: #e2c368; width: 62%; }

        /* The column floor to ceiling of the second. */
        .hs-column { position: absolute; left: 0; top: 0; bottom: 0; width: 40%; background: #03351d;
                     border-right: 3px solid #c9a227; padding: 0 11px;
                     display: flex; flex-direction: column; gap: 5px; justify-content: center; }

        /* The deck of pictures of the third. */
        .hs-deck { position: absolute; right: 12px; bottom: 12px; display: flex; gap: 5px; }
        .hs-deck > span { display: flex; flex-direction: column; gap: 3px; width: 26px; }
        .hs-deck em { display: block; height: 18px; background: rgba(255,255,255,.34); }
        .hs-deck > span[data-on="1"] em { background: rgba(255,255,255,.82); }
        .hs-deck b { display: block; height: 2px; background: rgba(255,255,255,.28); }
        .hs-deck > span[data-on="1"] b { background: #e2c368; }

        .hs-meta { padding: 12px 13px 13px; display: flex; flex-direction: column; gap: .3rem; flex: 1;
                   border-top: 1px solid rgb(240 240 243); }
        .dark .hs-meta { border-color: rgb(63 63 70); }
        .hs-title-row { display: flex; align-items: center; justify-content: space-between; gap: .5rem;
                        font-size: .86rem; font-weight: 600; color: rgb(24 24 27); }
        .dark .hs-title-row { color: rgb(244 244 245); }
        .hs-note { font-size: .74rem; line-height: 1.5; color: rgb(113 113 122); }
        .hs-tags { display: flex; flex-wrap: wrap; gap: .3rem; margin-top: .2rem; }
        .hs-tag { font-size: .62rem; font-weight: 600; letter-spacing: .04em; padding: 2px 7px;
                  border-radius: 999px; background: rgb(244 244 245); color: rgb(82 82 91); }
        .dark .hs-tag { background: rgb(39 39 42); color: rgb(161 161 170); }
        .hs-tag[data-live="1"] { background: rgb(209 250 229); color: rgb(6 95 70); }
        .hs-check { flex: none; width: 17px; height: 17px; border-radius: 999px; display: grid;
                    place-items: center; background: rgb(16 185 129); color: #fff; font-size: 10px; line-height: 1; }

        .hs-bar { display: flex; align-items: center; gap: .75rem; flex-wrap: wrap; margin-block: 1.5rem; }
        .hs-unsaved { font-size: .8rem; color: rgb(180 83 9); }
        .dark .hs-unsaved { color: rgb(253 186 116); }
        .hs-reset { font-size: .8rem; font-weight: 500; color: rgb(113 113 122); text-decoration: underline;
                    text-underline-offset: 3px; background: none; border: 0; cursor: pointer; padding: 0; }
        .hs-reset:hover { color: rgb(63 63 70); }
        .dark .hs-reset { color: rgb(161 161 170); }
    </style>

    <form wire:submit="save" class="fi-form space-y-6">

        {{-- Each surface chooses for itself: the home page carries a slider,
             a department page one photograph. --}}
        @foreach (Masthead::SURFACES as $surface => $meta)
        <x-filament::section>
            <x-slot name="heading">{{ $meta['label'] }}</x-slot>
            <x-slot name="description">{{ $meta['note'] }}</x-slot>

            <div class="hs-grid">
                @foreach (Masthead::STYLES as $key => $style)
                    <button type="button"
                            class="hs-card"
                            data-chosen="{{ ($this->styles[$surface] ?? '') === $key ? '1' : '0' }}"
                            aria-pressed="{{ ($this->styles[$surface] ?? '') === $key ? 'true' : 'false' }}"
                            wire:click="choose('{{ $surface }}', '{{ $key }}')">

                        <span class="hs-shot">
                            @if ($key === 'index')
                                {{-- Words at the foot, and every frame named
                                     down the side. --}}
                                <span class="hs-scrim"></span>
                                <span class="hs-words" style="right:40%">
                                    <span class="hs-kicker"></span>
                                    <span class="hs-line" style="width:88%"></span>
                                    <span class="hs-line" style="width:52%"></span>
                                    <span class="hs-thin" style="width:74%"></span>
                                    <span class="hs-btn"></span>
                                </span>
                                <span class="hs-list">
                                    <span class="hs-row" data-on="1"><span style="width:82%"></span><i></i></span>
                                    <span class="hs-row"><span style="width:62%"></span><i></i></span>
                                    <span class="hs-row"><span style="width:72%"></span><i></i></span>
                                </span>

                            @elseif ($key === 'curtain')
                                {{-- No shade anywhere: the picture keeps its
                                     full height beside the column. --}}
                                <span class="hs-column">
                                    <span class="hs-kicker"></span>
                                    <span class="hs-line" style="width:88%"></span>
                                    <span class="hs-line" style="width:58%"></span>
                                    <span class="hs-thin" style="width:76%"></span>
                                    <span class="hs-btn"></span>
                                </span>

                            @else
                                {{-- Very few words, and the other frames shown
                                     as what they are. --}}
                                <span class="hs-scrim"></span>
                                <span class="hs-words" style="right:46%">
                                    <span class="hs-line" style="width:86%"></span>
                                    <span class="hs-line" style="width:50%"></span>
                                    <span class="hs-btn"></span>
                                </span>
                                <span class="hs-deck">
                                    <span data-on="1"><em></em><b></b></span>
                                    <span><em></em><b></b></span>
                                    <span><em></em><b></b></span>
                                </span>
                            @endif
                        </span>

                        <span class="hs-meta">
                            <span class="hs-title-row">
                                {{ $style['label'] }}
                                @if (($this->styles[$surface] ?? '') === $key)
                                    <span class="hs-check" aria-hidden="true">&check;</span>
                                @endif
                            </span>
                            <span class="hs-note">{{ $style['note'] }}</span>
                            <span class="hs-tags">
                                @if ($this->live($surface) === $key)
                                    <span class="hs-tag" data-live="1">On the site now</span>
                                @endif
                                <span class="hs-tag">Covers: {{ $style['covers'] }}</span>
                            </span>
                        </span>
                    </button>
                @endforeach
            </div>
        </x-filament::section>
        @endforeach

        <div class="hs-bar">
            <x-filament::button type="submit" size="lg">Save changes</x-filament::button>

            <button type="button" class="hs-reset" wire:click="resetToDefault">
                Back to the shipped look
            </button>

            @if ($this->isUnsaved())
                <span class="hs-unsaved">Not saved yet — the site is still showing
                    @foreach (Masthead::SURFACES as $s => $m)“{{ Masthead::STYLES[$this->live($s)]['label'] }}” on {{ \Illuminate\Support\Str::lcfirst($m['label']) }}@if (! $loop->last), @endif @endforeach.</span>
            @endif
        </div>

        <x-filament::section collapsible collapsed>
            <x-slot name="heading">Things worth knowing before you choose</x-slot>

            <p class="hs-note" style="max-width:68ch">
                <strong>Why two of them carry a shade.</strong> This is physics rather than taste:
                white lettering laid over a photograph cannot be guaranteed readable, because the
                photograph changes and the letters do not. Accessibility rules ask for a measurable
                contrast and a photograph offers no such promise. So either the words sit on a
                surface of their own — which is what the column does — or there is a shade, and the
                contrast is measured against the shade rather than against the picture. The shade is
                only over the lower part; the top of every photograph is untouched.
            </p>
            <p class="hs-note" style="max-width:68ch;margin-top:.7rem">
                <strong>Upload wide photographs, and expect them to be trimmed.</strong> A picture
                that fills the screen is trimmed to fit at every window size — a 16:9 photograph in
                a laptop-height frame loses roughly 120 pixels top and bottom, and a phone trims far
                more. Nothing avoids that except making the banner taller than the screen, which
                pushes the button out of sight. What you control is <em>which</em> end goes: each
                slide and each department asks which part of the photograph matters — the top for a
                building, the bottom for a group — and that end is never the part that gets cut.
                <em>Column beside</em> is the one arrangement that never trims top or bottom at all,
                because the picture keeps the full height of the banner.
            </p>
            <p class="hs-note" style="max-width:68ch;margin-top:.7rem">
                <strong>The slideshow can be stopped.</strong> It moves on its own about every seven
                seconds, but it stops while the pointer is over it, clicking any frame takes you
                straight there and restarts the clock, and for anybody whose computer is set to
                reduce motion it does not start at all — neither the slideshow, nor the slow drift
                on the picture, nor the words rising as a frame changes. That is the one complaint
                usability research consistently makes about rotating banners, and it is answered
                rather than ignored.
            </p>
            <p class="hs-note" style="max-width:68ch;margin-top:.7rem">
                <strong>Give each slide a short name.</strong> <em>Named index</em> and
                <em>Deck of frames</em> list every slide beside the picture, and they list it by the
                “Short name” on the slide — two or three words, like “Admissions 2026”. Leave it
                empty and the opening of the headline is used instead, which reads as a sentence cut
                off halfway.
            </p>
            <p class="hs-note" style="max-width:68ch;margin-top:.7rem">
                <strong>A department with no photograph.</strong> It opens on a field of its own
                colour with the university crest across it. Nothing looks broken and nothing waits
                for an upload — but a real photograph is still the single biggest improvement
                available to any department page.
            </p>
        </x-filament::section>
    </form>
</x-filament-panels::page>
