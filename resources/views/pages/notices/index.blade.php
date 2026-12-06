<x-layouts.app :title="'Notices — '.config('app.name')" description="Latest notices and announcements from NPI University of Bangladesh.">
    <x-ui.page-hero section="notices" title="Notices" eyebrow="Notice Board" :breadcrumbs="[['label' => 'Notices']]"
        intro="Official announcements, examination schedules, and important updates." />

    <section class="notice-register wrap-read page">
        {{-- Filters --}}
        <x-ui.filter-bar>
            <x-ui.filter-search param="q" placeholder="Search notices…" />
            <x-ui.filter-select label="Category" param="category" :current="request('category')"
                all="All categories"
                :options="\App\Support\CategoryLabel::map($categories)" />
        </x-ui.filter-bar>

        <h2 class="sr-only">Notices</h2>

        {{-- Landmarks, because an unbroken run of dated rows answers "is
             there anything from this year" only by being read.

             Two kinds, because the list is sorted important-first and then
             by date: the important ones form a run at the top that is not
             in chronological order, so they get a heading of their own and
             keep their year on the row. Everything after them is strictly
             by date and takes a year heading each time it crosses one. --}}
        @php
            $runningYear = null;
            $pinnedHeading = false;
        @endphp
        @forelse ($notices as $notice)
            @if ($notice->isPinned())
                @unless ($pinnedHeading)
                    @php $pinnedHeading = true; @endphp
                    <div class="nyear nyear--pin">Important</div>
                @endunless
            @else
                @php $year = $notice->notice_date?->format('Y'); @endphp
                @if ($year && $year !== $runningYear)
                    @php $runningYear = $year; @endphp
                    <div class="nyear">{{ $year }}</div>
                @endif
            @endif
            <x-cards.notice-item :notice="$notice" :show-year="$notice->isPinned()" />
        @empty
            <x-site.empty
                title="No notices found"
                note="Nothing matches the filters above. Clear them to see every notice the university has published."
                :action="url('/notices')"
                action-label="Show all notices" />
        @endforelse

        <div class="mt-10">{{ $notices->links() }}</div>
    </section>
</x-layouts.app>
