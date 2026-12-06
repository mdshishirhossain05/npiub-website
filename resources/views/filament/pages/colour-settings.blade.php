@php
    use App\Support\ChromeScheme;

    $cards = array_merge(
        collect(ChromeScheme::SCHEMES)
            ->map(fn (array $scheme, string $key): array => [
                'key' => $key,
                'label' => $scheme['label'],
                'note' => $scheme['note'],
            ])
            ->values()
            ->all(),
        [[
            'key' => ChromeScheme::CUSTOM,
            'label' => 'A colour of your own',
            'note' => 'Any colour you like. It is checked before it is saved, so the lettering on it stays readable.',
        ]],
    );

    $live = ChromeScheme::current();
@endphp

<x-filament-panels::page>
    <style>
        .cs-grid { display: grid; gap: 1rem; grid-template-columns: repeat(auto-fit, minmax(230px, 1fr)); }
        .cs-card { position: relative; display: flex; flex-direction: column; text-align: left;
                   border: 1px solid rgb(228 228 231); border-radius: .75rem; overflow: hidden;
                   background: #fff; cursor: pointer; transition: box-shadow .15s, transform .15s;
                   padding: 0; width: 100%; }
        .cs-card:hover { transform: translateY(-2px); box-shadow: 0 12px 26px -18px rgba(0,0,0,.45); }
        .cs-card:focus-visible { outline: 2px solid rgb(59 130 246); outline-offset: 2px; }
        .cs-card[data-chosen="1"] { border-color: rgb(16 185 129); box-shadow: 0 0 0 2px rgb(16 185 129) inset; }
        .dark .cs-card { background: rgb(24 24 27); border-color: rgb(63 63 70); }

        /* The scheme drawn as what it produces: a strip, a masthead, a slice of
           page, a footer. Colours are inline because they are the point. */
        .cs-shot { display: block; }
        .cs-strip { height: 11px; display: flex; align-items: center; justify-content: flex-end;
                    padding-right: 8px; gap: 5px; }
        .cs-strip i { width: 13px; height: 2px; border-radius: 1px; display: block; opacity: .75; }
        .cs-mast { padding: 13px 12px 11px; }
        .cs-name { color: #fff; font-family: Georgia, 'Times New Roman', serif; font-size: 12.5px;
                   font-weight: 700; line-height: 1.15; letter-spacing: -.01em; }
        .cs-nav { display: flex; gap: 9px; margin-top: 9px; }
        .cs-nav i { display: block; height: 3px; border-radius: 2px; background: rgba(255,255,255,.55); }
        .cs-page { background: #f7faf6; padding: 11px 12px 13px; }
        .cs-eyebrow { display: flex; align-items: center; gap: 5px; }
        .cs-eyebrow i { width: 13px; height: 1.5px; display: block; }
        .cs-eyebrow span { font-size: 7.5px; font-weight: 800; letter-spacing: .13em;
                           text-transform: uppercase; color: #0d6b3c; }
        .cs-head { height: 7px; width: 62%; border-radius: 2px; background: #14201a; margin-top: 7px; }
        .cs-rule { height: 2.5px; width: 24px; border-radius: 2px; margin-top: 7px; }
        .cs-lines { margin-top: 8px; display: flex; flex-direction: column; gap: 4px; }
        .cs-lines i { display: block; height: 3px; border-radius: 2px; background: #cdd8cf; }
        .cs-foot { height: 17px; display: flex; align-items: center; padding-left: 12px; gap: 5px; }
        .cs-foot i { display: block; height: 2.5px; border-radius: 2px; }

        .cs-meta { padding: 11px 13px 13px; display: flex; flex-direction: column; gap: .3rem; flex: 1;
                   border-top: 1px solid rgb(240 240 243); }
        .dark .cs-meta { border-color: rgb(63 63 70); }
        .cs-title { display: flex; align-items: center; justify-content: space-between; gap: .5rem;
                    font-size: .85rem; font-weight: 600; color: rgb(24 24 27); }
        .dark .cs-title { color: rgb(244 244 245); }
        .cs-note { font-size: .74rem; line-height: 1.45; color: rgb(113 113 122); }
        .cs-tags { display: flex; flex-wrap: wrap; gap: .3rem; margin-top: .15rem; }
        .cs-tag { font-size: .62rem; font-weight: 600; letter-spacing: .04em; padding: 2px 6px;
                  border-radius: 999px; background: rgb(244 244 245); color: rgb(82 82 91); }
        .dark .cs-tag { background: rgb(39 39 42); color: rgb(161 161 170); }
        .cs-tag[data-live="1"] { background: rgb(209 250 229); color: rgb(6 95 70); }
        .cs-check { flex: none; width: 17px; height: 17px; border-radius: 999px; display: grid;
                    place-items: center; background: rgb(16 185 129); color: #fff; font-size: 10px;
                    line-height: 1; }

        .cs-bar { display: flex; align-items: center; gap: .75rem; flex-wrap: wrap;
                  margin-block: 1.5rem; }
        .cs-unsaved { font-size: .8rem; color: rgb(180 83 9); }
        .dark .cs-unsaved { color: rgb(253 186 116); }
        .cs-reset { font-size: .8rem; font-weight: 500; color: rgb(113 113 122);
                    text-decoration: underline; text-underline-offset: 3px; background: none;
                    border: 0; cursor: pointer; padding: 0; }
        .cs-reset:hover { color: rgb(63 63 70); }
        .dark .cs-reset { color: rgb(161 161 170); }

        /* A custom pair can be unreadable or upside down; the card says so
           rather than drawing it as if it were fine. */
        .cs-warn { display: flex; align-items: flex-start; gap: .4rem; font-size: .72rem;
                   line-height: 1.4; color: rgb(180 83 9); margin-top: .1rem; }
        .dark .cs-warn { color: rgb(253 186 116); }
        .cs-card[data-warn="1"] { border-color: rgb(217 119 6); box-shadow: 0 0 0 1px rgb(217 119 6) inset; }

        .cs-crest { display: flex; flex-wrap: wrap; gap: 1.1rem; }
        .cs-crest div { display: flex; align-items: center; gap: .45rem; font-size: .8rem; }
        .cs-crest b { width: 1rem; height: 1rem; border-radius: .25rem; display: block;
                      box-shadow: inset 0 0 0 1px rgba(0,0,0,.18); }
        .cs-crest code { font-size: .72rem; opacity: .7; }
    </style>

    <form wire:submit="save" class="fi-form space-y-6">

        <x-filament::section>
            <x-slot name="heading">Header and footer</x-slot>
            <x-slot name="description">
                The bar at the top of every page, the strip above it, the news ticker and the footer.
                The pages themselves keep their greens and golds.
            </x-slot>

            <div class="cs-grid">
                @foreach ($cards as $card)
                    @php($p = $this->previewFor($card['key']))
                    <button type="button"
                            class="cs-card"
                            data-chosen="{{ $this->scheme === $card['key'] ? '1' : '0' }}"
                            data-warn="{{ ($p['readable'] && $p['ordered']) ? '0' : '1' }}"
                            aria-pressed="{{ $this->scheme === $card['key'] ? 'true' : 'false' }}"
                            wire:click="choose('{{ $card['key'] }}')">

                        <span class="cs-shot">
                            <span class="cs-strip" style="background:{{ $p['deep'] }}">
                                <i style="background:{{ $p['soft'] }}"></i>
                                <i style="background:{{ $p['soft'] }}"></i>
                            </span>
                            <span class="cs-mast" style="background:{{ $p['chrome'] }};display:block">
                                <span class="cs-name">NPI University of Bangladesh</span>
                                <span class="cs-nav">
                                    <i style="width:26px"></i><i style="width:34px"></i>
                                    <i style="width:22px"></i><i style="width:30px"></i>
                                </span>
                            </span>
                            <span class="cs-page" style="display:block">
                                <span class="cs-eyebrow">
                                    <i style="background:#0d6b3c"></i><span>About NPIUB</span>
                                </span>
                                <span class="cs-head" style="display:block"></span>
                                <span class="cs-rule" style="display:block;background:{{ $p['accent'] }}"></span>
                                <span class="cs-lines">
                                    <i style="width:92%"></i><i style="width:78%"></i>
                                </span>
                            </span>
                            <span class="cs-foot" style="background:{{ $p['deep'] }}">
                                <i style="width:30px;background:{{ $p['soft'] }}"></i>
                                <i style="width:20px;background:{{ $p['soft'] }}"></i>
                                <i style="width:26px;background:{{ $p['soft'] }}"></i>
                            </span>
                        </span>

                        <span class="cs-meta">
                            <span class="cs-title">
                                {{ $card['label'] }}
                                @if ($this->scheme === $card['key'])
                                    <span class="cs-check" aria-hidden="true">&check;</span>
                                @endif
                            </span>
                            <span class="cs-note">{{ $card['note'] }}</span>
                            <span class="cs-tags">
                                @if ($live === $card['key'])
                                    <span class="cs-tag" data-live="1">On the site now</span>
                                @endif
                                <span class="cs-tag">{{ $p['chrome'] }}</span>
                                <span class="cs-tag">White {{ number_format($p['contrast'], 1) }}:1</span>
                            </span>

                            @if (! $p['readable'])
                                <span class="cs-warn">
                                    <span aria-hidden="true">&#9888;</span>
                                    <span>The lettering would not be readable on this. Saving will
                                        refuse it.</span>
                                </span>
                            @elseif (! $p['ordered'])
                                <span class="cs-warn">
                                    <span aria-hidden="true">&#9888;</span>
                                    <span>The strip and footer are lighter than the masthead, so the
                                        bands would sit pale around a dark header.</span>
                                </span>
                            @endif
                        </span>
                    </button>
                @endforeach
            </div>
        </x-filament::section>

        {{ $this->form }}

        <div class="cs-bar">
            <x-filament::button type="submit" size="lg">
                Save changes
            </x-filament::button>

            <button type="button" class="cs-reset" wire:click="resetToDefault">
                Back to the shipped look
            </button>

            @if ($this->isUnsaved())
                <span class="cs-unsaved">Not saved yet — the site is still showing
                    “{{ ChromeScheme::SCHEMES[$live]['label'] ?? 'your own colour' }}”.</span>
            @endif
        </div>

        <x-filament::section collapsible collapsed>
            <x-slot name="heading">What the crest is actually made of</x-slot>
            <x-slot name="description">Sampled from the crest image itself.</x-slot>

            <div class="cs-crest">
                @foreach (ChromeScheme::CREST as $name => $hex)
                    <div>
                        <b style="background:{{ $hex }}"></b>
                        <strong style="text-transform:capitalize">{{ $name }}</strong>
                        <code>{{ $hex }}</code>
                    </div>
                @endforeach
            </div>

            <p class="cs-note" style="margin-top:.7rem;max-width:62ch">
                The schemes above are these colours darkened to the depth a header band needs — a
                heraldic colour is drawn to be read at the size of a badge, not across the top of a
                page. The red is the largest area in the crest and the one the site makes least use
                of.
            </p>
        </x-filament::section>
    </form>
</x-filament-panels::page>
