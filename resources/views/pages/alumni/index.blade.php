<x-layouts.app :title="'Alumni — '.config('app.name')" description="Graduates of NPI University of Bangladesh and where their degrees have taken them — in industry, research, teaching and public service.">
    <x-ui.page-hero section="alumni" title="Alumni" eyebrow="Our Graduates" :breadcrumbs="[['label' => 'Alumni']]"
        intro="Meet the graduates carrying the NPIUB name into the world." />

    <section class="wrap page">
        {{-- Filters --}}
        @if ($years->isNotEmpty() || $departments->isNotEmpty())
            <x-ui.filter-bar>
                @if ($departments->isNotEmpty())
                    <x-ui.filter-select label="Department" param="dept" :current="$dept"
                        all="All departments"
                        :options="\App\Support\CategoryLabel::map($departments)" />
                @endif
                @if ($years->isNotEmpty())
                    <x-ui.filter-select label="Year" param="year" :current="$year"
                        all="All years"
                        :options="$years->mapWithKeys(fn ($y) => [$y => $y])->all()" />
                @endif
            </x-ui.filter-bar>
        @endif

        @if ($alumni->isNotEmpty())
            <h2 class="sr-only">Alumni profiles</h2>
            <div class="alumni-register">
                @foreach ($alumni as $person)
                    @php $role = $person->current_position ?: trim(collect([$person->designation, $person->company])->filter()->implode(', ')); @endphp
                    <a href="{{ url('/alumni/'.$person->slug) }}" class="alumni-record group">
                        <div class="framed" style="aspect-ratio:4/5"><x-ui.image-frame :src="\App\Support\Picture::from($person, 'photo', 'thumb')" :alt="$person->name" ratio="aspect-4/5" :grayscale="true" /></div>
                        <div class="mt-4">
                            <h3 class="font-serif text-lg font-semibold tracking-tight" style="color:var(--ink)">{{ $person->name }}</h3>
                            <p class="mt-1 text-sm" style="color:var(--muted)">{{ $role ?: 'Alumnus' }}</p>
                            <p class="mt-0.5 text-xs" style="color:var(--gold)">{{ collect([$person->batch ? 'Batch '.$person->batch : null, $person->graduation_year ? 'Class of '.$person->graduation_year : null])->filter()->implode(' · ') }}</p>
                        </div>
                    </a>
                @endforeach
            </div>
            <div class="mt-12">{{ $alumni->links() }}</div>
        @else
            <p class="text-center" style="color:var(--muted)">Alumni profiles coming soon.</p>
        @endif
    </section>
</x-layouts.app>
