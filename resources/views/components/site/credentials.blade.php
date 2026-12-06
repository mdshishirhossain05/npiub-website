{{--
    The university's standing, set as an engraved plate.

    "Govt. Approved & UGC Recognized" already ran along the top bar, in the
    smallest type on the page, between the shop-opening-hours furniture. That is
    where a phone number goes, not where a university says what it is. Put the
    same words in a statistics plinth and they become a number among numbers,
    which is worse: recognition is not a quantity.

    So it is set the way a plate on a wall is set — a rule, an inlaid strip of
    gold, and the claim in the serif face with its authority named underneath.
    Every word is editable, because the exact wording belongs to whoever holds
    the letters it is quoting.
--}}
@php
    $setting = fn (string $key, string $default) => trim((string) \App\Models\SiteSetting::get('home', $key, $default));

    $show = filter_var(\App\Models\SiteSetting::get('home', 'creds_show', '1'), FILTER_VALIDATE_BOOLEAN);

    $safeIcons = \App\Support\IconChoices::names();

    $items = collect([
        [
            'icon' => 'shield-check',
            'title' => $setting('creds_1_title', 'UGC & Govt. Approved'),
            'note' => $setting('creds_1_note', 'Approved by the Government of the People’s Republic of Bangladesh and recognized by the University Grants Commission.'),
        ],
        [
            'icon' => 'academic-cap',
            'title' => $setting('creds_2_title', ''),
            'note' => $setting('creds_2_note', ''),
        ],
    ])->filter(fn ($i) => filled($i['title']))->values();

    $label = $setting('creds_label', 'The Standing of the University');
@endphp

@if ($show && $items->isNotEmpty())
    <div class="creds" data-reveal>
        @if (filled($label))
            <span class="creds-label">{{ $label }}</span>
        @endif

        <div class="creds-row" style="--creds-cols: {{ $items->count() }}">
            @foreach ($items as $item)
                <div class="creds-item">
                    @if (in_array($item['icon'], $safeIcons, true))
                        <x-dynamic-component :component="'heroicon-o-'.$item['icon']" class="creds-ico" aria-hidden="true" />
                    @endif
                    <p class="creds-title">{{ $item['title'] }}</p>
                    @if (filled($item['note']))
                        <p class="creds-note">{{ $item['note'] }}</p>
                    @endif
                </div>
            @endforeach
        </div>
    </div>
@endif
