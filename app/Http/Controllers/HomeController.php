<?php

namespace App\Http\Controllers;

use App\Models\Alumnus;
use App\Models\Department;
use App\Models\Event;
use App\Models\Faculty;
use App\Models\Feature;
use App\Models\GalleryImage;
use App\Models\News;
use App\Models\Notice;
use App\Models\Page;
use App\Models\Person;
use App\Models\Program;
use App\Models\Research;
use App\Models\SiteSetting;
use App\Models\Slider;
use App\Models\Stat;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(): View
    {
        return view('pages.home', [
            'sliders' => Slider::query()->where('is_active', true)->orderBy('sort_order')->get(),
            'heroImages' => $this->heroImages(),
            // with('album'): each tile on the home page links to the album its
            // photograph belongs to, so this is four more queries without it.
            'galleryImages' => GalleryImage::query()->with('album')->latest('id')->take(8)->get(),
            'alumni' => $this->alumniSpotlight(),
            'departments' => Department::query()->where('is_active', true)->orderBy('priority')->orderBy('name')->get(),
            'faculties' => Faculty::activeNav(),
            'stats' => $this->stats(),
            'features' => $this->features(),
            'welcome' => $this->welcome(),
            'programs' => Program::query()->where('is_active', true)->with('department')->orderBy('priority')->take(6)->get(),
            // with('media'): the home notice board prints each notice's
            // attachment — its format and its size — and the row asks for it
            // with getFirstMedia(), which is six more queries without this.
            // Nine: the strip takes turns through the first three, and the
            // board shows the next six, so no notice is printed twice and the
            // board is not left short by what the strip took. Important first,
            // so the strip opens on what the university most wants read.
            'notices' => Notice::query()->where('status', 'published')->with('media')
                ->pinnedFirst()->orderByDesc('notice_date')->take(9)->get(),
            // Featured article first (admin-pinned), then newest, so the large
            // home tile shows the pinned one and falls back to the latest.
            'news' => News::query()->where('status', 'published')
                ->orderByDesc('is_featured')->latest('published_at')->take(5)->get(),
            'research' => Research::query()->where('status', 'published')->latest('published_at')->take(3)->get(),
            'events' => Event::query()->where('status', 'published')->where('starts_at', '>=', now()->subDay())->orderBy('starts_at')->take(3)->get(),
            // Real leadership (transcribed from the previous site); photos load
            // from the imported People records by slug when available.
            'leaders' => $this->leaders(),
            // Board of Trustees chairman for the leadership messages section.
            'chairman' => $this->chairman(),
        ]);
    }

    /**
     * Alumni Spotlight — the 3 most recently added graduates always lead, then
     * up to 7 more chosen from the rest. The "more" set is shuffled with a seed
     * that only changes by the day, so the row stays fresh (a new mix each day)
     * without reshuffling on every page load. The pool is active alumni that
     * will render as a complete card (featured, or having a quote or a photo),
     * falling back to all active alumni if too few qualify.
     *
     * @return Collection<int, Alumnus>
     */
    private function alumniSpotlight(): Collection
    {
        $active = Alumnus::query()->where('is_active', true)->with('media')->get();

        // Only show cards that will actually look complete: a featured alumnus,
        // or one that has a quote or a photo. This keeps half-empty legacy
        // records (name only) out of the spotlight.
        $pool = $active->filter(fn (Alumnus $a) => $a->is_featured
            || filled($a->testimonial)
            || $a->getFirstMediaUrl('photo') !== '');

        // Never leave the section empty — fall back to all active alumni.
        if ($pool->count() < 3) {
            $pool = $active;
        }

        // Admin-controlled count (Homepage Text → Alumni spotlight). Curated:
        // featured alumni first, then the most recent — deterministic, no random.
        $count = (int) SiteSetting::get('home', 'alumni_count', 8);
        $count = max(3, min($count, 20));

        return $pool->sortByDesc('id')->sortByDesc('is_featured')->take($count)->values();
    }

    /**
     * The Board of Trustees chairman, shown alongside the Vice-Chancellor in
     * the homepage leadership section. Null when no trustee holds the role.
     *
     * @return array{name:string, position:string, quote:string, message:?string, link:string, photo:?string}|null
     */
    private function chairman(): ?array
    {
        $person = Person::query()
            ->where('type', Person::TYPE_TRUSTEE)
            ->where('is_active', true)
            ->whereRaw('LOWER(position) LIKE ?', ['%chairman%'])
            ->whereRaw('LOWER(position) NOT LIKE ?', ['%vice%'])
            ->orderBy('priority')->orderBy('name')
            ->first();

        return $person ? $this->personCard($person) : null;
    }

    /**
     * Shape a Person into the array the homepage leadership blocks expect.
     *
     * @return array{name:string, position:string, quote:string, message:?string, link:string, photo:?string}
     */
    private function personCard(Person $p): array
    {
        // The dedicated leadership-message page (VC / Chairman), if one features
        // this person. It is the single source of truth for the full message —
        // the home teaser links to it, and falls back to its text.
        $messagePage = Page::query()
            ->where('template', 'leadership-message')
            ->where('feature_person_id', $p->id)
            ->where('is_published', true)
            ->first();

        // Single source: the person's own leadership message. The home page
        // shows a short teaser of it; the full text lives on the message page.
        $homeMessage = trim(strip_tags((string) $p->home_message));
        $pageTeaser = $messagePage
            ? trim(strip_tags(preg_replace('/<h2\b.*?<\/h2>/is', '', (string) $messagePage->content)))
            : '';
        $teaser = Str::limit($homeMessage !== '' ? $homeMessage : $pageTeaser, 260);

        return [
            'name' => $p->name,
            'position' => $p->position,
            'quote' => trim((string) $p->home_quote) !== ''
                ? trim(strip_tags((string) $p->home_quote))
                : Str::limit(trim(strip_tags((string) $p->biography)), 220),
            'message' => $teaser !== '' ? $teaser : null,
            'link' => $messagePage ? url('/'.$messagePage->slug) : url('/offices/'.$p->slug),
            'photo' => $p->getFirstMediaUrl('photo') ?: null,
        ];
    }

    /**
     * Homepage statistics — from the admin-managed Stat records, with a
     * fallback that can only state things this site is able to verify.
     *
     * The stats table is empty, so what the home page has been publishing is
     * this fallback, and two of its four figures were invented here:
     *
     *     2,000+  Students
     *     50+     Faculty & Staff
     *
     * Neither came from the university. Their own live site, npiub.edu.bd,
     * carries a block called "NPIUB in Numbers", and it reads: Founded 2015,
     * Faculties 3, Regular Students 0, Faculty Members 0. The two counters
     * they have never filled in are exactly the two this fallback filled in
     * for them — in the largest numerals on the page, directly under the
     * hero, where a family deciding where to send someone will read them.
     * The database holds 28 faculty members, so "50+" was also close to
     * double the truth while a true count sat one query away.
     *
     * So the fallback counts rather than claims. Every figure below is either
     * read from this database or verified against the university's own site,
     * and a count of nothing is left out rather than rounded up to look
     * fuller. A student number cannot be made true here at all — there is no
     * student record in this system — so it is not shown until somebody at
     * the university enters it in the panel.
     *
     * @return array<int, array{value:int|string, suffix:string, label:string, icon:?string, count:bool}>
     */
    private function stats(): array
    {
        $stats = Stat::activeNav();

        if ($stats->isNotEmpty()) {
            return $stats->map(fn (Stat $s) => [
                'value' => $s->resolvedValue(),
                'suffix' => $s->suffix ?? '',
                'label' => $s->label,
                'icon' => $s->icon,
                'count' => $s->animate,
            ])->all();
        }

        // 2015 is the one figure here that is not a count. It is the founding
        // year the university states itself, on npiub.edu.bd, under "NPIUB in
        // Numbers" — not a number chosen in this file.
        $fallback = [
            ['value' => 2015, 'suffix' => '', 'label' => 'Founded', 'icon' => 'flag', 'count' => false],
        ];

        $counts = [
            ['count' => Department::where('is_active', true)->count(), 'label' => 'Departments', 'icon' => 'building-library'],
            ['count' => Person::where('type', Person::TYPE_FACULTY)->where('is_active', true)->count(), 'label' => 'Faculty Members', 'icon' => 'academic-cap'],
            ['count' => Alumnus::where('is_active', true)->count(), 'label' => 'Graduates', 'icon' => 'user-group'],
        ];

        foreach ($counts as $c) {
            if ($c['count'] > 0) {
                $fallback[] = ['value' => $c['count'], 'suffix' => '', 'label' => $c['label'], 'icon' => $c['icon'], 'count' => true];
            }
        }

        // A full-width band carrying a single number is not a plinth. On an
        // install with nothing in it yet, the section stays away entirely.
        return count($fallback) > 1 ? $fallback : [];
    }

    /**
     * Homepage "pillars" / highlights — from the admin-managed Feature records,
     * with a sensible fallback so the section is never empty on a fresh install.
     *
     * @return array<int, array{icon:?string, title:string, description:string}>
     */
    private function features(): array
    {
        $features = Feature::activeNav();

        if ($features->isEmpty()) {
            // No icons on the fallback.
            //
            // A cap, a beaker and a heart, one per column, is the row of
            // stock glyphs that reads as a template before anybody has read
            // the words — and these three were chosen here, by me, to fill
            // the slots. The university has entered no features of its own,
            // so what the live page shows is this list, icons included.
            //
            // The view already prints a numeral when a feature has no icon,
            // so leaving the icon out is the whole change: the fallback reads
            // as I, II, III in the university's own gold, and a feature the
            // panel does supply an icon for still shows it. Nothing is taken
            // away from the admin, which is why this is a controller change
            // and not a view one.
            return [
                ['icon' => null, 'title' => 'Rigorous Academics', 'description' => 'An industry-aligned curriculum taught by experienced educators and practitioners.'],
                ['icon' => null, 'title' => 'Modern Facilities', 'description' => 'Well-equipped laboratories, library and classrooms supporting hands-on, practical learning.'],
                ['icon' => null, 'title' => 'Values & Community', 'description' => 'Merit and need-based scholarships within a supportive, purpose-driven campus.'],
            ];
        }

        return $features->map(fn (Feature $f) => [
            'icon' => $f->icon,
            'title' => $f->title,
            'description' => $f->description,
        ])->all();
    }

    /**
     * Homepage "Welcome" text — editable from the Homepage Text admin page, with
     * hard-coded fallbacks so the section always reads well out of the box.
     *
     * @return array<string, string>
     */
    private function welcome(): array
    {
        return [
            'eyebrow' => SiteSetting::get('home', 'welcome_eyebrow', 'Welcome to NPIUB'),
            'lead' => SiteSetting::get('home', 'welcome_lead', 'A modern private university near Dhaka, dedicated to knowledge, character and national contribution.'),
            'body_1' => SiteSetting::get('home', 'welcome_body_1', 'Founded in 2015 in Manikganj, NPI University of Bangladesh brings together rigorous academics, experienced faculty and modern facilities to prepare graduates who lead and serve — across faculties of engineering, business and the arts.'),
            'body_2' => SiteSetting::get('home', 'welcome_body_2', 'Governed by a distinguished Board of Trustees and guided by its Syndicate and Academic Council, NPIUB is committed to academic integrity, innovation and enduring values.'),
        ];
    }

    /**
     * Real photographic hero images: prefer configured sliders, then fall back
     * to campus/convocation photos from the gallery, then recent news covers.
     *
     * @return array<int, string>
     */
    private function heroImages(): array
    {
        $fromSliders = Slider::query()->where('is_active', true)->orderBy('sort_order')->get()
            ->map(fn (Slider $s) => $s->getFirstMediaUrl('image'))
            ->filter()->values()->all();

        if (! empty($fromSliders)) {
            return array_slice($fromSliders, 0, 5);
        }

        $fromGallery = GalleryImage::query()->latest('id')->take(5)->get()
            ->map(fn (GalleryImage $g) => $g->getFirstMediaUrl('image', 'large') ?: $g->getFirstMediaUrl('image'))
            ->filter()->values()->all();

        if (! empty($fromGallery)) {
            return $fromGallery;
        }

        return News::query()->where('status', 'published')->latest('published_at')->take(5)->get()
            ->map(fn (News $n) => $n->getFirstMediaUrl('cover', 'large') ?: $n->getFirstMediaUrl('cover'))
            ->filter()->values()->all();
    }

    /**
     * University leadership (Chairman, Vice-Chancellor, …) straight from the
     * database, so the admin panel is the single source of truth and no name is
     * ever hard-coded. Their message (biography) is used as the pull-quote.
     *
     * @return array<int, array{name:string, position:string, quote:string, message:?string, link:string, photo:?string}>
     */
    private function leaders(): array
    {
        return Person::query()
            ->where('type', Person::TYPE_LEADERSHIP)
            ->where('is_active', true)
            ->orderBy('priority')->orderBy('name')
            ->get()
            ->map(fn (Person $p) => $this->personCard($p))
            ->all();
    }
}
