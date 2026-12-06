<div>
    @php
        $ini = fn ($name) => \App\Support\Initials::of((string) $name);
    @endphp

    {{-- Search + department (department hidden for deans) --}}
    <div class="mb-9 flex flex-col gap-4 sm:flex-row sm:items-center">
        <div class="relative w-full sm:max-w-xs" role="search">
            <svg class="pointer-events-none absolute left-4 top-1/2 h-4 w-4 -translate-y-1/2" style="color:var(--muted)" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path d="M21 21l-4-4"/></svg>
            {{-- A placeholder is not an accessible name. --}}
            <input type="search" wire:model.live.debounce.400ms="search"
                   aria-label="Search people by name"
                   placeholder="Search by name…"
                   class="w-full border py-2.5 pl-11 pr-4 text-sm"
                   style="border-color:var(--line);border-radius:999px;background:var(--surface);color:var(--ink)">
        </div>
        @if ($role === 'staff')
            <div class="flex items-center gap-3">
                <label for="fscope" class="text-sm font-medium" style="color:var(--muted)">Show</label>
                <select id="fscope" wire:model.live="scope" class="fdept-select min-w-0 flex-1">
                    <option value="">The whole administration</option>
                    @if (! empty($scopeOptions['offices']))
                        <optgroup label="Administrative offices">
                            @foreach ($scopeOptions['offices'] as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </optgroup>
                    @endif
                    @if (! empty($scopeOptions['departments']))
                        <optgroup label="Departments">
                            @foreach ($scopeOptions['departments'] as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </optgroup>
                    @endif
                </select>
            </div>
        @elseif ($role !== 'deans')
            <div class="flex items-center gap-3">
                <label for="fdept" class="text-sm font-medium" style="color:var(--muted)">Department</label>
                <select id="fdept" wire:model.live="department" class="fdept-select min-w-0 flex-1">
                    <option value="">All Departments</option>
                    @foreach ($departments as $dept)
                        <option value="{{ $dept->slug }}">{{ $dept->name }}</option>
                    @endforeach
                </select>
            </div>
        @endif
    </div>

    <div wire:loading.class="opacity-40" wire:target="search,department,previousPage,nextPage,gotoPage" class="transition-opacity">

        {{-- ============ DEANS — prestige leadership cards ============ --}}
        @if ($role === 'deans')
            @if ($deans->isNotEmpty())
                <h2 class="sr-only">Deans of faculty</h2>
                <div class="grid gap-8 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($deans as $faculty)
                        @php
                            $d = $faculty->dean;
                            $photo = \App\Support\Picture::from($d, 'photo', 'thumb');
                            // A short, dignified line for the card; the full message lives on the profile.
                            $quote = \Illuminate\Support\Str::of((string) $faculty->dean_quote)->squish()->limit(160);
                        @endphp
                        <article class="deanx group">
                            <img loading="lazy" decoding="async" class="deanx-crest" src="{{ \App\Support\Crest::at(168) }}" alt="" aria-hidden="true">
                            <span class="deanx-go" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 8l4 4m0 0l-4 4m4-4H3"/></svg>
                            </span>
                            <div class="deanx-portrait">
                                <span class="fac-monogram" aria-hidden="true">{{ $ini($d->name) ?: '·' }}</span>
                                @if ($photo)<img loading="lazy" decoding="async" src="{{ $photo }}" alt="{{ $d->name }}" class="fac-img" onerror="this.remove()">@endif
                            </div>
                            <span class="deanx-badge">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M12 3l2.6 5.3 5.9.9-4.3 4.1 1 5.8L12 16.9 6.8 19.1l1-5.8L3.5 9.2l5.9-.9z"/></svg>
                                Dean
                            </span>
                            <span class="deanx-fac">{{ $faculty->name }}</span>
                            <h3 class="deanx-name"><a href="{{ $d->profileUrl() }}" class="pcard-cover">{{ $d->name }}</a></h3>
                            <p class="deanx-role">{{ $d->designation ?: $d->position }}</p>
                            @if (filled((string) $quote))
                                <p class="deanx-quote">{{ $quote }}</p>
                            @endif
                            <x-cards.contact-icons :person="$d" align="center" />
                        </article>
                    @endforeach
                </div>
            @else
                <div class="border-y py-16 text-center" style="border-color:var(--line)">
                    <p class="font-serif text-lg" style="color:var(--ink)">No deans assigned yet</p>
                    <p class="mt-1 text-sm" style="color:var(--muted)">Assign a dean to each faculty from the admin panel.</p>
                </div>
            @endif

        {{-- ====== ADMINISTRATION — grouped by office, then by department ====== --}}
        @elseif ($role === 'staff')
            @if ($total > 0)
                {{-- The advisers used to lead this page. They are not part of
                     the administration and the university asked for them off
                     it; the Advisory Body page in the About menu lists them. --}}
                {{-- The heads of the offices, before any of them. Grouped by
                     office alone, a junior person in a senior office stood
                     above the heads of every office below it — the
                     Vice-Chancellor's PS before the Treasurer and the
                     Registrar, an Office Assistant before the Librarian. A
                     page is read downwards whatever its headings say. --}}
                @if ($officeHolders->isNotEmpty())
                    <section class="dirgrp">
                        <div class="dirgrp-h">
                            <h2 class="dirgrp-title">Office Holders</h2>
                        </div>
                        <p class="dirgrp-note">The officers who head the university’s administrative offices, in the order the offices run.</p>
                        <x-site.people-grid :people="$officeHolders" :initials="$ini" office />
                    </section>
                @endif

                {{-- Then everybody else, in one list and in the same order.
                     Grouped by office this part still inverted rank: an Office
                     Assistant in Examinations stood above the Additional
                     Director of the IQAC, because the office decided it. The
                     office is on each card instead. --}}
                @if ($officeStaff->isNotEmpty())
                    <section class="dirgrp">
                        <div class="dirgrp-h">
                            <h2 class="dirgrp-title">Officers &amp; Staff</h2>
                        </div>
                        <p class="dirgrp-note">The officers and staff who serve in those offices, by seniority. Each card names the office.</p>
                        <x-site.people-grid :people="$officeStaff" :initials="$ini" office />
                    </section>
                @endif

                @if ($departmentGroups->isNotEmpty())
                    <section class="dirgrp">
                        <div class="dirgrp-h">
                            <h2 class="dirgrp-title">Departmental Officers</h2>
                        </div>
                        <p class="dirgrp-note">Technical and administrative staff attached to a department rather than to a central office.</p>
                        @foreach ($departmentGroups as $deptName => $members)
                            @php $dept = $members->first()->department; @endphp
                            <div class="dirgrp-sub" wire:key="dg-{{ $dept?->id ?? $loop->index }}">
                                <div class="dirgrp-h dirgrp-h--sub">
                                    <h3 class="dirgrp-subtitle">{{ $deptName }}</h3>
                                    @if ($dept)
                                        <a class="dirgrp-link" href="{{ url('/departments/'.$dept->slug) }}">Visit department →</a>
                                    @endif
                                </div>
                                <x-site.people-grid :people="$members" :initials="$ini" />
                            </div>
                        @endforeach
                    </section>
                @endif

                @if ($unplaced->isNotEmpty())
                    <section class="dirgrp">
                        <div class="dirgrp-h">
                            <h2 class="dirgrp-title">Other Officers</h2>
                        </div>
                        <x-site.people-grid :people="$unplaced" :initials="$ini" />
                    </section>
                @endif
            @else
                <div class="border-y py-16 text-center" style="border-color:var(--line)">
                    <p class="font-serif text-lg" style="color:var(--ink)">No officers found</p>
                    <p class="mt-1 text-sm" style="color:var(--muted)">@if ($search !== '')Try a different name.@else Nobody has been added here yet.@endif</p>
                </div>
            @endif

        {{-- ============ FACULTY — portrait card grid ============ --}}
        @else
            @if ($people->isNotEmpty())
                <h2 class="sr-only">Faculty members</h2>
                <div class="people-register">
                    @foreach ($people as $person)
                        <div wire:key="f-{{ $person->id }}">
                            <x-cards.faculty-card :person="$person" />
                        </div>
                    @endforeach
                </div>
                <div class="mt-12">{{ $people->links() }}</div>
            @else
                <div class="border-y py-16 text-center" style="border-color:var(--line)">
                    <p class="font-serif text-lg" style="color:var(--ink)">No faculty found</p>
                    <p class="mt-1 text-sm" style="color:var(--muted)">@if ($search !== '')Try a different name or title.@else No members in this department yet.@endif</p>
                </div>
            @endif
        @endif
    </div>
</div>
