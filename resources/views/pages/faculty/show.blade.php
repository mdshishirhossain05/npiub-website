<x-layouts.app :title="$person->name.' — '.config('app.name')" :description="$person->seoDescription()">
    @php
        $isOfficer = $person->type === \App\Models\Person::TYPE_OFFICER;
        $isTrustee = $person->type === \App\Models\Person::TYPE_TRUSTEE;
        $isLeadership = $person->type === \App\Models\Person::TYPE_LEADERSHIP;
        $isGov = $isTrustee || $isLeadership;
        // For officers the body leads with responsibilities; flex `order` reorders
        // the same section blocks without duplicating markup.
        $oOrder = fn (int $n) => $isOfficer ? 'order:'.$n.';' : '';
        $accent = $person->department?->accent() ?: '#0f5a34';
        $safeIcons = \App\Support\IconChoices::names();
        $deptIcon = ($person->department && in_array($person->department->icon, $safeIcons, true)) ? $person->department->icon : null;
        $photo = $person->getFirstMediaUrl('photo') ?: null;
        $cv = $person->getFirstMediaUrl('cv') ?: null;
        $initials = \App\Support\Initials::of($person->name);
        // Flattened rather than used raw: both columns came across from the old
        // site holding whatever JSON it stored, and a list of objects reaching
        // {{ }} throws — a 500 on the profile instead of a blank line.
        $interests = \App\Support\TagList::of($person->research_interests);
        $education = is_array($person->education) ? array_filter($person->education, fn ($e) => filled($e['degree'] ?? null)) : [];
        $work = is_array($person->work_experience) ? array_filter($person->work_experience, fn ($e) => filled($e['title'] ?? null)) : [];
        $pubs = is_array($person->publication_list) ? array_filter($person->publication_list, fn ($e) => filled($e['title'] ?? null)) : [];
        $awardsList = is_array($person->awards_list) ? array_filter($person->awards_list, fn ($e) => filled($e['title'] ?? null)) : [];
        $memberships = \App\Support\TagList::of($person->memberships);
        $socials = array_filter([
            'LinkedIn' => $person->linkedin, 'Google Scholar' => $person->google_scholar,
            'ORCID' => $person->orcid, 'ResearchGate' => $person->researchgate,
            'Facebook' => $person->facebook, 'Website' => $person->website,
        ]);
        // Board / leadership figures have no academic sidebar facts — show a
        // single, centred column instead of an empty aside.
        $hasSidebar = filled($person->email) || filled($person->contact) || filled($person->office_room)
            || filled($person->office_hours) || $person->joining_date || ! empty($interests);

        // Don't repeat the leadership message as a "Biography" when the two hold
        // the same text (common when one was seeded from the other).
        $norm = fn ($html) => \Illuminate\Support\Str::of(strip_tags((string) $html))->squish()->lower()->toString();
        $showBio = filled($person->biography)
            && ! ($isGov && filled($person->home_message)
                && str_contains($norm($person->home_message), \Illuminate\Support\Str::limit($norm($person->biography), 120, '')));

        // "At a glance" metrics, derived from the real record.
        $highestDegree = ! empty($education) ? ($education[array_key_first($education)]['degree'] ?? null) : null;
        $startYear = null;
        foreach ($work as $w) {
            if (! empty($w['from']) && is_numeric($w['from'])) {
                $startYear = min($startYear ?? 9999, (int) $w['from']);
            }
        }
        if (! $startYear && $person->joining_date) {
            $startYear = $person->joining_date->year;
        }
        $expYears = $startYear && $startYear <= now()->year ? now()->year - $startYear : null;
        $metrics = array_values(array_filter([
            $highestDegree ? [$highestDegree, 'Highest degree'] : null,
            $expYears ? [$expYears.'+', \Illuminate\Support\Str::plural('Year', $expYears).' experience'] : null,
            count($pubs) ? [count($pubs), \Illuminate\Support\Str::plural('Publication', count($pubs))] : null,
            count($interests) ? [count($interests), 'Research areas'] : null,
        ]));
    @endphp

    <div class="dept fprof {{ $isOfficer ? 'fprof--officer' : '' }}" style="--accent: {{ $accent }};">
        {{-- ===== HEADER ===== --}}
        <section class="dband dband--tint fprof-header">
            @if ($deptIcon)<div class="fprof-mark"><x-dynamic-component :component="'heroicon-o-'.$deptIcon" /></div>@endif
            <div class="dband-in">
                @php
                    // The trail follows where this person actually belongs. It
                    // used to send every office holder to "Board of Trustees"
                    // (they share one flag with trustees) and every officer with
                    // no department to a crumb reading "Profile", which led
                    // nowhere and told the reader nothing.
                    //
                    // An adviser was being sent to "Faculty & Staff", which is
                    // the teaching directory — a page they are deliberately
                    // kept off, so the crumb above their own name led to a list
                    // that does not contain them. Their page is the Advisory
                    // Body, which lists every one of them.
                    $crumbs = [];
                    if ($isTrustee) {
                        $crumbs[] = ['label' => 'Board of Trustees', 'url' => url('/board-of-trustees')];
                    } elseif ($person->type === \App\Models\Person::TYPE_ADVISER) {
                        $crumbs[] = ['label' => 'About', 'url' => url('/about')];
                        $crumbs[] = ['label' => 'Advisory Body', 'url' => url('/advisory-body')];
                    } elseif ($person->type === \App\Models\Person::TYPE_ACADEMIC_COUNCIL) {
                        // Before the office, deliberately. Most of the council
                        // hold one as well, and the crumb above a council
                        // member's name should lead to the council.
                        $crumbs[] = ['label' => 'About', 'url' => url('/about')];
                        $crumbs[] = ['label' => 'Academic Council', 'url' => url('/academic-council')];
                    } elseif ($person->officePage) {
                        $crumbs[] = ['label' => 'Offices', 'url' => url('/offices')];
                        $crumbs[] = ['label' => $person->officePage->title, 'url' => url('/'.$person->officePage->slug)];
                    } elseif ($person->department) {
                        $crumbs[] = ['label' => 'Faculty & Staff', 'url' => url('/faculty')];
                        $crumbs[] = ['label' => $person->department->name, 'url' => url('/departments/'.$person->department->slug)];
                    } else {
                        $crumbs[] = ['label' => 'Faculty & Staff', 'url' => url('/faculty')];
                    }
                    $crumbs[] = ['label' => $person->name];
                @endphp
                <x-ui.breadcrumbs :items="$crumbs" />
                <div class="fprof-head">
                    <div class="fprof-photo">
                        <div class="fprof-photo-in">
                            <span class="fprof-photo-ini">{{ $initials }}</span>
                            @if ($photo)<img src="{{ $photo }}" alt="{{ $person->name }}" onerror="this.remove()">@endif
                        </div>
                    </div>
                    <div class="fprof-id">
                        @if ($deanOf ?? null)
                            <span class="fprof-deanbadge">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M12 3l2.6 5.3 5.9.9-4.3 4.1 1 5.8L12 16.9 6.8 19.1l1-5.8L3.5 9.2l5.9-.9z"/></svg>
                                Dean · {{ $deanOf->name }}
                            </span>
                        @endif
                        @if ($isTrustee)
                            <span class="dhead-kicker">Board of Trustees</span>
                        @elseif ($isLeadership)
                            <span class="dhead-kicker">University Leadership</span>
                        @elseif ($isOfficer)
                            <span class="dhead-kicker">{{ $person->office_type ?: ($person->department->name ?? 'Administration') }}</span>
                        @elseif ($person->department)<span class="dhead-kicker">{{ $person->department->name }}</span>@endif
                        <h1 class="fprof-name">{{ $person->name }}</h1>
                        @php
                            // Every post this person holds, not only the one
                            // whose record you happened to arrive by. A person
                            // in two lists needs two records, and until these
                            // were joined up the same man had two profile
                            // pages: his degrees and publications on one, an
                            // office and little else on the other.
                            $posts = $person->posts();
                        @endphp
                        <p class="fprof-desig">{{ $person->designation ?: $person->position }}</p>
                        @if ($posts->count() > 1)
                            <ul class="fprof-posts">
                                @foreach ($posts->skip(1) as $post)
                                    <li>
                                        <span class="fprof-post-role">{{ $post->designation ?: $post->position }}</span>
                                        @if ($post->officePage)
                                            <a href="{{ url('/'.$post->officePage->slug) }}">{{ $post->officePage->title }}</a>
                                        @elseif ($post->department)
                                            <a href="{{ url('/departments/'.$post->department->slug) }}">{{ $post->department->name }}</a>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                        @if (filled($person->specialization))<p class="fprof-spec">{{ $person->specialization }}</p>@endif
                        @if (! empty($socials) || $cv)
                            <div class="fprof-actions">
                                @if ($cv)
                                    <a class="fprof-cv" href="{{ $cv }}" target="_blank" rel="noopener">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                                        Download CV
                                    </a>
                                @endif
                                @foreach ($socials as $label => $u)
                                    <a class="fprof-social" href="{{ $u }}" target="_blank" rel="noopener">{{ $label }}</a>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>
                @if (! $isOfficer && count($metrics) >= 2)
                    <dl class="fprof-metrics" style="--n: {{ min(count($metrics), 4) }};">
                        @foreach ($metrics as $m)
                            <div class="fprof-metric">
                                <dd class="fprof-metric-n">{{ $m[0] }}</dd>
                                <dt class="fprof-metric-l">{{ $m[1] }}</dt>
                            </div>
                        @endforeach
                    </dl>
                @endif
            </div>
        </section>

        {{-- ===== BODY ===== --}}
        <section class="dband">
            <div class="dband-in">
                <div class="fprof-grid {{ $hasSidebar ? '' : 'fprof-grid--solo' }}">
                    {{-- Sidebar: quick facts + interests --}}
                    @if ($hasSidebar)
                    <aside class="fprof-side">
                        <dl class="fprof-facts">
                            @if ($person->email)<div class="fprof-fact"><dt>Email</dt><dd><a href="mailto:{{ $person->email }}" class="fprof-link">{{ $person->email }}</a></dd></div>@endif
                            @if ($person->contact)<div class="fprof-fact"><dt>Phone</dt><dd>{{ $person->contact }}</dd></div>@endif
                            @if (filled($person->office_room))<div class="fprof-fact"><dt>Office</dt><dd>{{ $person->office_room }}</dd></div>@endif
                            @if (filled($person->office_hours))<div class="fprof-fact"><dt>Consultation hours</dt><dd>{{ $person->office_hours }}</dd></div>@endif
                            @if ($person->joining_date)<div class="fprof-fact"><dt>At the university since</dt><dd>{{ $person->joining_date->format('F Y') }}</dd></div>@endif
                        </dl>
                        @if (! empty($interests))
                            <div class="fprof-side-block">
                                <span class="fprof-side-label">Research interests</span>
                                <div class="fprof-tags">
                                    @foreach ($interests as $r)<span class="fprof-tag">{{ $r }}</span>@endforeach
                                </div>
                            </div>
                        @endif
                    </aside>
                    @endif

                    {{-- Main content --}}
                    <div class="fprof-main">
                        @if ($isGov && filled($person->home_message))
                            <section data-reveal class="fprof-deanmsg" style="order:-2">
                                <span class="fprof-deanmsg-kicker">{{ $person->position ?: 'Board of Trustees' }}</span>
                                <h2 class="fprof-h">Message from the {{ $person->position ?: 'Chairman' }}</h2>
                                <div class="prose prose-academic max-w-none mt-6">{!! $person->home_message !!}</div>
                            </section>
                        @endif

                        @if (($deanOf ?? null) && filled($deanOf->dean_message))
                            <section data-reveal class="fprof-deanmsg" style="order:-1">
                                <span class="fprof-deanmsg-kicker">As Dean of {{ $deanOf->name }}</span>
                                <h2 class="fprof-h">Message from the Dean</h2>
                                <div class="prose prose-academic max-w-none mt-6">{!! $deanOf->dean_message !!}</div>
                            </section>
                        @endif

                        {{-- Leadership as well as officers. This was guarded on
                             officers alone, so the Vice-Chancellor, the
                             Pro-Vice-Chancellor and the Treasurer — the three
                             people whose responsibilities a visitor is most
                             likely to be looking for — were the only office
                             holders whose profiles would not show them, however
                             fully the field was written. --}}
                        @if (($isOfficer || $isLeadership) && filled($person->responsibilities))
                            <section data-reveal style="{{ $oOrder(1) }}">
                                <h2 class="fprof-h">Role &amp; Responsibilities</h2>
                                <div class="prose prose-academic max-w-none mt-6">
                                    <x-ui.rich-text :value="$person->responsibilities" />
                                </div>
                            </section>
                        @endif

                        @if (! empty($education))
                            <section data-reveal style="{{ $oOrder(3) }}">
                                <h2 class="fprof-h">Academic Background</h2>
                                <ul class="fprof-edu mt-6">
                                    @foreach ($education as $e)
                                        <li class="fprof-edu-item">
                                            <span class="fprof-edu-degree">{{ $e['degree'] }}@if (! empty($e['field'])) in {{ $e['field'] }}@endif</span>
                                            <span class="fprof-edu-meta">{{ collect([$e['institution'] ?? null, $e['year'] ?? null])->filter()->implode(' · ') }}</span>
                                        </li>
                                    @endforeach
                                </ul>
                            </section>
                        @endif

                        @if (! empty($work))
                            <section data-reveal style="{{ $oOrder(2) }}">
                                <h2 class="fprof-h">Experience</h2>
                                    <ul class="fprof-exp mt-6">
                                        @foreach ($work as $w)
                                            <li class="fprof-exp-item">
                                                @if (! empty($w['from']) || ! empty($w['to']))<span class="fprof-exp-years">{{ collect([$w['from'] ?? null, $w['to'] ?? null])->filter()->implode(' – ') }}</span>@endif
                                                <div class="fprof-exp-body">
                                                    <div class="fprof-exp-title">{{ $w['title'] }}@if (! empty($w['organisation']))<span class="fprof-exp-org">, {{ $w['organisation'] }}</span>@endif</div>
                                                    @if (! empty($w['description']))<div class="fprof-exp-desc"><x-ui.rich-text :value="$w['description']" /></div>@endif
                                                </div>
                                            </li>
                                        @endforeach
                                    </ul>
                            </section>
                        @endif

                        @if (! empty($pubs))
                            <section data-reveal style="{{ $oOrder(6) }}">
                                <h2 class="fprof-h">Publications</h2>
                                    <ol class="fprof-pubs mt-6">
                                        @foreach ($pubs as $pub)
                                            <li class="fprof-pub">
                                                <span class="fprof-pub-num">{{ sprintf('%02d', $loop->iteration) }}</span>
                                                <div>
                                                    <span class="fprof-pub-title">{{ $pub['title'] }}</span>
                                                    <span class="fprof-pub-meta">{{ collect([$pub['authors'] ?? null, $pub['venue'] ?? null, $pub['year'] ?? null])->filter()->implode(' · ') }}</span>
                                                    @if (! empty($pub['url']))<a href="{{ $pub['url'] }}" target="_blank" rel="noopener" class="fprof-pub-link">View publication →</a>@endif
                                                </div>
                                            </li>
                                        @endforeach
                                    </ol>
                            </section>
                        @endif

                        @if (! empty($awardsList))
                            <section data-reveal style="{{ $oOrder(5) }}">
                                <h2 class="fprof-h">Awards &amp; Honours</h2>
                                    <ul class="fprof-awards mt-6">
                                        @foreach ($awardsList as $a)
                                            <li class="fprof-award">
                                                <span class="fprof-award-title">{{ $a['title'] }}</span>
                                                @php $am = collect([$a['issuer'] ?? null, $a['year'] ?? null])->filter(); @endphp
                                                @if ($am->isNotEmpty())<span class="fprof-award-meta">{{ $am->implode(' · ') }}</span>@endif
                                            </li>
                                        @endforeach
                                    </ul>
                            </section>
                        @endif

                        @if (! empty($memberships))
                            <section data-reveal style="{{ $oOrder(4) }}">
                                <h2 class="fprof-h">Professional Memberships</h2>
                                <div class="fprof-tags mt-6">
                                    @foreach ($memberships as $m)<span class="fprof-tag">{{ $m }}</span>@endforeach
                                </div>
                            </section>
                        @endif

                        @if ($showBio)
                            <section data-reveal style="{{ $oOrder(9) }}">
                                <h2 class="fprof-h">Biography</h2>
                                <div class="prose prose-academic max-w-none mt-6">
                                    <x-ui.rich-text :value="$person->biography" />
                                </div>
                            </section>
                        @endif
                    </div>
                </div>
            </div>
        </section>
    </div>
</x-layouts.app>
