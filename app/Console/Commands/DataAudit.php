<?php

namespace App\Console\Commands;

use App\Models\Alumnus;
use App\Models\Department;
use App\Models\Event;
use App\Models\Faculty;
use App\Models\News;
use App\Models\Notice;
use App\Models\Page;
use App\Models\Person;
use App\Models\Program;
use App\Models\Research;
use App\Models\SiteSetting;
use App\Support\NameKey;
use App\Support\SectionPages;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Read-only health check for the whole content database. Prints each content
 * type with counts and flags likely problems (duplicates, junk, missing or
 * mis-entered fields, orphans) so they can be cleaned up. Makes no changes
 * whatsoever — safe to run against any environment.
 */
class DataAudit extends Command
{
    protected $signature = 'npiub:audit';

    protected $description = 'Read-only, comprehensive audit of all content (flags errors, gaps, duplicates). Changes nothing.';

    /** @var array<int, string> */
    private array $issues = [];

    public function handle(): int
    {
        $this->info('NPIUB DATA AUDIT — read-only, nothing is changed.');
        $this->newLine();

        $this->auditDepartments();
        $this->auditPrograms();
        $this->auditFaculties();
        $this->auditPeople();
        $this->auditContent();
        $this->auditAlumni();
        $this->auditPages();
        $this->auditSettings();

        $this->newLine();
        $this->line('=== ISSUES SUMMARY ('.count($this->issues).') ===');
        if (empty($this->issues)) {
            $this->info('  ✔ No problems detected.');
        } else {
            foreach ($this->issues as $issue) {
                $this->warn('  ⚠ '.$issue);
            }
        }

        $this->newLine();
        $this->info('Done. Paste this whole output back so the fixes can be planned.');

        return self::SUCCESS;
    }

    private function flag(string $message): void
    {
        $this->issues[] = $message;
    }

    private function auditDepartments(): void
    {
        $this->line('=== DEPARTMENTS ===');
        $departments = Department::withTrashed()->orderBy('id')->get();

        $rows = $departments->map(fn (Department $d) => [
            $d->id, Str::limit($d->name, 32), $d->slug, $d->faculty_id ?? '—',
            $d->is_active ? 'yes' : 'NO',
            Program::where('department_id', $d->id)->count(),
            Person::where('department_id', $d->id)->count(),
            $d->deleted_at ? 'TRASHED' : '',
        ])->all();
        $this->table(['ID', 'Name', 'Slug', 'Fac', 'Active', 'Progs', 'People', 'State'], $rows);

        $live = $departments->whereNull('deleted_at');
        foreach ($live->groupBy(fn (Department $d) => Str::lower(trim((string) $d->name))) as $name => $group) {
            if ($group->count() > 1) {
                $this->flag('Dept duplicate name "'.$name.'" → IDs '.$group->pluck('id')->implode(', '));
            }
        }
        $junk = ['home', 'homepage', 'main', 'general', 'default', 'test', 'demo'];
        foreach ($live as $d) {
            if (in_array(Str::lower(trim((string) $d->name)), $junk, true)) {
                $this->flag('Dept junk-looking: #'.$d->id.' "'.$d->name.'"');
            }
            if (blank($d->slug)) {
                $this->flag('Dept #'.$d->id.' "'.$d->name.'" has no slug');
            }
            if (blank($d->faculty_id)) {
                $this->flag('Dept #'.$d->id.' "'.$d->name.'" is not linked to a faculty');
            }
        }
    }

    private function auditPrograms(): void
    {
        $this->newLine();
        $this->line('=== PROGRAMMES ===');
        $programs = Program::query()->withTrashed()->with('department')->orderBy('department_id')->get();

        $rows = $programs->map(fn (Program $p) => [
            $p->id, Str::limit($p->name, 40), $p->slug,
            $p->department?->name ?? '— (none)', $p->level ?: '—', $p->is_active ? 'yes' : 'NO',
        ])->all();
        $this->table(['ID', 'Name', 'Slug', 'Department', 'Level', 'Active'], $rows);

        foreach ($programs->groupBy('slug') as $slug => $group) {
            if ($group->count() > 1) {
                $this->flag('Programme duplicate slug "'.$slug.'" → IDs '.$group->pluck('id')->implode(', '));
            }
        }
        foreach ($programs->whereNull('deleted_at') as $p) {
            if (blank($p->department_id)) {
                $this->flag('Programme #'.$p->id.' "'.Str::limit($p->name, 30).'" has no department');
            }
            if (blank($p->level)) {
                $this->flag('Programme #'.$p->id.' "'.Str::limit($p->name, 30).'" has no level');
            }
            if (blank($p->overview)) {
                $this->flag('Programme #'.$p->id.' "'.Str::limit($p->name, 30).'" has no overview text');
            }
        }
    }

    private function auditFaculties(): void
    {
        $this->newLine();
        $this->line('=== FACULTIES ===');
        $faculties = Faculty::query()->withCount('departments')->orderBy('priority')->get();

        $rows = $faculties->map(fn (Faculty $f) => [
            $f->id, Str::limit($f->name, 34), $f->slug,
            $f->dean_person_id ? 'yes' : 'NO', $f->departments_count, $f->is_active ? 'yes' : 'NO',
        ])->all();
        $this->table(['ID', 'Name', 'Slug', 'Dean', 'Depts', 'Active'], $rows);

        foreach ($faculties as $f) {
            if ($f->departments_count === 0) {
                $this->flag('Faculty #'.$f->id.' "'.$f->name.'" has no departments');
            }
        }
    }

    private function auditPeople(): void
    {
        $this->newLine();
        $this->line('=== PEOPLE (by type) ===');
        foreach ([Person::TYPE_FACULTY, Person::TYPE_OFFICER, Person::TYPE_LEADERSHIP, Person::TYPE_ADVISER, Person::TYPE_TRUSTEE] as $type) {
            $this->line('  '.str_pad($type, 12).': '.Person::where('type', $type)->count());
        }

        $noType = Person::whereNull('type')
            ->orWhereNotIn('type', [Person::TYPE_FACULTY, Person::TYPE_OFFICER, Person::TYPE_LEADERSHIP, Person::TYPE_ADVISER, Person::TYPE_TRUSTEE])
            ->count();
        if ($noType > 0) {
            $this->flag('People with missing/unknown type: '.$noType);
        }

        $this->duplicatePeople();

        // Per-person quality checks.
        $all = Person::query()->get();
        $noPhoto = $noPosition = $noSlug = $facultyNoDept = 0;
        foreach ($all as $p) {
            if (! $p->getFirstMediaUrl('photo')) {
                $noPhoto++;
            }
            if (blank($p->position)) {
                $noPosition++;
            }
            if (blank($p->slug)) {
                $noSlug++;
            }
            if ($p->type === Person::TYPE_FACULTY && blank($p->department_id)) {
                $facultyNoDept++;
            }
        }
        $this->line('  without photo   : '.$noPhoto);
        $this->line('  without position: '.$noPosition);
        if ($noSlug > 0) {
            $this->flag('People without a slug: '.$noSlug);
        }
        if ($noPosition > 0) {
            $this->flag('People without a position/title: '.$noPosition);
        }
        if ($facultyNoDept > 0) {
            $this->flag('Faculty members not linked to a department: '.$facultyNoDept);
        }

        $this->advisersInTheWrongList();

        // Named in the section above, where each case is classified. A flat
        // "duplicate → delete the extras" line was wrong about most of them.

        // Leadership + Board roster (for the homepage Chairman/VC picker).
        $this->newLine();
        $this->line('=== LEADERSHIP & BOARD roster (name | position | type | photo) ===');
        $leaders = Person::whereIn('type', [Person::TYPE_LEADERSHIP, Person::TYPE_TRUSTEE])
            ->orderBy('type')->orderBy('priority')->get();
        $this->table(['ID', 'Name', 'Position', 'Type', 'Photo'], $leaders->map(fn (Person $p) => [
            $p->id, Str::limit($p->name, 26), Str::limit($p->position, 28), $p->type,
            $p->getFirstMediaUrl('photo') ? 'yes' : 'NO',
        ])->all());

        $hasChairman = $leaders->contains(fn (Person $p) => Str::contains(Str::lower((string) $p->position), 'chairman') && ! Str::contains(Str::lower((string) $p->position), 'vice'));
        $hasVc = Person::where('type', Person::TYPE_LEADERSHIP)->get()
            ->contains(fn (Person $p) => Str::contains(Str::lower((string) $p->position), 'vice') && Str::contains(Str::lower((string) $p->position), 'chancellor'));
        if (! $hasChairman) {
            $this->flag('No Chairman found (position containing "Chairman") — homepage shows VC only');
        }
        if (! $hasVc) {
            $this->flag('No Vice-Chancellor found among Offices/Leadership');
        }
    }

    /**
     * The same name on more than one record — and what that actually means.
     *
     * Three cases wearing one label, and I shipped a report that gave the same
     * advice for all three. On this university's data that advice was wrong
     * about eight cases out of nine: following it would have deleted trustees
     * and officers.
     *
     *   one post, several departments — a professor entered once per
     *   department because that used to be the only way to appear in more than
     *   one. One record can hold them all now, so the extras can go.
     *
     *   two posts — a lecturer who is also Head of the ICT Cell, a trustee who
     *   is also an Adviser. A record carries one type, and the type is what
     *   decides which list somebody appears in. Two posts need two records.
     *   Deleting one removes that person from one of the two lists.
     *
     *   two posts of the same kind, or two different people who share a name.
     *   Only somebody who knows them can say which.
     *
     * It reports. It never deletes: these are real records with real
     * photographs attached.
     */
    /**
     * Advisers filed as something they are not.
     *
     * Until there was an Advisers list, an adviser had to go in as faculty, as
     * an officer or as leadership — and each of those puts them somewhere
     * wrong. As faculty they join the teaching directory and stand among the
     * lecturers; as leadership with no office they fall into the catch-all at
     * the foot of the administration page under "Other Officers".
     *
     * Trustees are named separately and never counted as misfiled: a trustee
     * who also advises belongs on the Board of Trustees page, and two posts
     * want two records.
     */
    private function advisersInTheWrongList(): void
    {
        $misfiled = Person::query()
            ->whereNotIn('type', [Person::TYPE_ADVISER, Person::TYPE_TRUSTEE])
            ->where(fn ($q) => $q
                ->where('position', 'like', 'Advis%r%')
                ->orWhere('designation', 'like', 'Advis%r%'))
            ->orderBy('name')
            ->get();

        if ($misfiled->isEmpty()) {
            return;
        }

        $this->newLine();
        $this->flag('Advisers filed in another list: '.$misfiled->count());
        $this->table(['ID', 'Name', 'Post', 'Filed under'], $misfiled->map(fn (Person $p) => [
            $p->id, Str::limit($p->name, 30), Str::limit((string) ($p->designation ?: $p->position), 30), $p->type,
        ])->all());
        $this->line('  Move them all with: php artisan npiub:move-advisers --apply');
        $this->line('  (It reports first. Run it without --apply to see what it would do.)');
    }

    private function duplicatePeople(): void
    {
        $groups = Person::query()
            ->get(['id', 'name', 'type', 'department_id', 'office_page_id', 'designation', 'position'])
            ->groupBy(fn (Person $p) => mb_strtolower(trim((string) $p->name)))
            ->filter(fn ($g) => $g->count() > 1);

        if ($groups->isEmpty()) {
            $this->line('  no repeated names');

            // Not the end of it. No two names being identical is exactly the
            // state a misspelling produces, so this is where the near-match
            // pass matters most — returning here is how "Kartik Chnadra" and
            // "Kartik Chandra" went unreported.
            $this->nearlyTheSameName([]);

            return;
        }

        $role = fn (Person $p) => mb_strtolower(trim((string) ($p->designation ?: $p->position)));

        $merge = $groups->filter(fn ($g) => $g->pluck('type')->unique()->count() === 1
            && $g->map($role)->unique()->count() === 1);
        // Two posts, and the site can tell. Either the records are of different
        // kinds — a lecturer who also heads a cell — or they are of one kind
        // and sit in two different offices, which is the Controller of
        // Examinations who is also the Registrar. That second case was being
        // sent to the "only a human can say" pile on every run, when the two
        // office assignments already said it: nobody heads two offices by
        // accident, and the alternative, two people of the same name each
        // running an office, would still want two records.
        $twoPosts = $groups->filter(fn ($g) => $g->pluck('type')->unique()->count() > 1
            || ($g->pluck('office_page_id')->filter()->unique()->count() === $g->count()
                && $g->whereNull('office_page_id')->isEmpty()
                && $g->map($role)->unique()->count() > 1));

        $unclear = $groups->reject(fn ($g, $k) => $merge->has($k) || $twoPosts->has($k));

        $rows = function ($group) {
            $out = [];
            foreach ($group as $name => $people) {
                foreach ($people as $i => $person) {
                    $out[] = [
                        $i === 0 ? $person->name : '',
                        $person->id,
                        $person->type,
                        Department::find($person->department_id)?->short_name
                            ?? Department::find($person->department_id)?->name
                            ?? '—',
                        $person->designation ?: $person->position ?: '—',
                        Page::find($person->office_page_id)?->title ?? '—',
                    ];
                }
            }

            return $out;
        };

        // The office is in the table because it is the evidence: two records of
        // one kind in two different offices are two posts, and printing the
        // offices lets somebody see that for themselves rather than take it.
        $head = ['Name', 'ID', 'Type', 'Main department', 'Role', 'Office'];

        if ($merge->isNotEmpty()) {
            $this->flag('One post, entered once per department — can be merged: '.$merge->count());
            $this->newLine();
            $this->line('=== ONE POST, ENTERED ONCE PER DEPARTMENT ===');
            $this->table($head, $rows($merge));
            $this->line('  These are the ones to merge. Keep the lowest id, open it under People,');
            $this->line('  put every department the others covered into "Also listed under", save,');
            $this->line('  then delete the others. One record, one card, listed in all of them.');
        }

        if ($twoPosts->isNotEmpty()) {
            $this->newLine();
            $this->line('=== THE SAME PERSON IN TWO DIFFERENT POSTS — LEAVE THESE ALONE ===');
            $this->table($head, $rows($twoPosts));
            $this->line('  Not duplicates. A record carries one type, and the type decides which');
            $this->line('  list somebody appears in — faculty, officer, leadership, trustee. A');
            $this->line('  lecturer who also heads the ICT Cell, or a trustee who is also an');
            $this->line('  Adviser, needs one record for each. Delete one and that person');
            $this->line('  disappears from one of the two lists. The same holds for one person');
            $this->line('  holding two offices — the Controller of Examinations who is also the');
            $this->line('  Registrar — which the two office assignments say plainly enough.');
        }

        if ($unclear->isNotEmpty()) {
            $this->flag('Same name, same kind of post, different roles — needs a human: '.$unclear->count());
            $this->newLine();
            $this->line('=== SAME NAME, TWO ROLES OF THE SAME KIND ===');
            $this->table($head, $rows($unclear));
            $this->line('  Either one person holding two posts, or two people who share a name.');
            $this->line('  Only somebody who knows them can say which, so nothing is suggested.');
        }

        $this->nearlyTheSameName($groups->keys()->all());
    }

    /**
     * Records that are one person spelled two ways.
     *
     * Everything above groups on the name exactly, so a slip of the fingers
     * hides a pair completely: "Kartik Chnadra Mondal", who directs the IQAC,
     * and "Kartik Chandra Mondal", who teaches Computer Science, are one man
     * and were never once reported together. Nor were "F.M.A. Salam" and "F M A
     * Salam", nor "Engr. Mohammad Faruk Hossain" and "Engr. Mohammod Faruque
     * Hossain" — three pairs the university had to find by eye.
     *
     * Report only. Two people really can share a name, and no rule of spelling
     * can tell; this puts them in front of somebody who knows.
     *
     * @param  array<int, string>  $alreadyReported  exact names named above
     */
    private function nearlyTheSameName(array $alreadyReported): void
    {
        $people = Person::query()->orderBy('name')->get(['id', 'name', 'type', 'slug', 'designation', 'position']);

        $keyed = $people->groupBy(fn (Person $p) => NameKey::of($p->name))->filter(fn ($g, $k) => $k !== '');

        $pairs = [];
        $keys = $keyed->keys()->all();

        foreach ($keys as $i => $a) {
            foreach (array_slice($keys, $i + 1) as $b) {
                if (! NameKey::close($a, $b)) {
                    continue;
                }

                $pairs[] = $keyed[$a]->merge($keyed[$b]);
            }
        }

        // A key that already holds two records is an exact repeat, and the
        // sections above have said everything there is to say about it.
        foreach ($keyed as $group) {
            if ($group->count() > 1 && ! in_array(mb_strtolower(trim((string) $group->first()->name)), $alreadyReported, true)) {
                $pairs[] = $group;
            }
        }

        if ($pairs === []) {
            return;
        }

        $rows = [];

        foreach ($pairs as $group) {
            foreach ($group->sortBy('id')->values() as $i => $person) {
                $rows[] = [
                    $i === 0 ? '' : '',
                    $person->id,
                    $person->name,
                    $person->type,
                    Str::limit((string) ($person->designation ?: $person->position), 30),
                ];
            }
            $rows[] = ['', '', '', '', ''];
        }

        $this->newLine();
        $this->flag('Names that are nearly the same — possibly one person: '.count($pairs));
        $this->line('=== NEARLY THE SAME NAME ===');
        $this->table(['', 'ID', 'Name', 'Type', 'Role'], $rows);
        $this->line('  A spelling difference hides a pair from every check above, which is how');
        $this->line('  the same man appeared as two people with two profile pages. If these are');
        $this->line('  one person: spell the name the same way in both records, then open one of');
        $this->line('  them and set "The same person as" to the other. Both records stay — each');
        $this->line('  holds a post — but they become one profile showing both.');
        $this->line('  If they are two people who share a name, nothing needs doing.');
    }

    private function auditContent(): void
    {
        $this->newLine();
        $this->line('=== NEWS / NOTICES / RESEARCH ===');
        $this->table(['Type', 'Total', 'Published', 'Draft', 'No cover', 'No date'], [
            $this->contentRow('News', News::query(), 'cover', 'published_at'),
            $this->contentRow('Notices', Notice::query(), null, 'notice_date'),
            $this->contentRow('Research', Research::query(), 'cover', 'published_at'),
            $this->contentRow('Events', Event::query(), 'cover', 'starts_at'),
        ]);
    }

    /**
     * @param  Builder<covariant Model>  $query
     * @return array<int, int|string>
     */
    private function contentRow(string $label, $query, ?string $mediaCollection, string $dateColumn): array
    {
        $items = $query->get();
        $published = $items->where('status', 'published')->count();
        $noDate = $items->whereNull($dateColumn)->count();
        $noCover = $mediaCollection
            ? $items->filter(fn ($i) => ! $i->getFirstMediaUrl($mediaCollection))->count()
            : '—';

        if ($noDate > 0) {
            $this->flag($label.': '.$noDate.' item(s) missing a date');
        }

        return [$label, $items->count(), $published, $items->count() - $published, $noCover, $noDate];
    }

    private function auditAlumni(): void
    {
        $this->newLine();
        $this->line('=== ALUMNI ===');
        $alumni = Alumnus::query()->get();
        $noYear = $alumni->whereNull('graduation_year')->count();
        $noPosition = $alumni->filter(fn ($a) => blank($a->current_position) && blank($a->designation))->count();
        $this->line('  total: '.$alumni->count().' | without year: '.$noYear.' | without position: '.$noPosition.' | featured: '.$alumni->where('is_featured', true)->count());
    }

    private function auditPages(): void
    {
        $this->newLine();
        $this->line('=== PAGES ===');
        $pages = Page::query()->get();
        $this->line('  total: '.$pages->count().' | published: '.$pages->where('is_published', true)->count());

        // Two different things, reported apart. A page still holding the
        // auto-generated placeholder is live and says so to every visitor:
        // "Content for X will be published soon." A page that is simply empty
        // may be perfectly correct, because the section indexes — Academics,
        // News, Events, Contact — are drawn by their own controllers and never
        // print their content box at all. Flagging those as faults every time
        // is how a real one gets lost among them.
        $placeholder = [];
        $empty = [];

        foreach ($pages->where('is_published', true) as $p) {
            $words = trim(strip_tags((string) $p->content));

            if (str_contains($words, 'will be published soon')) {
                $placeholder[] = [$p->slug, Str::limit($p->title, 34), $p->menu_group ?: '—'];

                continue;
            }

            if ($words === '' && self::drawsItsOwnContent($p)) {
                $empty[] = [$p->slug, Str::limit($p->title, 34), $p->menu_group ?: '—'];
            }
        }

        if ($placeholder !== []) {
            $this->newLine();
            $this->flag('Published pages still showing "will be published soon": '.count($placeholder));
            $this->table(['Slug', 'Title', 'Menu'], $placeholder);
            $this->line('  Each of these is live. Write them in Pages, or untick Published to take them down.');
        }

        if ($empty !== []) {
            $this->newLine();
            $this->flag('Published pages with nothing in them: '.count($empty));
            $this->table(['Slug', 'Title', 'Menu'], $empty);
            $this->line('  Most of these have a description written for them already. Put it back with:');
            $this->line('    php artisan npiub:restore-page-text            (reports first)');
            $this->line('    php artisan npiub:restore-page-text --apply');
            $this->line('  It writes the content box only, and never over anything already written.');
        }

        if ($placeholder === [] && $empty === []) {
            $this->components->info('Every published page has something on it.');
        }
    }

    /**
     * Whether this page's own content box is what a visitor sees.
     *
     * Two kinds of page never print it, and flagging them as faults on every
     * run is how a real fault gets lost among them. The section indexes have
     * routes and controllers of their own — /news draws the news list,
     * /academics draws the faculties. And a section heading row is not an
     * address at all: it carries the title and the standfirst for a section,
     * and asking for its slug is a 404 by design.
     */
    private static function drawsItsOwnContent(Page $page): bool
    {
        if (SectionPages::isHeading((string) $page->slug)) {
            return false;
        }

        foreach (app('router')->getRoutes()->getRoutes() as $route) {
            if ($route->uri() === $page->slug || $route->uri() === $page->slug.'/{slug}') {
                return false;
            }
        }

        return true;
    }

    private function auditSettings(): void
    {
        $this->newLine();
        $this->line('=== SITE SETTINGS (contact) ===');
        foreach (['address', 'phone', 'email'] as $key) {
            $value = SiteSetting::get('contact', $key);
            $this->line('  '.str_pad($key, 8).': '.($value ?: '(empty)'));
            if (blank($value)) {
                $this->flag('Contact setting "'.$key.'" is empty');
            }
        }
    }
}
