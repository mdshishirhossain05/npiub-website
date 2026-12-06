<x-layouts.app :title="$department->name.' — '.config('app.name')" :description="$department->seoDescription()">
    @php
        $accent = $department->accent();
        $hero = \App\Support\Picture::from($department, 'hero', 'hero');
        $safeIcons = \App\Support\IconChoices::names();
        $deptIcon = in_array($department->icon, $safeIcons, true) ? $department->icon : null;
        $dean = $dean ?? null;

        // The hero states what the department does at the very top. Printing
        // the same sentence again as the lead of "About the Department" a
        // screen later is the repetition the section navigation was cured of.
        $mastheadTookSummary = filled($department->summary);

        // The facts the masthead states instead of a slogan. Every one of them
        // is already in the database; none of it was being shown at the top of
        // the page, where it does the most work.
        $ledger = \App\Support\Masthead::ledger([
            $department->established_year ? 'Established '.$department->established_year : null,
            \App\Support\Masthead::count($programs->count(), 'Programme', 'Programmes'),
            $department->head?->name ? 'Head: '.$department->head->name : null,
        ]);
    @endphp

    <div class="dept" style="--accent: {{ $accent }};">
        <x-hero
            surface="department"
            :slides="[[
                'image' => $hero ?: null,
                'srcset' => \App\Support\Picture::srcset($department, 'hero', \App\Models\Department::HERO_WIDTHS),
                'alt' => $department->name,
                'focal' => \App\Support\Masthead::focus($department->hero_focal),
                'kicker' => $department->faculty?->name ?: 'Academics',
                'title' => $department->name,
                'subtitle' => $department->summary ?: $department->tagline,
            ]]"
            :facts="$ledger">
            <x-slot:actions>
                <a class="fh-link" href="#programmes">Programmes offered
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                </a>
            </x-slot:actions>
        </x-hero>

        {{-- ===== ABOUT (minimal academic) ===== --}}
        @if (filled($department->overview) || filled($department->summary) || ! empty($stats))
            <section class="dband" data-reveal>
                <div class="dband-in">
                    <div class="dabout2">
                        <span class="dabout2-label">About the Department</span>
                        @if (filled($department->summary) && ! $mastheadTookSummary)
                            <p class="dabout2-lead">{{ $department->summary }}</p>
                        @endif
                        @if (filled($department->overview))
                            <div class="dabout2-body prose prose-academic max-w-none">{!! $department->overview !!}</div>
                        @endif
                    </div>
                    @if (! empty($stats))
                        <dl class="dabout2-facts">
                            @foreach (array_slice($stats, 0, 4) as $stat)
                                <div class="dabout2-fact">
                                    <dt class="dabout2-fact-n">@if (($stat['count'] ?? true) && is_numeric($stat['value'])){{ number_format((int) $stat['value']) }}@else{{ $stat['value'] }}@endif@if (! empty($stat['suffix'])){{ $stat['suffix'] }}@endif</dt>
                                    <dd class="dabout2-fact-l">{{ $stat['label'] }}</dd>
                                </div>
                            @endforeach
                        </dl>
                    @endif
                </div>
            </section>
        @endif

        {{-- ===== MESSAGE FROM THE DEAN ===== --}}
        @if ($department->show_dean_message && $dean && filled($department->faculty?->dean_message))
            <section class="dband dband--tint" data-reveal>
                <div class="dband-in">
                    <x-dept.head kicker="Leadership" title="Message from the Dean" />
                    @php $dp = $dean->getFirstMediaUrl('photo'); @endphp
                    <div class="dept-msg dept-msg-tight">
                        <div class="dept-msg-photo">
                            <div class="dept-msg-photo-in">
                                <span class="dept-msg-ini">{{ \App\Support\Initials::of($dean->name) }}</span>
                                @if ($dp)<img src="{{ $dp }}" alt="{{ $dean->name }}" onerror="this.remove()">@endif
                            </div>
                        </div>
                        <div class="dept-msg-body">
                            <span class="dept-msg-mark" aria-hidden="true">&ldquo;</span>
                            <div class="prose prose-academic max-w-none">{!! $department->faculty->dean_message !!}</div>
                            <div class="dept-msg-sign">
                                <span class="dept-msg-name">{{ $dean->name }}</span>
                                <span class="dept-msg-role">Dean, {{ $department->faculty->name }}</span>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        @endif

        {{-- ===== MESSAGE FROM THE HEAD ===== --}}
        @if ($department->head && filled($department->head_message))
            <section class="dband" data-reveal>
                <div class="dband-in">
                    <x-dept.head kicker="Leadership" title="Message from the Head" />
                    @php $hp = $department->head->getFirstMediaUrl('photo'); @endphp
                    <div class="dept-msg dept-msg-alt dept-msg-tight">
                        <div class="dept-msg-photo">
                            <div class="dept-msg-photo-in">
                                <span class="dept-msg-ini">{{ \App\Support\Initials::of($department->head->name) }}</span>
                                @if ($hp)<img src="{{ $hp }}" alt="{{ $department->head->name }}" onerror="this.remove()">@endif
                            </div>
                        </div>
                        <div class="dept-msg-body">
                            <span class="dept-msg-mark" aria-hidden="true">&ldquo;</span>
                            <div class="prose prose-academic max-w-none">{!! $department->head_message !!}</div>
                            <div class="dept-msg-sign">
                                <span class="dept-msg-name">{{ $department->head->name }}</span>
                                <span class="dept-msg-role">{{ $department->head->designation ?: $department->head->position }}</span>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        @endif

        {{-- ===== PROGRAMMES ===== --}}
        @if ($programs->isNotEmpty())
            <section class="dband" id="programmes" data-reveal>
                <div class="dband-in">
                    <x-dept.head kicker="Study Here" title="Programmes Offered" />
                    <div class="dcat mt-9">
                        @foreach ($programs as $i => $program)
                            @php
                                $years = $program->duration_years ? rtrim(rtrim((string) $program->duration_years, '0'), '.') : null;
                                $meta = array_values(array_filter([
                                    $program->levelLabel(),
                                    $years ? $years.' '.\Illuminate\Support\Str::plural('Year', (float) $years) : ($program->duration ?: null),
                                    $program->credit_hours ? $program->credit_hours.' Credits' : null,
                                    $program->seats ? $program->seats.' Seats' : null,
                                ]));
                            @endphp
                            <a class="dcat-row" href="{{ url('/programmes/'.$program->slug) }}">
                                <span class="dcat-num">{{ sprintf('%02d', $i + 1) }}</span>
                                <div class="dcat-main">
                                    <div class="dcat-eyebrow">
                                        <span class="dcat-degree">{{ $program->degree ?: $program->levelLabel().' Programme' }}</span>
                                        @if ($program->is_admission_open)<span class="dcat-open">Admission open</span>@endif
                                    </div>
                                    <h3 class="dcat-name">{{ $program->name }}</h3>
                                    @if (! empty($meta))<div class="dcat-meta">{{ implode(' · ', $meta) }}</div>@endif
                                </div>
                                <span class="dcat-arrow"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12h14M13 6l6 6-6 6"/></svg></span>
                            </a>
                        @endforeach
                    </div>
                </div>
            </section>
        @endif

        {{-- ===== FACULTY MEMBERS ===== --}}
        @if ($faculty->isNotEmpty() || $leaders->isNotEmpty())
            @php $initials = fn ($name) => \App\Support\Initials::of($name); @endphp
            <section class="dband" data-reveal>
                <div class="dband-in">
                    <x-dept.head kicker="Meet the Team" title="Faculty Members" :more="url('/faculty')" moreLabel="All faculty" />

                    {{-- The dean stands above the grid alone, on their own
                         line, because they are not four-of-fourteen.

                         And in a card, not floating. Loose on the page — a
                         circle, a line of small caps, a name — the dean read
                         as less considered than the lecturers below, every one
                         of whom sits in a bordered card with a button. The
                         plainest element on the page was the most senior
                         person on it. --}}
                    @if ($leaders->isNotEmpty())
                        <div @class(['dlead', 'dlead-only' => $faculty->isEmpty()])>
                            @foreach ($leaders as $lead)
                                @php $lp = \App\Support\Picture::from($lead['person'], 'photo', 'thumb'); @endphp
                                <article class="dlead-card">
                                    <a class="dlead-photo" href="{{ route('faculties.show', $lead['person']->slug) }}" aria-label="{{ $lead['person']->name }}">
                                        <span class="dlead-ini">{{ $initials($lead['person']->name) }}</span>
                                        @if ($lp)<img loading="lazy" decoding="async" src="{{ $lp }}" alt="{{ $lead['person']->name }}" onerror="this.remove()">@endif
                                    </a>
                                    <p class="dlead-role">
                                        <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2.6l2.6 5.3 5.8.8-4.2 4.1 1 5.8-5.2-2.7-5.2 2.7 1-5.8L3.6 8.7l5.8-.8z"/></svg>
                                        {{ $lead['role'] }}
                                    </p>
                                    <a class="dlead-name" href="{{ route('faculties.show', $lead['person']->slug) }}">{{ $lead['person']->name }}</a>
                                    @if ($lead['person']->designation)<p class="dlead-desig">{{ $lead['person']->designation }}</p>@endif
                                    @if ($lead['person']->home_quote)
                                        <p class="dlead-quote">{{ $lead['person']->home_quote }}</p>
                                    @endif
                                    <div class="dlead-foot">
                                        @if ($lead['person']->email)<a href="mailto:{{ $lead['person']->email }}" aria-label="Email {{ $lead['person']->name }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg></a>@endif
                                        @if ($lead['person']->contact)<a href="tel:{{ preg_replace('/\s+/', '', $lead['person']->contact) }}" aria-label="Call {{ $lead['person']->name }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M4 5c0-1 1-2 2-2h2l2 5-2 1a11 11 0 0 0 5 5l1-2 5 2v2c0 1-1 2-2 2A16 16 0 0 1 4 5z"/></svg></a>@endif
                                        <a class="dlead-btn" href="{{ route('faculties.show', $lead['person']->slug) }}">View Profile</a>
                                    </div>
                                </article>
                            @endforeach
                        </div>
                    @endif

                    {{-- A department can have a dean and a head and nobody
                         else listed yet, and an empty grid is a row of nothing
                         rather than nothing at all. --}}
                    @if ($faculty->isNotEmpty())
                    @php $facVisible = 4; @endphp
                    <div x-data="{ open: false }">
                        <div class="mt-8 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                            @foreach ($faculty as $i => $member)
                                @php $mp = \App\Support\Picture::from($member, 'photo', 'thumb'); @endphp
                                <article @class(['dfac', 'is-head' => $head && $member->id === $head->id]) @if ($i >= $facVisible) x-show="open" x-cloak x-transition.opacity @endif>
                                    {{-- The head is one of the department, not
                                         above it — so they are in the grid,
                                         first, and the badge is what says
                                         which of them is in charge. --}}
                                    @if ($head && $member->id === $head->id)
                                        <span class="dfac-head">Head of Department</span>
                                    @endif
                                    <a class="dfac-photo" href="{{ route('faculties.show', $member->slug) }}" aria-label="{{ $member->name }}">
                                        <span class="dfac-ini">{{ $initials($member->name) }}</span>
                                        @if ($mp)<img loading="lazy" decoding="async" src="{{ $mp }}" alt="{{ $member->name }}" onerror="this.remove()">@endif
                                    </a>
                                    <a href="{{ route('faculties.show', $member->slug) }}" class="dfac-name">{{ $member->name }}</a>
                                    <div class="dfac-desig">{{ $member->designation ?: $member->position }}</div>
                                    @if ($member->specialization)<p class="dfac-spec">{{ $member->specialization }}</p>@endif
                                    <div class="dfac-contact">
                                        @if ($member->email)<a href="mailto:{{ $member->email }}" title="Email" aria-label="Email {{ $member->name }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg></a>@endif
                                        @if ($member->contact)<a href="tel:{{ preg_replace('/\s+/', '', $member->contact) }}" title="Call" aria-label="Call {{ $member->name }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M4 5c0-1 1-2 2-2h2l2 5-2 1a11 11 0 0 0 5 5l1-2 5 2v2c0 1-1 2-2 2A16 16 0 0 1 4 5z"/></svg></a>@endif
                                        @if ($member->linkedin)<a href="{{ $member->linkedin }}" target="_blank" rel="noopener" title="LinkedIn" aria-label="{{ $member->name }} on LinkedIn"><svg viewBox="0 0 24 24" fill="currentColor"><path d="M4.98 3.5A2.5 2.5 0 1 1 5 8.5a2.5 2.5 0 0 1 0-5zM3 9h4v12H3zM9 9h3.8v1.7h.05c.53-1 1.83-2.05 3.77-2.05 4.03 0 4.78 2.65 4.78 6.1V21H17.6v-5.4c0-1.3 0-2.96-1.8-2.96-1.8 0-2.08 1.4-2.08 2.86V21H9z"/></svg></a>@endif
                                    </div>
                                    <a class="dfac-btn" href="{{ route('faculties.show', $member->slug) }}">View Profile</a>
                                </article>
                            @endforeach
                        </div>
                        @if ($faculty->count() > $facVisible)
                            <div class="mt-9 text-center">
                                <button type="button" class="dept-showmore" @click="open = !open">
                                    <span x-show="!open">Show all {{ $faculty->count() }} faculty</span>
                                    <span x-show="open" x-cloak>Show fewer</span>
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" :class="{ 'rotate-180': open }" style="transition:transform .2s"><path d="M6 9l6 6 6-6"/></svg>
                                </button>
                            </div>
                        @endif
                    </div>
                    @endif
                </div>
            </section>
        @endif

        {{-- ===== OFFICERS & STAFF ===== --}}
        @if ($officers->isNotEmpty())
            @php $initials = fn ($name) => \App\Support\Initials::of($name); @endphp
            <section class="dband dband--tint" data-reveal>
                <div class="dband-in">
                    <x-dept.head kicker="Our People" title="Officers & Staff" />
                    <div class="dstaff mt-9">
                        @foreach ($officers as $i => $officer)
                            @php
                                $place = collect([$officer->office_type, $officer->office_room])->filter();
                                $tel = $officer->contact ? preg_replace('/[^0-9+]/', '', $officer->contact) : null;
                                $op = \App\Support\Picture::from($officer, 'photo', 'thumb');
                                $oini = \App\Support\Initials::of($officer->name);
                            @endphp
                            <div class="dstaff-row">
                                <a class="dstaff-cover" href="{{ $officer->profileUrl() }}" aria-label="View profile of {{ $officer->name }}"></a>
                                <span class="dstaff-num" aria-hidden="true">{{ sprintf('%02d', $i + 1) }}</span>
                                <span class="dstaff-photo">
                                    <span class="dstaff-ini">{{ $oini }}</span>
                                    @if ($op)<img loading="lazy" decoding="async" src="{{ $op }}" alt="{{ $officer->name }}" onerror="this.remove()">@endif
                                </span>
                                <div class="dstaff-main">
                                    @if (filled($officer->designation) || filled($officer->position))
                                        <span class="dstaff-eyebrow">{{ $officer->designation ?: $officer->position }}</span>
                                    @endif
                                    <h3 class="dstaff-name">{{ $officer->name }}</h3>
                                    @if ($place->isNotEmpty())<div class="dstaff-meta">{{ $place->implode(' · ') }}</div>@endif
                                    @if ($officer->email || $officer->contact)
                                        <div class="dstaff-contact">
                                            @if ($officer->email)<a class="dstaff-c" href="mailto:{{ $officer->email }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg><span>{{ $officer->email }}</span></a>@endif
                                            @if ($officer->contact)<a class="dstaff-c" href="tel:{{ $tel }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="M4 5c0-1 1-2 2-2h2l2 5-2 1a11 11 0 0 0 5 5l1-2 5 2v2c0 1-1 2-2 2A16 16 0 0 1 4 5z"/></svg><span>{{ $officer->contact }}</span></a>@endif
                                        </div>
                                    @endif
                                </div>
                                <span class="dstaff-arrow" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12h14M13 6l6 6-6 6"/></svg></span>
                            </div>
                        @endforeach
                    </div>
                </div>
            </section>
        @endif

        {{-- ===== FACILITIES / LABS ===== --}}
        @if (! empty($department->facilities))
            <section class="dband" data-reveal>
                <div class="dband-in">
                    <x-dept.head kicker="On Campus" title="Facilities & Labs" />
                    <div class="dfacil-grid mt-8">
                        @foreach ($department->facilities as $i => $f)
                            <div class="dfacil">
                                <span class="dfacil-num" aria-hidden="true">{{ sprintf('%02d', $i + 1) }}</span>
                                <span class="dfacil-ico" aria-hidden="true">
                                    @if ($deptIcon)<x-dynamic-component :component="'heroicon-o-'.$deptIcon" class="h-6 w-6" />@else<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M3 21h18M5 21V7l7-4 7 4v14M9 9h.01M9 13h.01M9 17h.01M15 9h.01M15 13h.01M15 17h.01"/></svg>@endif
                                </span>
                                <div class="dfacil-body">
                                    <h3 class="dfacil-title">{{ $f['title'] ?? '' }}</h3>
                                    @if (! empty($f['description']))<div class="dfacil-desc"><x-ui.rich-text :value="$f['description']" /></div>@endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </section>
        @endif

        {{-- ===== GALLERY (cinematic stage + filmstrip + lightbox) ===== --}}
        @php
            $gal = collect();
            foreach ($galleryImages as $img) {
                $large = \App\Support\Picture::from($img, 'image', 'large');
                if (! $large) {
                    continue;
                }
                $gal->push([
                    'large' => $large,
                    'thumb' => \App\Support\Picture::from($img, 'image', 'thumb') ?: $large,
                    'full' => $img->getFirstMediaUrl('image') ?: $large,
                    'cap' => $img->caption ?: $img->title ?: 'Campus life',
                ]);
            }
        @endphp
        @if ($gal->isNotEmpty())
            <section class="dband dband--tint" data-reveal>
                <div class="dband-in">
                    <div class="dgal2" data-gallery>
                        <div class="dhead dhead-has-more">
                            <div class="dhead-main">
                                <span class="dhead-kicker">Campus Life</span>
                                <h2 class="dhead-title">Gallery</h2>
                            </div>
                            <div class="dept-caro-nav">
                                <a class="dept-more" href="{{ url('/galleries') }}">View all</a>
                            </div>
                        </div>

                        <div class="dcov mt-8" data-cov>
                            <button type="button" class="dcov-arrow dcov-prev" data-gal-prev aria-label="Previous photo"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M15 6l-6 6 6 6"/></svg></button>
                            <div class="dcov-track">
                                @foreach ($gal as $i => $g)
                                    <figure class="dcov-item{{ $i === 0 ? ' is-center' : '' }}" data-gal-slide="{{ $i }}">
                                        <img class="dcov-img" src="{{ $g['large'] }}" data-full="{{ $g['full'] }}" alt="{{ $g['cap'] }}" loading="{{ $i < 3 ? 'eager' : 'lazy' }}"
                                             onerror="this.onerror=null;this.src='{{ \App\Support\Crest::at(300) }}';this.classList.add('dcov-fallback')">
                                        <span class="dcov-zoom" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M15 3h6v6"/><path d="M9 21H3v-6"/><path d="M21 3l-7 7"/><path d="M3 21l7-7"/></svg></span>
                                    </figure>
                                @endforeach
                            </div>
                            <button type="button" class="dcov-arrow dcov-next" data-gal-next aria-label="Next photo"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 6l6 6-6 6"/></svg></button>
                        </div>
                    </div>
                </div>
            </section>

            {{-- Fullscreen lightbox (shared by the gallery above) --}}
            <div class="glb" data-lightbox aria-hidden="true" role="dialog" aria-modal="true" aria-label="Image viewer">
                <div class="glb-backdrop" data-glb-close></div>
                <button type="button" class="glb-btn glb-close" data-glb-close aria-label="Close (Esc)"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 6l12 12M18 6L6 18"/></svg></button>
                <button type="button" class="glb-btn glb-nav glb-prev" data-glb-prev aria-label="Previous"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M15 6l-6 6 6 6"/></svg></button>
                <button type="button" class="glb-btn glb-nav glb-next" data-glb-next aria-label="Next"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 6l6 6-6 6"/></svg></button>
                <div class="glb-stage" data-glb-stage>
                    <img class="glb-img" data-glb-img src="" alt="" draggable="false">
                </div>
                <div class="glb-bar">
                    <span class="glb-count" data-glb-count></span>
                    <span class="glb-cap" data-glb-cap></span>
                    <span class="glb-tools">
                        <button type="button" class="glb-btn" data-glb-zoom="-1" aria-label="Zoom out"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="7"/><path d="M8 11h6M21 21l-4.3-4.3"/></svg></button>
                        <button type="button" class="glb-btn" data-glb-zoom="reset" aria-label="Reset zoom"><span class="glb-reset-label" data-glb-scale>100%</span></button>
                        <button type="button" class="glb-btn" data-glb-zoom="1" aria-label="Zoom in"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="7"/><path d="M11 8v6M8 11h6M21 21l-4.3-4.3"/></svg></button>
                    </span>
                </div>
            </div>
        @endif

        {{-- ===== NOTICES ===== --}}
        @if ($notices->isNotEmpty())
            <section class="dband" data-reveal>
                <div class="dband-in">
                    <x-dept.head kicker="Updates" title="Department Notices" :more="url('/notices')" moreLabel="All notices" />
                    <div class="dept-notices mt-8">
                        @foreach ($notices as $notice)
                            <a class="dept-notice" href="{{ url('/notices/'.$notice->slug) }}">
                                <span class="dept-notice-date">
                                    <b>{{ $notice->notice_date?->format('d') }}</b>{{ $notice->notice_date?->format('M') }}
                                </span>
                                <span class="dept-notice-title">{{ $notice->title }}@if ($notice->isPinned())<span class="dept-notice-flag">Important</span>@endif</span>
                                <svg class="dept-notice-arrow" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 6l6 6-6 6"/></svg>
                            </a>
                        @endforeach
                    </div>
                </div>
            </section>
        @endif

        {{-- ===== RESEARCH (home-page style) ===== --}}
        @if ($research->isNotEmpty())
            <section class="dband dband--tint" data-reveal>
                <div class="dband-in">
                    <x-dept.head kicker="Knowledge" title="Research & Publications" :more="url('/research')" moreLabel="All research" />
                    <div class="rgrid mt-8">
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

        {{-- ===== ALUMNI (testimonial carousel, home-page style) ===== --}}
        @if ($alumni->isNotEmpty())
            <section class="dband" data-reveal>
                <div class="dband-in">
                    <x-dept.head kicker="Our Graduates" title="Notable Alumni" :more="url('/alumni')" moreLabel="All alumni" />
                    <div class="alumc-shell mt-8" data-reveal data-alumni>
                        @if ($alumni->count() > 1)
                            <button type="button" class="alumc-arrow prev" data-alumni-prev aria-label="Previous alumni"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M15 6l-6 6 6 6"/></svg></button>
                            <button type="button" class="alumc-arrow next" data-alumni-next aria-label="Next alumni"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 6l6 6-6 6"/></svg></button>
                        @endif
                        <div class="alumc-viewport">
                        <div class="alumc-track" data-alumni-track>
                            @foreach ($alumni as $alum)
                                @php
                                    $photo = $alum->getFirstMediaUrl('photo');
                                    // Card shows only a short job title; company/department/location live on the details page.
                                    $role = \Illuminate\Support\Str::limit(trim((string) ($alum->designation ?: \Illuminate\Support\Str::before((string) $alum->current_position, ','))), 42);
                                    $quote = trim((string) $alum->testimonial);
                                    if (strcasecmp($quote, (string) $alum->name) === 0) {
                                        $quote = '';
                                    }
                                    $batch = $alum->batch ? 'Batch '.$alum->batch : ($alum->graduation_year ? 'Class of '.$alum->graduation_year : null);
                                @endphp
                                <a class="alumc-card" href="{{ url('/alumni/'.$alum->slug) }}">
                                    <span class="alumc-mark" aria-hidden="true">&ldquo;</span>
                                    <p class="alumc-quote">{{ $quote ? \Illuminate\Support\Str::limit($quote, 160) : 'Proud to be a graduate of NPI University of Bangladesh.' }}</p>
                                    <div class="alumc-foot">
                                        <span class="alumc-avatar">
                                            <img loading="lazy" decoding="async" src="{{ $photo ?: \App\Support\Crest::at(300) }}" alt="{{ $alum->name }}" style="{{ $photo ? '' : 'object-fit:contain;padding:20%;background:var(--ground-2)' }}"
                                                 onerror="this.onerror=null;this.src='{{ \App\Support\Crest::at(300) }}';this.style.cssText='object-fit:contain;padding:20%;background:var(--ground-2)'">
                                        </span>
                                        <span class="alumc-id">
                                            <span class="alumc-name">{{ $alum->name }}</span>
                                            @if ($role)<span class="alumc-role">{{ $role }}</span>@endif
                                            @if ($batch)<span class="alumc-batch">{{ $batch }}</span>@endif
                                        </span>
                                    </div>
                                </a>
                            @endforeach
                        </div>
                        </div>
                    </div>
                </div>
            </section>
        @endif

        {{-- ===== ADMISSION INFORMATION ===== --}}
        @php
            $feeItems = collect($department->fee_items ?? [])->filter(fn ($r) => filled($r['description'] ?? null));
            $schGroups = collect($department->scholarship_groups ?? [])->filter(fn ($g) => filled($g['title'] ?? null) || ! empty($g['rows'] ?? []));
            $admContacts = collect($department->admission_contacts ?? [])->filter(fn ($c) => filled($c['name'] ?? null));
            $hasFees = filled($department->fee_intake) && ($feeItems->isNotEmpty() || filled($department->fee_structure));
            $hasSch = $schGroups->isNotEmpty() || filled($department->scholarship_info);
            $showAdm = filled($department->admission_info) || filled($department->eligibility) || $hasFees || $hasSch || $admContacts->isNotEmpty();
        @endphp
        @if ($showAdm)
            <section class="dband dband--tint" id="admission" data-reveal>
                <div class="dband-in">
                    <x-dept.head kicker="Join Us" title="Admission Information" />
                    <div class="dadm mt-8">
                        @if (filled($department->admission_info))
                            <div class="dadm-intro prose prose-academic max-w-none">{!! $department->admission_info !!}</div>
                        @endif
                        @if (filled($department->eligibility))
                            <div class="dadm-block">
                                <h3 class="fprof-h">Eligibility Requirements</h3>
                                <div class="dadm-rich prose prose-academic max-w-none">{!! $department->eligibility !!}</div>
                            </div>
                        @endif
                        @if ($hasFees)
                            <div class="dadm-block">
                                <h3 class="fprof-h">Cost Breakdown · {{ $department->fee_intake }}</h3>
                                @if ($feeItems->isNotEmpty())
                                    <div class="dadm-rich">
                                        <table>
                                            <thead><tr><th>Description</th><th>Cost (BDT)</th></tr></thead>
                                            <tbody>
                                                @foreach ($feeItems as $f)<tr><td>{{ $f['description'] }}</td><td>{{ $f['amount'] ?? '' }}</td></tr>@endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                @endif
                                @if (filled($department->fee_structure))<div class="dadm-rich prose prose-academic max-w-none">{!! $department->fee_structure !!}</div>@endif
                            </div>
                        @endif
                        @if ($hasSch)
                            <div class="dadm-block">
                                <h3 class="fprof-h">Scholarship Opportunities</h3>
                                @foreach ($schGroups as $g)
                                    @php $rows = collect($g['rows'] ?? [])->filter(fn ($r) => filled($r['label'] ?? null)); @endphp
                                    @if ($rows->isNotEmpty())
                                        <div class="dadm-rich">
                                            @if (filled($g['title'] ?? null))<p class="dadm-subh">{{ $g['title'] }}</p>@endif
                                            <table>
                                                <thead><tr><th>Criteria</th><th>Waiver</th></tr></thead>
                                                <tbody>
                                                    @foreach ($rows as $r)<tr><td>{{ $r['label'] }}</td><td>{{ $r['value'] ?? '' }}</td></tr>@endforeach
                                                </tbody>
                                            </table>
                                        </div>
                                    @endif
                                @endforeach
                                @if (filled($department->scholarship_info))<div class="dadm-rich prose prose-academic max-w-none">{!! $department->scholarship_info !!}</div>@endif
                            </div>
                        @endif
                        @if ($admContacts->isNotEmpty())
                            <div class="dadm-block">
                                <h3 class="fprof-h">Admission Enquiries</h3>
                                <div class="dadm-contact">
                                    @foreach ($admContacts as $c)
                                        @php
                                            $cini = \App\Support\Initials::of($c['name']);
                                            $ctel = filled($c['phone'] ?? null) ? preg_replace('/[^0-9+]/', '', $c['phone']) : null;
                                        @endphp
                                        <div class="dadm-card">
                                            <span class="dadm-card-avatar" aria-hidden="true">{{ $cini }}</span>
                                            <div class="dadm-card-body">
                                                <div class="name">{{ $c['name'] }}</div>
                                                @if (filled($c['role'] ?? null))<div class="role">{{ $c['role'] }}</div>@endif
                                                @if (filled($c['phone'] ?? null))
                                                    <a class="tel" href="tel:{{ $ctel }}">
                                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M4 5c0-1 1-2 2-2h2l2 5-2 1a11 11 0 0 0 5 5l1-2 5 2v2c0 1-1 2-2 2A16 16 0 0 1 4 5z"/></svg>
                                                        {{ $c['phone'] }}
                                                    </a>
                                                @endif
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </div>
                    <a class="dept-btn dept-btn-solid mt-9" href="{{ url('/admissions') }}">Apply for Admission
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                    </a>
                </div>
            </section>
        @endif

        {{-- ===== CONTACT ===== --}}
        @if ($department->contact_phone || $department->contact_email)
            <section class="dband" data-reveal>
                <div class="dband-in">
                    <x-dept.head kicker="Reach Out" title="Contact" />
                    <div class="mt-5 flex flex-wrap gap-x-8 gap-y-3 text-sm" style="color:var(--ink-soft)">
                        @if ($department->contact_phone)
                            <span class="inline-flex items-center gap-2"><svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="var(--accent)" stroke-width="1.7"><path d="M4 5c0-1 1-2 2-2h2l2 5-2 1a11 11 0 0 0 5 5l1-2 5 2v2c0 1-1 2-2 2A16 16 0 0 1 4 5z"/></svg>{{ $department->contact_phone }}</span>
                        @endif
                        @if ($department->contact_email)
                            <a href="mailto:{{ $department->contact_email }}" class="inline-flex items-center gap-2 hover:underline"><svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="var(--accent)" stroke-width="1.6"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg>{{ $department->contact_email }}</a>
                        @endif
                    </div>
                </div>
            </section>
        @endif
    </div>
</x-layouts.app>
