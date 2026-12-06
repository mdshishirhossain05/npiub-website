<?php

namespace App\Console\Commands;

use App\Models\Alumnus;
use App\Models\Department;
use App\Models\Download;
use App\Models\Event;
use App\Models\Feature;
use App\Models\GalleryAlbum;
use App\Models\MenuItem;
use App\Models\News;
use App\Models\Notice;
use App\Models\Page;
use App\Models\Person;
use App\Models\Program;
use App\Models\Research;
use App\Models\Slider;
use App\Models\Stat;
use App\Support\MediaDisk;
use App\Support\SectionPages;
use Illuminate\Console\Command;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Throwable;

/**
 * Walks the whole public site the way a visitor would and reports what they
 * would find. Read-only.
 *
 * Two kinds of finding, kept apart on purpose. A **fault** is a page that does
 * not load — the site is broken there and nobody can talk their way past it. A
 * **gap** is a page that loads but has nothing in it, which is a content
 * decision, not a bug.
 *
 * Written for the hour before somebody demonstrates this to a room. The tests
 * prove the code is right on invented data; this proves the site is right on
 * the real thing.
 */
class PreflightCheck extends Command
{
    protected $signature = 'npiub:preflight
        {--gaps : Also list pages that load but have nothing in them.}
        {--only= : Run one section only: pages, people, departments, articles or menu.}';

    protected $description = 'Load every public page and report anything broken. Read-only.';

    /** @var array<int, string> */
    private array $faults = [];

    /** @var array<int, string> */
    private array $gaps = [];

    private int $checked = 0;

    public function handle(Kernel $http): int
    {
        $this->info('NPIUB PREFLIGHT — loading every public page. Nothing is changed.');
        $this->newLine();

        $only = $this->option('only');
        $wanted = fn (string $section) => blank($only) || $only === $section;

        $wanted('pages') && $this->checkPages($http);
        $wanted('people') && $this->checkPeople($http);
        $wanted('departments') && $this->checkDepartments($http);
        $wanted('articles') && $this->checkArticles($http);
        $wanted('menu') && $this->checkMenu($http);

        if (blank($only)) {
            $this->checkUploadedFiles();
            $this->checkContentGaps();
        }

        $this->newLine();
        $this->components->info(sprintf('%d pages loaded.', $this->checked));

        if ($this->faults !== []) {
            $this->newLine();
            $this->components->error(count($this->faults).' page(s) did not load:');
            foreach ($this->faults as $fault) {
                $this->line('  '.$fault);
            }
        } else {
            $this->components->info('Every page loaded.');
        }

        if ($this->gaps !== []) {
            $this->newLine();

            if ($this->option('gaps')) {
                $this->components->warn(count($this->gaps).' page(s) load but have nothing on them:');
                foreach ($this->gaps as $gap) {
                    $this->line('  '.$gap);
                }
            } else {
                $this->components->warn(count($this->gaps).' page(s) load but have nothing on them. Run with --gaps to list them.');
            }
        }

        $this->newLine();
        $this->line($this->faults === []
            ? 'Nothing is broken. Anything above is content still to be written.'
            : 'Fix the faults above before showing the site.');

        return $this->faults === [] ? self::SUCCESS : self::FAILURE;
    }

    /**
     * Announces a section and, once it is done, how it went.
     *
     * Deliberately not $this->components->task(), which holds its output until
     * the closure returns: on shared hosting a long section can be stopped by
     * the execution-time limit, and a buffered run that is killed tells you
     * nothing at all about how far it got.
     */
    private function section(string $name, callable $work): void
    {
        $before = $this->checked;
        $faultsBefore = count($this->faults);

        $this->line('  '.$name.' …');
        $work();

        $this->line(sprintf(
            '  %s — %d loaded%s',
            $name,
            $this->checked - $before,
            count($this->faults) > $faultsBefore
                ? ', '.(count($this->faults) - $faultsBefore).' FAILED'
                : ''
        ));
    }

    private function visit(Kernel $http, string $url, string $describedAs): void
    {
        $this->checked++;

        try {
            $status = $http->handle(Request::create($url, 'GET'))->getStatusCode();
        } catch (Throwable $e) {
            $this->faults[] = sprintf('%-52s %s — %s', $url, $describedAs, Str::limit($e->getMessage(), 90));

            return;
        }

        if ($status >= 400) {
            $this->faults[] = sprintf('%-52s %s — returned %d', $url, $describedAs, $status);
        }
    }

    private function checkPages(Kernel $http): void
    {
        $this->section('Static and section pages', function () use ($http) {
            $fixed = [
                '/', '/academics', '/faculty', '/faculty/deans', '/administration', '/notices', '/news',
                '/events', '/research', '/alumni', '/galleries', '/downloads', '/contact', '/admissions',
                '/search',
            ];

            foreach ($fixed as $path) {
                $this->visit($http, $path, 'section page');
            }

            foreach (Page::query()->where('is_published', true)->get(['slug', 'title']) as $page) {
                // A section's heading row is not a page — its address is either
                // already in the list above or, in the deans' case, not an
                // address at all. See SectionPages::isHeading().
                if (SectionPages::isHeading((string) $page->slug) || in_array('/'.$page->slug, $fixed, true)) {
                    continue;
                }

                $this->visit($http, '/'.$page->slug, $page->title);
            }

        });
    }

    private function checkPeople(Kernel $http): void
    {
        $this->section('Profile pages', function () use ($http) {
            // Chunked: each profile renders media conversions and a full
            // layout, and holding every person in memory at once is what makes
            // this the section a small hosting plan gives up on.
            Person::query()->where('is_active', true)->chunkById(25, function ($people) use ($http) {
                foreach ($people as $person) {
                    $this->visit($http, $person->profileUrl(), $person->name);
                }
            });

        });
    }

    private function checkDepartments(Kernel $http): void
    {
        $this->section('Departments and programmes', function () use ($http) {
            foreach (Department::query()->where('is_active', true)->get(['slug', 'name']) as $department) {
                $this->visit($http, route('departments.show', $department->slug, false), $department->name);
            }

            // Through the named route: the path is "/programmes", and a check
            // that hardcodes its own guess reports a fault that is its own.
            foreach (Program::query()->where('is_active', true)->get(['slug', 'name']) as $program) {
                $this->visit($http, route('programs.show', $program->slug, false), $program->name);
            }

        });
    }

    private function checkArticles(Kernel $http): void
    {
        $this->section('Notices, news, events and galleries', function () use ($http) {
            foreach (Notice::query()->where('status', 'published')->get(['slug', 'title']) as $notice) {
                $this->visit($http, route('notices.show', $notice->slug, false), $notice->title);
            }

            foreach (News::query()->where('status', 'published')->get(['slug', 'title']) as $news) {
                $this->visit($http, route('news.show', $news->slug, false), $news->title);
            }

            foreach (GalleryAlbum::query()->get(['slug', 'title']) as $album) {
                $this->visit($http, route('gallery.show', $album->slug, false), $album->title);
            }

        });
    }

    private function checkMenu(Kernel $http): void
    {
        $this->section('Every link in the navigation', function () use ($http) {
            foreach (MenuItem::query()->get(['label', 'url']) as $item) {
                $url = (string) $item->url;

                // Off-site links and in-page anchors are not ours to verify.
                if (blank($url) || Str::startsWith($url, ['http://', 'https://', '#', 'mailto:', 'tel:'])) {
                    continue;
                }

                $this->visit($http, $url, 'menu: '.$item->label);
            }

        });
    }

    /**
     * Pages that load but say nothing. Not faults — somebody has yet to write
     * them — but a reviewer clicking through will find them, so they are worth
     * knowing about beforehand.
     */
    /**
     * Checks that every uploaded file can actually be fetched by a browser.
     *
     * A page walk cannot catch this. The page loads, the layout is right, and
     * where a photograph should be there is a set of initials — which is also
     * what a person with no photograph looks like. So the file is checked
     * where the truth is: the disk it was written to, and whether that disk has
     * a URL at all.
     *
     * A file stored on a disk the web cannot reach is a fault, not a gap.
     * Somebody uploaded it, the panel told them it was saved, and it is not on
     * the site.
     */
    private function checkUploadedFiles(): void
    {
        $this->line('  Uploaded files …');

        $unreachable = MediaDisk::unreachableDisks();
        $faultsBefore = count($this->faults);

        $stranded = Media::query()->whereIn('disk', $unreachable)->count();

        if ($stranded > 0) {
            $this->faults[] = sprintf(
                '%-52s %d uploaded file(s) sit on a disk with no public URL, so the site cannot show them. Run: php artisan npiub:fix-media',
                'uploads',
                $stranded
            );
        }

        $checked = 0;

        Media::query()->whereNotIn('disk', $unreachable)->chunkById(100, function ($items) use (&$checked) {
            foreach ($items as $media) {
                $checked++;

                if (MediaDisk::fileExists((string) $media->disk, $media->id.'/'.$media->file_name)) {
                    continue;
                }

                $this->faults[] = sprintf(
                    '%-52s %s is missing from the %s disk (%s #%s)',
                    'uploads',
                    $media->file_name,
                    $media->disk,
                    class_basename((string) $media->model_type),
                    $media->model_id
                );
            }
        });

        $this->line(sprintf(
            '  Uploaded files — %d checked%s',
            $checked + $stranded,
            count($this->faults) > $faultsBefore
                ? ', '.(count($this->faults) - $faultsBefore).' FAILED'
                : ''
        ));
    }

    private function checkContentGaps(): void
    {
        // A section's row holds its heading — title, eyebrow and standfirst —
        // and nothing else. What fills the page beneath is the list of notices,
        // or of people, or of downloads, drawn by that section's own template,
        // which never reads the content field and would not show it if it were
        // filled in. Reporting all thirteen as empty pages was this report
        // crying wolf: thirteen findings nobody could act on, in the one tool
        // somebody runs in the hour before showing the site to a room.
        foreach (Page::query()->where('is_published', true)->get(['slug', 'title', 'content']) as $page) {
            if (SectionPages::isHeading((string) $page->slug)) {
                continue;
            }

            if (blank(strip_tags((string) $page->content))) {
                $this->gaps[] = sprintf('%-52s %s — no text on the page', '/'.$page->slug, $page->title);
            }
        }

        $offices = Page::query()
            ->where('menu_group', Page::GROUP_OFFICES)
            ->where('slug', '!=', 'offices')
            ->where('is_published', true)
            ->get();

        foreach ($offices as $office) {
            if ($office->headPerson) {
                continue;
            }

            $staff = $office->staffPeople()->count();

            $this->gaps[] = sprintf(
                '%-52s %s — no office holder%s',
                '/'.$office->slug,
                $office->title,
                $staff > 0 ? ' ('.$staff.' staff listed)' : ' and nobody listed at all'
            );
        }

        // An office led by someone whose own title says they are the deputy.
        // Sometimes deliberate — an acting head while a post is vacant — but
        // the page will announce them as the office holder, so it is worth
        // being sure before a reviewer reads it that way.
        foreach ($offices as $office) {
            $head = $office->headPerson;

            if (! $head) {
                continue;
            }

            foreach (['deputy', 'assistant', 'acting', 'additional', 'in-charge', 'in charge'] as $rank) {
                if (preg_match('/\b'.preg_quote($rank, '/').'\b/i', (string) $head->position)) {
                    $this->gaps[] = sprintf(
                        '%-52s %s — held by %s, whose title reads "%s"',
                        '/'.$office->slug,
                        $office->title,
                        $head->name,
                        $head->position
                    );

                    break;
                }
            }
        }

        // A name in capitals sits oddly beside every other name on the site.
        // Not corrected here: some names really are written that way, and
        // rewriting somebody's own name is not a repair to make unasked.
        $shouting = Person::query()->where('is_active', true)->get()
            ->filter(fn (Person $p) => preg_match('/\p{L}/u', (string) $p->name)
                && $p->name === Str::upper($p->name));

        foreach ($shouting as $person) {
            $this->gaps[] = sprintf(
                '%-52s %s — written in capitals, unlike every other name',
                // The path only: profileUrl() builds an absolute address from
                // APP_URL, and a console run prints it as "http://localhost/…",
                // which reads as a fault in a report that has none.
                parse_url($person->profileUrl(), PHP_URL_PATH) ?: $person->profileUrl(),
                $person->name
            );
        }

        $withoutPhoto = Person::query()->where('is_active', true)->get()
            ->reject(fn (Person $p) => $p->getFirstMediaUrl('photo') !== '');

        if ($withoutPhoto->isNotEmpty()) {
            $this->gaps[] = sprintf(
                '%-52s %d active people have no photograph; their initials are shown instead',
                '(people)',
                $withoutPhoto->count()
            );
        }

        foreach (Department::query()->where('is_active', true)->get() as $department) {
            $programmes = Program::query()->where('department_id', $department->id)->where('is_active', true)->count();

            if ($programmes === 0) {
                $this->gaps[] = sprintf('%-52s %s — no programmes listed', route('departments.show', $department->slug, false), $department->name);
            }
        }

        $this->checkSectionsWithNothingInThem();
        $this->checkHiddenProfileSections();
        $this->checkHomepage();
    }

    /**
     * Listing pages that load perfectly and show nothing.
     *
     * These were the site's blind spot: a page with no rows renders its own
     * "nothing here yet" message rather than an error, so it passes every
     * check that only asks whether a page loaded. Somebody clicking through
     * before a presentation finds them all the same.
     */
    private function checkSectionsWithNothingInThem(): void
    {
        $sections = [
            ['/downloads', 'Forms & Downloads', Download::query()->count()],
            ['/alumni', 'Alumni', Alumnus::query()->count()],
            ['/research', 'Research', Research::query()->count()],
            ['/events', 'Events', Event::query()->where('status', 'published')->count()],
            ['/galleries', 'Galleries', GalleryAlbum::query()->count()],
            ['/notices', 'Notices', Notice::query()->where('status', 'published')->count()],
            ['/news', 'News', News::query()->where('status', 'published')->count()],
        ];

        foreach ($sections as [$path, $label, $count]) {
            if ($count === 0) {
                $this->gaps[] = sprintf('%-52s %s — the page loads but there is nothing on it', $path, $label);
            }
        }
    }

    /**
     * Profiles where the design is mostly hiding.
     *
     * Every one of these sections disappears when its field is empty, so a
     * profile with none of them filled renders as a name, a photograph and
     * very little else — which is not the page anybody was shown when the
     * design was approved.
     */
    private function checkHiddenProfileSections(): void
    {
        $sections = ['education', 'work_experience', 'publication_list', 'awards_list', 'memberships'];

        $people = Person::query()->where('is_active', true)->get();

        if ($people->isEmpty()) {
            return;
        }

        $bare = $people->filter(
            fn (Person $person) => collect($sections)->every(fn (string $field) => blank($person->getAttribute($field)))
        );

        if ($bare->isEmpty()) {
            return;
        }

        $this->gaps[] = sprintf(
            '%-52s %d of %d profiles show none of: %s',
            '(people)',
            $bare->count(),
            $people->count(),
            'academic background, experience, publications, awards, memberships'
        );
    }

    /**
     * The strips the home page is built from, each reported when it has nothing
     * to show. The page still renders — every one of these hides itself when
     * empty — but the home page is the first thing anybody sees, and a section
     * quietly missing from it is worth knowing about before they do.
     */
    private function checkHomepage(): void
    {
        $sections = [
            'the hero slider' => Slider::query()->where('is_active', true)->count(),
            'the statistics strip' => Stat::query()->where('is_active', true)->count(),
            'the "why NPIUB" features' => Feature::query()->where('is_active', true)->count(),
            'the programmes on offer' => Program::query()->where('is_active', true)->count(),
            'latest notices' => Notice::query()->where('status', 'published')->count(),
            'latest news' => News::query()->where('status', 'published')->count(),
            'upcoming events' => Event::query()->where('status', 'published')
                ->where('starts_at', '>=', now()->subDay())->count(),
            'university leadership' => Person::query()->where('type', Person::TYPE_LEADERSHIP)
                ->where('is_active', true)->count(),
        ];

        foreach ($sections as $name => $count) {
            if ($count === 0) {
                $this->gaps[] = sprintf('%-52s home page: %s is empty', '/', $name);
            }
        }
    }
}
