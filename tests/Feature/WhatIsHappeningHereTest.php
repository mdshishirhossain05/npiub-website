<?php

use App\Models\Event;
use App\Models\News;
use App\Models\Notice;
use App\Models\SiteSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * The section that is supposed to say what is going on here.
 *
 * Four things were measured on the built page before any of this changed.
 *
 * The heading read "News & Events" and there were no events: every event in
 * the database is dated before today, and the events page itself files all
 * three under "Past events", so the strip rendered nothing and the heading
 * named something the section did not have.
 *
 * The feature photograph at 390px is a 354x340 tile and the caption over it
 * was 328px — 96% of it. The cause was one number: the headline was 2rem at
 * every width, so a 32px serif headline in a 354px box ran to five lines.
 *
 * The category badge printed the word "News" on the feature and on all four
 * rows beside it. Legacy articles nearly all carry "all" or "general", and
 * the label mapped every one of those to "News": five badges, no
 * information, in the colour that is supposed to mark the one thing on a row
 * worth noticing.
 *
 * And notices had no list anywhere on the home page. They appeared in the
 * strip under the hero, one at a time, and nowhere else — on a university
 * site in this country the notice board is the most-visited thing there is.
 */
/**
 * The slug carries the category because News soft-deletes: a row removed in
 * a test keeps its slug in the unique index, so reusing one fails on the
 * second insert rather than on anything this file is about.
 */
function aPublishedArticle(string $category = 'general', int $daysOld = 1): News
{
    return News::create([
        'title' => 'Convocation held at NPI University of Bangladesh',
        'slug' => 'convocation-held-'.$category,
        'excerpt' => 'x',
        'content' => 'x',
        'category' => $category,
        'status' => 'published',
        // published_at is a date column, so two articles made "now" sort
        // against each other by nothing at all. Days apart, the feature and
        // the row beside it are decided rather than observed.
        'published_at' => now()->subDays($daysOld),
    ]);
}

function aPublishedNotice(string $slug, string $title, bool $important = false): Notice
{
    return Notice::create([
        'title' => $title,
        'slug' => $slug,
        'description' => 'x',
        'category' => 'exam',
        'notice_date' => now()->subDays(2),
        'is_important' => $important,
        'status' => 'published',
    ]);
}

it('names the section after what is actually under it', function () {
    aPublishedArticle();

    // News alone.
    expect($this->get('/')->getContent())->toContain('>News</h2>');

    // News and notices. Four, because the strip above takes turns through
    // the first three and the board — what the heading counts — starts after
    // them.
    foreach (['exam-routine', 'fee-deadline', 'library-hours', 'convocation'] as $slug) {
        aPublishedNotice($slug, ucfirst(str_replace('-', ' ', $slug)));
    }

    expect($this->get('/')->getContent())->toContain('News &amp; Notices');

    // And all three, once there is an event still to come. The one in the
    // database is in the past, which is exactly why the heading was wrong.
    Event::create([
        'title' => 'Open house',
        'slug' => 'open-house',
        'description' => 'x',
        'starts_at' => now()->addWeek(),
        'status' => 'published',
    ]);

    expect($this->get('/')->getContent())->toContain('News, Notices &amp; Events');
});

it('leaves a title set in the admin alone', function () {
    aPublishedArticle();

    SiteSetting::updateOrCreate(
        ['group' => 'home', 'key' => 'news_title'],
        ['value' => 'From the Campus']
    );

    expect($this->get('/')->getContent())->toContain('From the Campus');
});

it('puts the notices on the page as a list, not only as a banner', function () {
    aPublishedArticle();

    // Five, four of them flagged. The strip takes turns through the first
    // three — flagged ones lead — and the board shows the rest, so the
    // board still carries one flagged notice and its mark. With three or
    // fewer flagged, the last assertion here would be testing nothing.
    $flagged = collect(['exam-routine', 'results-published', 'admit-cards', 'class-test'])
        ->map(fn ($slug) => aPublishedNotice($slug, ucfirst(str_replace('-', ' ', $slug)), true));
    $ordinary = aPublishedNotice('fee-deadline', 'Tuition fee payment deadline');

    $html = $this->get('/')->assertOk()->getContent();

    expect($html)->toContain('class="nb-grid"')
        ->and($html)->toContain('Notice Board')
        ->and($html)->toContain(url('/notices/'.$ordinary->slug));

    $board = substr($html, strpos($html, 'nb-grid'));
    $board = substr($board, 0, strpos($board, '</section>'));

    $flaggedOnBoard = $flagged->filter(fn ($n) => str_contains($board, '/notices/'.$n->slug));

    expect($board)->toContain($ordinary->slug)
        // Three of the four flagged ones are in the strip, not repeated here.
        ->and($flaggedOnBoard)->toHaveCount(1)
        // The importance mark the notices index already prints.
        ->and($board)->toContain('• Important');
});

it('builds the board from the row the notices index already uses', function () {
    // A second definition of the same row would drift from this one, and
    // this one is the better of the two: it carries the date, the category,
    // the importance mark, the attachment's format and size, and a two-line
    // clamp on the title.
    $view = file_get_contents(resource_path('views/pages/home.blade.php'));

    expect($view)->toContain('<x-cards.notice-item :notice="$n" />')
        ->and(file_exists(resource_path('views/components/cards/notice-item.blade.php')))->toBeTrue();
});

it('asks for the attachments in one query rather than one per notice', function () {
    // The shared row calls getFirstMedia('attachment'), which is six more
    // queries on a page that renders six notices.
    expect(file_get_contents(app_path('Http/Controllers/HomeController.php')))
        ->toContain("Notice::query()->where('status', 'published')->with('media')");
});

it('prints a category only where it says something the date does not', function () {
    aPublishedArticle('general');
    $html = $this->get('/')->assertOk()->getContent();

    // "general" is not a subject, so the feature carries its date alone.
    expect($html)->not->toContain('<div class="cat">News · ')
        ->and($html)->not->toContain('<b>News</b>');

    // A category that names something is still printed — on the feature,
    // and on a row beside it.
    News::query()->forceDelete();
    aPublishedArticle('research', 1);
    aPublishedArticle('scholarship', 5);

    $html = $this->get('/')->assertOk()->getContent();

    expect($html)->toContain('<div class="cat">Research · ')
        ->and($html)->toContain('<b>Scholarship</b>');
});

it('steps the feature headline down instead of holding 2rem at every width', function () {
    // Measured after the build: 32px at 1440, 25px at 1024, 22px at 768 and
    // below. The caption over the photograph goes from 96% of the tile at
    // 390px to 53%, and nothing is cut — a four-line clamp, not three,
    // because three took a line off the live Bengali headline.
    $css = file_get_contents(base_path('resources/css/app.css'));

    expect($css)->toContain('.feat h3 { font-size: clamp(1.35rem, 2.4vw, 2rem);')
        ->and($css)->toContain('-webkit-line-clamp: 4')
        ->and($css)->toContain('.feat { grid-row: auto; min-height: 400px; }');
});

it('rules the board off evenly in two columns and in one', function () {
    // The shared row carries Tailwind's first:border-t-0, which in a
    // two-column grid clears the rule above the first cell and leaves it
    // above the second.
    $css = file_get_contents(base_path('resources/css/app.css'));

    expect($css)->toContain('.nb-grid > a:nth-child(2) { border-top-width: 0; }')
        ->and($css)->toMatch('/@media \(max-width: 760px\) \{\s*\.nb-grid \{ grid-template-columns: 1fr; \}\s*\.nb-grid > a:nth-child\(2\) \{ border-top-width: 1px; \}/');
});
