<div>
    {{-- Search field --}}
    {{-- role="search", and a name on the field. A placeholder is not an
         accessible name: it is gone the moment somebody types, and it is
         not reliably announced before that. --}}
    <div class="relative max-w-2xl" role="search">
        <svg class="pointer-events-none absolute left-4 top-1/2 h-5 w-5 -translate-y-1/2" style="color:var(--muted)" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path d="M21 21l-4-4"/></svg>
        <input type="search" wire:model.live.debounce.350ms="q" autofocus
               aria-label="Search the site"
               placeholder="Search programmes, people, notices and research…"
               class="w-full border py-3.5 pl-12 pr-11 text-base"
               style="border-color:var(--line);border-radius:2px;background:var(--surface);color:var(--ink)">
        <div wire:loading wire:target="q" class="absolute right-4 top-1/2 -translate-y-1/2">
            <svg class="h-5 w-5 animate-spin" style="color:var(--green)" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.4 0 0 5.4 0 12h4z"/></svg>
        </div>
        @if ($term !== '')
            <button type="button" wire:click="clear" wire:loading.remove wire:target="q"
                    class="absolute right-4 top-1/2 -translate-y-1/2 text-sm" style="color:var(--muted)" aria-label="Clear search">✕</button>
        @endif
    </div>

    {{-- Results --}}
    <div class="mt-10" wire:loading.class="opacity-40" wire:target="q">
        @if ($term === '')
            <p style="color:var(--muted)">Type at least two characters to search across the site.</p>
            <nav class="search-shortcuts" aria-label="University directories">
                <a href="{{ route('academics.index') }}">Find a programme</a>
                <a href="{{ route('faculty.index') }}">Find a faculty member</a>
                <a href="{{ route('notices.index') }}">Browse notices</a>
                <a href="{{ route('downloads.index') }}">Forms &amp; downloads</a>
            </nav>
        @elseif (mb_strlen($term) < 2)
            <p style="color:var(--muted)">Keep typing…</p>
        @elseif ($results->isEmpty())
            <x-site.empty compact
                :title="'Nothing found for “'.$term.'”'"
                note="Try a department abbreviation, a shorter title or another spelling."
                :action="url('/notices')"
                action-label="Browse notices" />
        @else
            <p role="status" class="mb-6 text-sm" style="color:var(--muted)">{{ $results->count() }} {{ \Illuminate\Support\Str::plural('result', $results->count()) }} for “<span class="font-medium" style="color:var(--ink)">{{ $term }}</span>”</p>
            <div class="border-y" style="border-color:var(--line)">
                @foreach ($results as $r)
                    <a href="{{ $r['url'] }}" wire:key="{{ $r['type'].'-'.$loop->index }}"
                       class="group flex items-center justify-between gap-4 border-t py-4 first:border-t-0" style="border-color:var(--line)">
                        <div class="min-w-0">
                            <span class="text-xs uppercase tracking-wider" style="color:var(--gold)">{{ $r['type'] }}</span>
                            <h3 class="mt-0.5 break-words font-serif font-medium transition group-hover:opacity-80" style="color:var(--ink)">{{ $r['title'] }}</h3>
                        </div>
                        @if (! empty($r['date']))
                            <span class="flex-none text-sm" style="color:var(--muted)">{{ \Illuminate\Support\Carbon::parse($r['date'])->format('M Y') }}</span>
                        @endif
                    </a>
                @endforeach
            </div>
        @endif
    </div>
</div>
