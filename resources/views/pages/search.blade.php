<x-layouts.app :title="'Search — '.config('app.name')">
    <x-ui.page-hero title="Search" eyebrow="Find" :breadcrumbs="[['label' => 'Search']]" />

    <section class="wrap-read page">
        <livewire:site-search />
    </section>
</x-layouts.app>
