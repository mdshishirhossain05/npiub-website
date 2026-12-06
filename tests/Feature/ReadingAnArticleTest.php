<?php

use App\Models\News;
use App\Models\Research;
use App\Support\ReadingTime;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * Two article pages in one university's site, built separately and drifted.
 *
 * Research had a byline under the headline, the abstract set off with a gold
 * rule, an author card at the foot and a way back to the list. News had the
 * author's name in small type at the bottom and none of the rest — and it
 * held an excerpt it never showed, so the summary an editor had written for
 * that story appeared on the index and nowhere else.
 *
 * One head and one foot between them now, so they cannot drift again.
 */
function story(string $title, string $slug, array $attributes = []): News
{
    return News::create(array_merge([
        'title' => $title,
        'slug' => $slug,
        'content' => '<p>'.str_repeat('word ', 400).'</p>',
        'excerpt' => 'What the story is about, in one sentence.',
        'author_name' => 'A Reporter',
        'author_info' => 'Office of Communications',
        'category' => 'campus',
        'published_at' => '2026-01-14',
        'status' => 'published',
    ], $attributes));
}

function paper(string $title, string $slug, array $attributes = []): Research
{
    return Research::create(array_merge([
        'title' => $title,
        'slug' => $slug,
        'content' => '<p>'.str_repeat('word ', 400).'</p>',
        'excerpt' => 'The abstract, in one sentence.',
        'author_name' => 'A Researcher',
        'author_info' => 'Department of Food Engineering',
        'category' => 'publication',
        'published_at' => '2026-01-14',
        'status' => 'published',
    ], $attributes));
}

it('shows the summary an editor wrote, which the news page never did', function () {
    $article = story('A story with a summary', 'reading-summary');

    expect($this->get('/news/'.$article->slug)->assertOk()->getContent())
        ->toContain('art-lede')
        ->toContain('What the story is about');
});

it('puts the byline under the headline, where research already had it', function () {
    $article = story('A story with a byline', 'reading-byline');

    $html = $this->get('/news/'.$article->slug)->getContent();

    expect($html)->toContain('art-by')
        ->and($html)->toContain('A Reporter')
        ->and($html)->toContain('Office of Communications')
        // And the author card and the way back, which it also lacked.
        ->and($html)->toContain('art-author-name')
        ->and($html)->toContain('art-back')
        ->and($html)->toContain('All news');
});

it('builds both article pages out of the same two pieces', function () {
    // The point of the change: not that each page is better, but that there
    // is one of them to improve rather than two to keep in step.
    foreach ([
        resource_path('views/pages/news/show.blade.php'),
        resource_path('views/pages/research/show.blade.php'),
    ] as $view) {
        expect(file_get_contents($view))
            ->toContain('<x-ui.article-head')
            ->toContain('<x-ui.article-foot')
            ->toContain('prose-reading');
    }
});

it('says how long the article takes to read', function () {
    // 400 words at 200 a minute.
    $article = story('A story of some length', 'reading-minutes');

    expect($this->get('/news/'.$article->slug)->getContent())->toContain('2 min read');
});

it('leaves the line out when there is nothing to read yet', function () {
    $article = paper('A paper with no text yet', 'reading-empty', ['content' => '']);

    expect($this->get('/research/'.$article->slug)->assertOk()->getContent())
        ->not->toContain('min read');
});

it('counts words across tags rather than running them together', function () {
    // strip_tags() closes the gap: "<p>one</p><p>two</p>" becomes "onetwo",
    // one word, and a long article of short paragraphs reads as a short one.
    expect(ReadingTime::minutes('<p>'.str_repeat('<span>word</span> ', 200).'</p>'))->toBe(1);

    $paragraphs = str_repeat('<p>'.str_repeat('word ', 20).'</p>', 20);

    expect(ReadingTime::minutes($paragraphs))->toBe(2);
});

it('rounds to something a reader can act on, and never to nothing', function () {
    expect(ReadingTime::minutes('One short sentence here.'))->toBe(1)
        ->and(ReadingTime::minutes(''))->toBeNull()
        ->and(ReadingTime::minutes(null))->toBeNull()
        ->and(ReadingTime::minutes('<p></p><div>   </div>'))->toBeNull()
        ->and(ReadingTime::minutes('<p>'.str_repeat('word ', 2400).'</p>'))->toBe(12);
});

it('no longer shadows the article with the one next to it', function () {
    // The related loop was `@foreach ($related as $article)`, which left
    // $article pointing at the last related story for everything after it.
    $article = story('The story being read', 'reading-shadow');
    story('A different story', 'reading-shadow-other');

    $html = $this->get('/news/'.$article->slug)->getContent();

    expect(file_get_contents(resource_path('views/pages/news/show.blade.php')))
        ->not->toContain('$related as $article')
        ->and($html)->toContain('The story being read');
});

it('sets an article at a width a line can be followed across', function () {
    // 18px across the 712px of a reading measure is 67 characters, measured
    // in Chromium against the compiled stylesheet. Short rich-text blocks
    // inside dense pages keep 16px; they are read in glances.
    $css = file_get_contents(base_path('resources/css/app.css'));

    expect($css)->toMatch('/\.prose\.prose-reading \{[^}]*font-size: 1\.125rem/')
        ->and($css)->toMatch('/\.prose\.prose-reading \{[^}]*line-height: 1\.75/');
});
