<x-layouts.app title="All public pages — NPI University of Bangladesh">
    <x-ui.page-hero title="All public pages" :breadcrumbs="[['label' => 'Site directory', 'url' => route('navigation.directory')], ['label' => 'All public pages']]" />
    <section class="wrap page public-index">
        <form class="programme-finder" method="get" action="{{ route('navigation.pages') }}" role="search">
            <label for="index-query">Find a page<input id="index-query" type="search" name="q" maxlength="200" value="{{ $query }}" placeholder="Page title, name or subject"></label>
            <button class="btn-primary" type="submit">Search pages</button>
            @if ($query !== '')<a href="{{ route('navigation.pages') }}">Clear search</a>@endif
        </form>
        <p role="status">{{ $count }} {{ \Illuminate\Support\Str::plural('page', $count) }}{{ $query === '' ? '' : ' matching “'.$query.'”' }}</p>
        @forelse ($groups as $group => $entries)
            <details class="index-group" @if ($query !== '') open @endif>
                <summary>{{ $group }} <span>{{ $entries->count() }}</span></summary>
                <ul>
                    @foreach ($entries as $entry)
                        <li><a href="{{ $entry['loc'] }}">{{ $entry['title'] }}</a></li>
                    @endforeach
                </ul>
            </details>
        @empty
            <p>Try a shorter name or a department abbreviation.</p>
        @endforelse
    </section>
</x-layouts.app>
