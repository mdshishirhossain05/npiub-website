<x-layouts.app :title="$article->seoTitle().' — '.config('app.name')" :description="$article->seoDescription()"
    :ogImage="$article->getFirstMediaUrl('cover') ?: null" ogType="article">
    @push('schema')
        <script type="application/ld+json">
        {!! json_encode([
            '@context' => 'https://schema.org',
            '@type' => 'ScholarlyArticle',
            'headline' => $article->title,
            'abstract' => $article->excerpt,
            'datePublished' => optional($article->published_at)->toAtomString(),
            'author' => ['@type' => 'Person', 'name' => $article->author_name ?: config('app.name')],
            'publisher' => ['@type' => 'Organization', 'name' => config('app.name')],
            'mainEntityOfPage' => url()->current(),
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}
        </script>
    @endpush

    <article class="wrap-read page">
        <x-ui.breadcrumbs :items="[['label' => 'Research', 'url' => url('/research')], ['label' => $article->title]]" />

        <header class="article-opening">
        <x-ui.article-head
            :title="$article->title"
            :category="\App\Support\CategoryLabel::for($article->category ?: 'Research')"
            :date="$article->published_at?->format('F j, Y')"
            :minutes="\App\Support\ReadingTime::minutes($article->content)"
            :author="$article->author_name"
            :author-info="$article->author_info"
            :cover="$article->getFirstMediaUrl('cover') ?: null"
            :standfirst="$article->excerpt" />
        </header>

        <div class="prose prose-academic prose-reading mt-8 max-w-none">
            {!! $article->content ?: '<p>The full text of this publication will be available soon.</p>' !!}
        </div>

        <x-ui.article-foot
            :author="$article->author_name"
            :author-info="$article->author_info"
            :back-url="url('/research')"
            back-label="All research & publications" />

        @if ($related->isNotEmpty())
            <div class="mt-16 border-t pt-10" style="border-color:var(--line)">
                <h2 class="mb-6 font-serif text-xl font-semibold tracking-tight" style="color:var(--ink)">Related research</h2>
                <div class="publication-list">
                    @foreach ($related as $item)
                        <x-cards.research-card :article="$item" />
                    @endforeach
                </div>
            </div>
        @endif
    </article>
</x-layouts.app>
