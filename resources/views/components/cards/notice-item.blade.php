{{-- showYear false where the list already carries a year landmark above the
     row, so the column does not repeat it down the whole page. --}}
@props(['notice', 'showYear' => true])

<a href="{{ url('/notices/'.$notice->slug) }}"
   class="group flex items-baseline gap-5 border-t py-5 transition first:border-t-0" style="border-color:var(--line)">
    <div class="w-24 flex-none">
        <div class="font-serif text-sm font-semibold tracking-tight" style="color:var(--ink)">{{ $notice->notice_date?->format('d M') }}</div>
        @if ($showYear)
            <div class="text-xs" style="color:var(--muted)">{{ $notice->notice_date?->format('Y') }}</div>
        @endif
    </div>
    <div class="min-w-0 flex-1">
        {{-- flex-wrap: the category, the importance mark and the attachment
             together run past a 320px screen, and a row that cannot wrap
             takes the page with it. --}}
        <div class="mb-1 flex flex-wrap items-center gap-x-2 gap-y-1 text-xs uppercase tracking-wider" style="color:var(--muted)">
            <span>{{ \App\Support\CategoryLabel::for($notice->category) }}</span>
            @if ($notice->isPinned())
                <span class="font-semibold" style="color:var(--crimson)">• Important</span>
            @endif
            @php $attachment = $notice->getFirstMedia('attachment'); @endphp
            @if ($attachment)
                {{-- "File" told a reader nothing they could act on. The format
                     and the size are what decides whether to open it here or
                     wait until there is a desktop to hand. --}}
                <span class="inline-flex items-center gap-1 font-medium" style="color:var(--green)">
                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21.44 11.05l-9.19 9.19a5 5 0 0 1-7.07-7.07l9.19-9.19a3.5 3.5 0 0 1 4.95 4.95l-9.2 9.19a2 2 0 0 1-2.83-2.83l8.49-8.48"/></svg>
                    {{ \App\Support\FileKind::label($attachment->file_name) ?: 'File' }}
                    <span class="normal-case">{{ $attachment->humanReadableSize }}</span>
                </span>
            @endif
        </div>
        <h3 class="line-clamp-2 text-base font-medium transition group-hover:opacity-80" style="color:var(--ink)">{{ $notice->title }}</h3>
    </div>
    <svg class="mt-1 h-4 w-4 flex-none transition group-hover:translate-x-1" style="color:var(--muted)" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
</a>
