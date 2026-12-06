<x-layouts.app :title="$heading.' — '.config('app.name')" :description="$intro">
    <x-ui.page-hero :section="$section" :title="$heading" :eyebrow="$eyebrow" :intro="$intro"
        :breadcrumbs="[['label' => 'Academics', 'url' => url('/academics')], ['label' => $heading]]" />

    <section class="wrap page">
        {{-- An adviser's card used to stand centred above the deans here. The
             owner has asked for this page to be the deans and nothing else:
             the Advisory Body has a page of its own, with the Chief Advisor
             at the head of it, and a second place for one adviser to appear
             made the page's own subject the smaller half of it.

             The component that drew it is deleted rather than left lying
             about. Keeping it was the first instinct, and this repository
             already has a rule against that with a reason attached: an unused
             component is a thing a future editor can read, copy, and spread a
             pattern the site stopped using. NothingHereIsUnusedTest caught
             it. --}}
        <livewire:faculty-directory :role="$role" />
    </section>
</x-layouts.app>
