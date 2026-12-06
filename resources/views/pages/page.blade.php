<x-layouts.app :title="$page->seoTitle().' — '.config('app.name')" :description="$page->seoDescription()">
    @php
        // Whatever the editor wrote, and nothing if they wrote nothing.
        //
        // This used to fall back to the parent section's title, which the
        // breadcrumb directly above already says and the sidebar directly below
        // says again — "About NPIUB" three times on one screen. Worse, `?:`
        // treats an empty field the same as a missing one, so clearing the box
        // in the admin panel brought the line straight back: the field said
        // "leave blank to show none" and blank did not show none.
        $eyebrow = $page->eyebrow;
        $crumbs = [];
        if ($sectionRoot && $sectionRoot->id !== $page->id) {
            $crumbs[] = ['label' => $sectionRoot->title, 'url' => url('/'.$sectionRoot->slug)];
        }
        $crumbs[] = ['label' => $page->title];
        $hasSidebar = $siblings->count() > 1;
    @endphp

    <x-ui.page-hero :title="$page->title" :eyebrow="$eyebrow" :intro="$page->excerpt" :breadcrumbs="$crumbs" />

    <section class="wrap page" data-reveal>
        <div class="grid gap-12 {{ $hasSidebar ? 'lg:grid-cols-[240px_1fr]' : '' }}">
            @if ($hasSidebar)
                <details class="section-picker lg:hidden">
                    <summary>In this section <span>{{ $sectionRoot->title }}</span></summary>
                    <x-ui.section-nav :root="$sectionRoot" :pages="$siblings" :current="$page" class="mt-4" />
                </details>
                <aside class="hidden lg:block lg:sticky lg:top-28 lg:self-start">
                    <span class="glabel">{{ $sectionRoot->title }}</span>
                    <x-ui.section-nav :root="$sectionRoot" :pages="$siblings" :current="$page" class="mt-4" />
                </aside>
            @endif

            @if ($page->template === 'leadership-message' && $page->featurePerson)
                {{-- A portrait-and-message layout for VC / Chairman style pages. --}}
                <div class="{{ $hasSidebar ? '' : 'wrap-read' }}">
                    <x-site.leadership-message :person="$page->featurePerson" :body="$page->content" />
                </div>
            @else
            @php
                $roster = $page->rosterPeople();
                // When a card roster is shown, drop any redundant raw <table>
                // (e.g. a legacy members table) from the prose so it isn't
                // duplicated. The underlying content is never modified.
                $bodyContent = $roster->isNotEmpty()
                    ? preg_replace('/<table\b[^>]*>.*?<\/table>/is', '', (string) $page->content)
                    : $page->content;
            @endphp
            @php
                // The holder's own message, written on a page of its own and
                // shown here. Where there is both a holder and a message they
                // become one panel at the top: the message is the only part in
                // anybody's own voice and the reason most people open the page,
                // and it was coming last, after the description of the office.
                $carried = $page->messagePage?->is_published && filled($page->messagePage->content)
                    ? $page->messagePage
                    : null;
                $holder = $page->headPerson;
                $together = $carried && $holder;
            @endphp
            <article class="prose prose-academic max-w-none {{ $hasSidebar ? '' : 'wrap-read' }}">
                @if ($together)
                    <x-site.office-message :page="$page" :person="$holder" :message="$carried" />

                    {{-- The officers and staff of this office. They are drawn by
                         the same component as the holder's card, so moving the
                         holder into the panel above took them off the page. --}}
                    <x-site.office-holders :page="$page" :with-head="false" />
                @else
                    <x-site.office-holders :page="$page" />

                    @if ($carried)
                        <x-site.carried-message :page="$carried" />
                    @endif
                @endif

                @php
                    // An office page with nothing written in its body used to
                    // say "Content for this page will be published soon." — a
                    // note to the editor, printed for the public, on a page
                    // that already has a perfectly good sentence about the
                    // office in its summary. Use that instead, and say nothing
                    // at all rather than apologise.
                    $body = filled(trim(strip_tags((string) $bodyContent)))
                        ? $bodyContent
                        : (filled($page->excerpt) && $page->menu_group === \App\Models\Page::GROUP_OFFICES
                            ? '<p>'.e($page->excerpt).'</p>'
                            : null);
                @endphp

                @if ($together && filled($body))
                    {{-- Named, because after a message in somebody's voice an
                         unheaded slab of description reads as more of the same
                         voice. It is not: it is the office. --}}
                    <h2 class="omsg-after">About the office</h2>
                @endif

                {!! $body !!}

                @if ($roster->isNotEmpty())
                    <x-site.people-roster :people="$roster" :body="$page->title" />
                @endif

                @if ($page->children->isNotEmpty())
                    {{-- Named for anyone navigating by heading: these cards were
                         the first headings after the page title, two levels down. --}}
                    <h2 class="sr-only">In this section</h2>
                    <div class="mt-12 grid gap-4 sm:grid-cols-2 not-prose">
                        @foreach ($page->children as $child)
                            <a href="{{ url('/'.$child->slug) }}" class="group block border p-5 transition" style="border-color:var(--line);background:var(--surface)">
                                <h3 class="font-serif text-lg font-semibold" style="color:var(--ink)">{{ $child->title }}</h3>
                                @if ($child->excerpt)<p class="mt-1.5 text-sm" style="color:var(--muted)">{{ $child->excerpt }}</p>@endif
                            </a>
                        @endforeach
                    </div>
                @endif

                @if ($page->slug === 'online-admission')
                    <section class="entry-routes"><h2>University portal</h2>
                        <p>Continue to i-EMS for application services, or ask the admissions office for help with your intake.</p>
                        <a class="btn-primary" href="https://npiub.pipilikasoft.com/">Open i-EMS portal</a>
                    </section>
                @endif

                {{-- Shared next-steps block for admission sub-pages so no page is a
                     dead end. Consistent across every admission page, no editing. --}}
                @if ($page->menu_group === \App\Models\Page::GROUP_ADMISSIONS)
                    <div class="mt-14 border-t pt-10 not-prose" style="border-color:var(--line)">
                        <h2 class="font-serif text-xl font-semibold tracking-tight" style="color:var(--ink)">Next steps</h2>
                        <div class="mt-5 grid gap-3 sm:grid-cols-2">
                            @foreach ([
                                ['Ask Admissions', 'Send a question to the admissions team.', url('/admissions#inquiry')],
                                ['Explore programmes', 'Browse departments and degrees on offer.', url('/academics')],
                                ['Tuition fees', 'See per-credit costs for every department.', url('/tuition-fees')],
                                ['Financial aid', 'Scholarships and tuition waivers.', url('/financial-aid')],
                            ] as [$ctaTitle, $ctaDesc, $ctaUrl])
                                <a href="{{ $ctaUrl }}" class="group flex items-start justify-between gap-4 rounded border p-5 transition hover:shadow-sm" style="border-color:var(--line);background:var(--surface)">
                                    <span>
                                        <span class="block font-serif text-base font-semibold" style="color:var(--ink)">{{ $ctaTitle }}</span>
                                        <span class="mt-1 block text-sm" style="color:var(--muted)">{{ $ctaDesc }}</span>
                                    </span>
                                    <svg class="mt-1 flex-none" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="var(--green)" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 8l4 4m0 0l-4 4m4-4H3"/></svg>
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endif

                {{-- Cross-links across the Research section so each page leads
                     on to the rest — the current page is filtered out. --}}
                @if ($page->menu_group === \App\Models\Page::GROUP_RESEARCH)
                    @php
                        $researchLinks = collect([
                            ['Publications', 'Papers, projects and scholarly work.', url('/research')],
                            ['The Journal', 'Our peer-reviewed academic journal.', url('/research-journal')],
                            ['Research Centres', 'Centres and labs across the faculties.', url('/research-centres')],
                            ['Publication Ethics', 'The standards we hold research to.', url('/publication-ethics')],
                        ])->reject(fn ($l) => rtrim($l[2], '/') === rtrim(url('/'.$page->slug), '/'))->take(3);
                    @endphp
                    <div class="mt-14 border-t pt-10 not-prose" style="border-color:var(--line)">
                        <h2 class="font-serif text-xl font-semibold tracking-tight" style="color:var(--ink)">Explore research</h2>
                        <div class="mt-5 grid gap-3 sm:grid-cols-3">
                            @foreach ($researchLinks as [$rTitle, $rDesc, $rUrl])
                                <a href="{{ $rUrl }}" class="group flex flex-col rounded border p-5 transition hover:shadow-sm" style="border-color:var(--line);background:var(--surface)">
                                    <span class="font-serif text-base font-semibold" style="color:var(--ink)">{{ $rTitle }}</span>
                                    <span class="mt-1 text-sm" style="color:var(--muted)">{{ $rDesc }}</span>
                                    <span class="mt-3 inline-flex items-center gap-1.5 text-sm font-medium" style="color:var(--green)">Visit
                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="transition group-hover:translate-x-0.5"><path stroke-linecap="round" stroke-linejoin="round" d="M17 8l4 4m0 0l-4 4m4-4H3"/></svg>
                                    </span>
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endif
            </article>
            @endif
        </div>
    </section>
</x-layouts.app>
