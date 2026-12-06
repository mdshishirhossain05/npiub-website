<x-layouts.app :title="$article->seoTitle().' — '.config('app.name')" :description="$article->seoDescription()"
    :ogImage="$article->getFirstMediaUrl('cover') ?: null" ogType="article">
    @push('schema')
        <script type="application/ld+json">
        {!! json_encode([
            '@context' => 'https://schema.org',
            '@type' => 'NewsArticle',
            'headline' => $article->title,
            'datePublished' => optional($article->published_at)->toAtomString(),
            'author' => ['@type' => 'Organization', 'name' => $article->author_name ?: config('app.name')],
            'publisher' => ['@type' => 'Organization', 'name' => config('app.name')],
            'mainEntityOfPage' => url()->current(),
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}
        </script>
    @endpush
    <article class="wrap-read page">
        <x-ui.breadcrumbs :items="[['label' => 'News', 'url' => url('/news')], ['label' => $article->title]]" />

        <header class="article-opening">
        <x-ui.article-head
            :title="$article->title"
            :category="\App\Support\CategoryLabel::for($article->category)"
            :date="$article->published_at?->format('F j, Y')"
            :minutes="\App\Support\ReadingTime::minutes($article->content)"
            :author="$article->author_name"
            :author-info="$article->author_info"
            :cover="$article->getFirstMediaUrl('cover') ?: null"
            :standfirst="$article->excerpt" />
        </header>

        <div class="prose prose-academic prose-reading mt-9 max-w-none">
            {!! $article->content !!}
        </div>

        <x-ui.article-foot
            :author="$article->author_name"
            :author-info="$article->author_info"
            :back-url="url('/news')"
            back-label="All news" />

        @if ($related->isNotEmpty())
            <div class="mt-16 border-t pt-10" style="border-color:var(--line)">
                <h2 class="mb-6 font-serif text-xl font-semibold tracking-tight" style="color:var(--ink)">Related stories</h2>
                <div class="grid gap-8 sm:grid-cols-3">
                    {{-- $story, not $article: the loop variable was shadowing
                         the article this page is about, and anything added
                         below it would have described the last related one. --}}
                    @foreach ($related as $story)
                        <x-cards.news-card :article="$story" />
                    @endforeach
                </div>
            </div>
        @endif
    </article>
</x-layouts.app>
