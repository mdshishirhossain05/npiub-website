<?php

namespace App\Console\Commands;

use App\Models\Department;
use App\Models\Download;
use App\Models\News;
use App\Models\Notice;
use App\Models\Page;
use App\Models\Person;
use App\Models\Research;
use App\Support\TagList;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Repairs the two inconsistencies the legacy import left behind.
 *
 * The importer read the old site's `officers` and `offices` tables into people,
 * but the old site had no concept of an office *page*, so nobody was attached
 * to one. The Registrar, the Treasurer and the Controller of Examinations
 * therefore sat under "Other Officers" instead of leading their own offices.
 *
 * It also copied the old `category` column verbatim, including the sentinel
 * "all" that the old site used to mean "no category at all". That sentinel
 * became a real category, listed in every category filter in the admin panel.
 *
 * Reports by default and changes nothing; pass --apply to write. Whatever it
 * cannot decide it names, so a person is never filed into the wrong office to
 * make the report look tidy.
 */
class RepairLegacyData extends Command
{
    protected $signature = 'npiub:repair
        {--apply : Write the changes. Without this the command only reports.}
        {--prune : Also remove duplicate people. They are moved to the bin, not erased, and can be restored from the Deleted filter.}
        {--drop-demo : Also remove the sample people the showcase seeder invented, so the real staff are not shadowed by them.}
        {--drop-legacy : Also empty the columns the old website wrote and this one no longer reads. Not recoverable.}';

    protected $description = 'Attach imported officers to their offices and clear legacy "all" categories. Reports first; --apply to write.';

    /**
     * How a person's title points at the office they serve in. Keyed by office
     * page slug.
     *
     * "names" are the office's own name, and a title that matches one exactly
     * is the office's head — a Registrar heads the Office of the Registrar.
     * "roles" are jobs done *inside* that office; they place someone there but
     * never make them its head, so a cashier is not made Director of Finance.
     *
     * Offices not listed are still matched on the distinctive words of their
     * own title, so an office added later needs no change here.
     *
     * @var array<string, array{names: array<int, string>, roles?: array<int, string>}>
     */
    private const OFFICE_ALIASES = [
        'office-pro-vc' => ['names' => ['pro vice chancellor', 'pro vc']],
        // "PS" on the old site meant the Vice-Chancellor's personal secretary.
        'office-vice-chancellor' => ['names' => ['vice chancellor'], 'roles' => ['ps', 'personal secretary', 'personal officer']],
        'office-controller' => ['names' => ['controller of examinations', 'controller of examination', 'controller', 'examinations', 'examination']],
        'office-finance-accounts' => ['names' => ['finance and accounts', 'finance & accounts', 'f.&a.', 'f&a', 'finance', 'accounts'], 'roles' => ['cashier', 'accountant']],
        'office-registrar' => ['names' => ['registrar']],
        'office-treasurer' => ['names' => ['treasurer']],
        'office-proctor' => ['names' => ['proctor']],
        'office-admission' => ['names' => ['admissions', 'admission']],
        'library' => ['names' => ['librarian', 'library']],
        'iqac' => ['names' => ['iqac', 'quality assurance']],
        'ict-cell' => ['names' => ['ict cell', 'ict', 'information technology'], 'roles' => ['system administrator', 'network engineer', 'programmer']],
    ];

    /**
     * Ranks held under the head of an office. Matched as whole words, and used
     * only to keep a deputy from being promoted — never to decide the office.
     *
     * @var array<int, string>
     */
    private const JUNIOR_MARKERS = [
        'deputy', 'assistant', 'additional', 'joint', 'associate', 'sub',
        'clerk', 'attendant', 'peon', 'operator', 'secretary', 'ps',
        'officer', 'staff', 'helper', 'guard', 'cashier',
    ];

    /**
     * Titles that lead an office even when they do not repeat its name, such as
     * "Director, ICT Cell".
     *
     * @var array<int, string>
     */
    private const LEADING_TITLES = ['director', 'controller', 'chief', 'head'];

    /**
     * Legacy values that meant "no category". The old site stored a category on
     * every row and used these to mean the row belonged to no category at all.
     *
     * @var array<int, string>
     */
    private const CATEGORY_SENTINELS = ['all', 'none', 'n/a', 'na', 'null', 'default', 'undefined', '-'];

    /**
     * What the old site wrote where there was nothing to write. As a category
     * these meant "no category"; as a research interest or a membership they
     * become a tag on somebody's profile reading "Not available." — which is
     * worse than the blank space it was standing in for.
     *
     * @var array<int, string>
     */
    private const PLACEHOLDER_VALUES = [
        'not available', 'not available.', 'n/a', 'na', 'none', 'nil', 'nothing',
        'no', 'null', '-', '--', 'tba', 'to be added', 'coming soon',
    ];

    private bool $apply = false;

    public function handle(): int
    {
        $this->apply = (bool) $this->option('apply');

        $this->info($this->apply
            ? 'NPIUB REPAIR — applying changes.'
            : 'NPIUB REPAIR — report only. Nothing is changed. Re-run with --apply to write.');
        $this->newLine();

        // Sample people first. While one of them sits as head of an office, the
        // real officer coming out of the import can only be filed under them.
        if ($this->option('drop-demo')) {
            $this->dropSamplePeople();
            $this->newLine();
        }

        // Duplicates next: a duplicate that survives into the office pass
        // would compete for headship and leave the office undecided.
        if ($this->option('prune')) {
            $this->pruneDuplicatePeople();
            $this->newLine();
        }

        $this->repairOfficeAssignments();
        $this->newLine();
        // Only on request: emptying these columns cannot be undone.
        if ($this->option('drop-legacy')) {
            $this->clearOldFormatText();
            $this->newLine();
        }

        $this->repairCategories();

        $this->newLine();
        $this->line($this->apply
            ? 'Done. Re-run npiub:audit to see the result.'
            : 'Nothing was changed. Run again with --apply once the plan above looks right.');

        return self::SUCCESS;
    }

    /**
     * Removes the sample people the showcase seeder invented to fill the site
     * out before there was real content — "Prof. Md. Anisur Rahman" sitting as
     * Registrar, and so on. They are not merely spare: while one holds an
     * office, the real officer from the import can only be filed beneath them.
     *
     * They are recognised by how the seeder builds a slug — the person's name
     * followed by the slug of the office or department it filed them under —
     * and never by name, which would be guesswork. A record that came from the
     * old site carries a legacy_table and is left alone whatever its slug; a
     * person added by hand in the admin panel gets a slug from their name only,
     * so neither can be caught by this.
     *
     * Soft-deleted, so anything unexpected is restorable from the Deleted
     * filter in the admin panel.
     */
    private function dropSamplePeople(): void
    {
        $this->components->info('Sample people from the showcase seeder');

        $suffixes = Page::query()
            ->where('menu_group', Page::GROUP_OFFICES)
            ->pluck('slug')
            ->merge(Department::query()->pluck('slug'))
            ->filter()
            ->values();

        $rows = [];
        $kept = [];

        $candidates = Person::query()->whereNull('legacy_table')->orderBy('name')->get();

        foreach ($candidates as $person) {
            // A sample person is one whose slug is still the one it was created
            // with — the name, then the office. Rebuilding it from the *current*
            // name is what makes this safe: the university edited the sample
            // Adviser into a real member of staff, with his name, his
            // photograph and his telephone number, and a renamed record no
            // longer matches its own slug and is therefore never deleted.
            //
            // Not the showcase seeder's samples, which are given ordinary
            // Bangladeshi names — so "does the name say sample" is not a test
            // that can be used here, and a first draft of this guard used it
            // and would have left every one of them in place.
            $bySlug = $suffixes->contains(fn ($suffix) => $person->slug === Str::slug($person->name).'-'.$suffix);

            // The Adviser is created without an office suffix, so the pattern
            // never matched it: --drop-demo left behind the one sample person
            // that npiub:demo-offices most loudly advertises removing. Matched
            // by its own name, so nothing else can fall in here.
            $isSampleAdviser = $person->slug === Str::slug($person->name)
                && Str::contains(Str::lower($person->name), 'sample adviser');

            if (! $bySlug && ! $isSampleAdviser) {
                // Renamed, and the slug still says what it was. Deleting it is
                // exactly the mistake this guard exists to prevent, so say so.
                if (Str::contains(Str::lower((string) $person->slug), 'sample')) {
                    $kept[] = [$person->id, $person->name, $person->slug];
                }

                continue;
            }

            $rows[] = [$person->name, $person->position ?: '—', $person->slug];

            if ($this->apply) {
                $person->delete();
            }
        }

        if ($kept !== []) {
            $this->components->warn('Left alone — a sample record that is now a real person:');
            $this->table(['ID', 'Name', 'Slug it was created with'], $kept);
            $this->line('  Nothing was done to these. Give each a slug of their own under People,');
            $this->line('  so their address stops saying "sample".');
            $this->newLine();
        }

        if ($rows === []) {
            $this->components->info('No sample people found.');

            return;
        }

        $this->table(['Person', 'Title', 'Slug that identifies it as sample data'], $rows);
        $this->components->warn(count($rows).' sample people. They are soft-deleted and can be restored from the Deleted filter.');
    }

    /**
     * Removes people the import created twice.
     *
     * Only records that agree on both name and title are treated as the same
     * person; the fullest of them is kept. Two people who merely share a title
     * — a Proctor and another Proctor — are reported and left alone, because
     * one of them may be a real second appointment and this command cannot tell.
     * Removal is a soft delete, so anything taken out can be restored from the
     * Deleted filter in the admin panel.
     */
    private function pruneDuplicatePeople(): void
    {
        $this->components->info('Duplicate people');

        $people = Person::query()->orderBy('id')->get();

        $groups = $people->groupBy(fn (Person $p) => $this->normalise($p->name).'|'.$this->normalise($p->position));

        $removed = [];

        foreach ($groups as $group) {
            if ($group->count() < 2) {
                continue;
            }

            // Keep whichever record someone actually filled in.
            $keep = $group->sortByDesc(fn (Person $p) => [$this->completeness($p), $p->updated_at?->getTimestamp() ?? 0])->first();

            foreach ($group as $person) {
                if ($person->is($keep)) {
                    continue;
                }

                $removed[] = [$person->name, $person->position ?: '—', 'kept #'.$keep->id.', removed #'.$person->id];

                if ($this->apply) {
                    $person->delete();
                }
            }
        }

        if ($removed !== []) {
            $this->table(['Person', 'Title', 'Action'], $removed);
        } else {
            $this->components->info('No two records describe the same person.');
        }

        // Same title, different name: possibly a duplicate spelled differently,
        // possibly two real appointments. Named, never removed.
        //
        // Only for titles a university has one of. A university has many
        // lecturers and many board members, and saying so for each of them
        // buried the handful of clashes that actually matter.
        $offices = Page::query()
            ->where('menu_group', Page::GROUP_OFFICES)
            ->where('slug', '!=', 'offices')
            ->get();

        $singular = [];

        foreach ($offices as $office) {
            foreach ($this->nameNeedles($office) as $needle) {
                $singular[] = $needle;
            }
        }

        $byTitle = $people
            ->reject(fn (Person $p) => blank($p->position))
            ->filter(fn (Person $p) => in_array($this->normalise($p->position), $singular, true))
            ->groupBy(fn (Person $p) => $this->normalise($p->position));

        foreach ($byTitle as $group) {
            $names = $group->pluck('name')->unique();

            if ($names->count() < 2) {
                continue;
            }

            $this->components->warn(sprintf(
                'Two people hold the title "%s": %s. A university has one — delete or retitle the wrong record in the admin panel.',
                $group->first()->position,
                $names->join(', ', ' and ')
            ));
        }
    }

    /** How much of a record is actually filled in. */
    private function completeness(Person $person): int
    {
        return collect($person->getAttributes())
            ->reject(fn ($value, $key) => in_array($key, ['id', 'created_at', 'updated_at', 'deleted_at'], true))
            ->filter(fn ($value) => filled($value))
            ->count();
    }

    private function repairOfficeAssignments(): void
    {
        $this->components->info('Officers not attached to an office');

        $offices = Page::query()
            ->where('menu_group', Page::GROUP_OFFICES)
            ->where('slug', '!=', 'offices')
            ->orderBy('sort_order')->orderBy('title')
            ->get();

        if ($offices->isEmpty()) {
            $this->components->warn('No office pages exist, so there is nothing to attach anyone to.');

            return;
        }

        $people = Person::query()
            ->whereIn('type', [Person::TYPE_OFFICER, Person::TYPE_LEADERSHIP])
            ->whereNull('office_page_id')
            ->whereNull('department_id')
            ->orderBy('name')
            ->get();

        // Place the unattached, then decide headship across each office's whole
        // membership — the people just placed and the people already there.
        //
        // Deciding it only among the newly placed left every office headless
        // once the sample people were removed: the real registrar had been
        // filed as staff under a placeholder, and with the placeholder gone
        // nothing revisited him. Headship is a question about an office, not
        // about the people who happen to be arriving.
        $placed = [];
        $unmatched = [];

        foreach ($people as $person) {
            $office = $this->officeFor($person, $offices);

            if ($office) {
                $placed[$office->id][] = $person;
            } else {
                $unmatched[] = $person;
            }
        }

        $rows = [];

        foreach ($offices as $office) {
            foreach ($placed[$office->id] ?? [] as $person) {
                $rows[] = [$person->name, $person->position ?: '—', $office->title];

                if ($this->apply) {
                    $person->forceFill(['office_page_id' => $office->id])->save();
                }
            }
        }

        if ($rows !== []) {
            $this->table(['Person', 'Their title', 'Placed in'], $rows);
        } else {
            $this->components->info('Every officer already belongs to an office or a department.');
        }

        foreach ($unmatched as $person) {
            $this->components->warn(sprintf(
                '%s (%s) — no office matches this title. Pick their office in the admin panel, or leave them under "Other Officers".',
                $person->name,
                $person->position ?: 'no title'
            ));
        }

        $this->newLine();
        $this->chooseMissingHeads($offices, $placed);
    }

    /**
     * Gives every office without a head the member whose title says they lead
     * it. Runs over each office's whole membership, so an office left headless
     * by an earlier pass is picked up on the next run.
     *
     * @param  Collection<int, Page>  $offices
     * @param  array<int, array<int, Person>>  $justPlaced  keyed by office id, not yet saved on a dry run
     */
    private function chooseMissingHeads($offices, array $justPlaced): void
    {
        $this->components->info('Every office and who holds it');

        $rows = [];
        $undecided = [];

        foreach ($offices as $office) {
            $members = Person::query()
                ->where('office_page_id', $office->id)
                ->where('is_active', true)
                ->get()
                ->concat($justPlaced[$office->id] ?? [])
                ->unique(fn (Person $p) => $p->getKey())
                ->values();

            $sitting = $office->headPerson;

            // Report the whole board, not only what changed. A run that says
            // nothing about an office leaves you unable to tell a office that
            // is already in order from one the command never looked at.
            if ($sitting) {
                $rows[] = [$office->title, $sitting->name, $sitting->position ?: '—', 'already held'];

                continue;
            }

            if ($members->isEmpty()) {
                $rows[] = [$office->title, '—', '—', 'nobody listed here'];

                continue;
            }

            $head = $this->chooseHead($members->all(), $office, $undecided);

            if (! $head) {
                $rows[] = [$office->title, '—', $members->count().' staff', 'needs your decision'];

                continue;
            }

            $rows[] = [$office->title, $head->name, $head->position ?: '—', $this->apply ? 'appointed now' : 'would be appointed'];

            if ($this->apply) {
                $head->forceFill(['is_office_head' => true])->save();
            }
        }

        $this->table(['Office', 'Office holder', 'Their title', ''], $rows);

        foreach ($undecided as $message) {
            $this->components->warn($message);
        }
    }

    /**
     * The one person who leads this office, or null when that is not obvious.
     *
     * @param  array<int, Person>  $members
     * @param  array<int, string>  $undecided  collects what a human still has to decide
     */
    private function chooseHead(array $members, Page $office, array &$undecided): ?Person
    {
        // An office that already has a head keeps it. Replacing a deliberate
        // appointment with a guess would be the worse mistake.
        if ($office->headPerson) {
            return null;
        }

        $scored = [];

        foreach ($members as $person) {
            $score = $this->headScore($person, $office);

            if ($score > 0) {
                $scored[$score][] = $person;
            }
        }

        if ($scored === []) {
            $undecided[] = sprintf(
                '%s — nobody here has a title that says they lead it. Mark the office holder in the admin panel.',
                $office->title
            );

            return null;
        }

        krsort($scored);
        $best = reset($scored);

        if (count($best) > 1) {
            $undecided[] = sprintf(
                '%s — %s all have equally senior titles. Mark the office holder in the admin panel.',
                $office->title,
                collect($best)->pluck('name')->join(', ', ' and ')
            );

            return null;
        }

        return $best[0];
    }

    /** How strongly a title claims to lead this office. Zero means it does not. */
    private function headScore(Person $person, Page $office): int
    {
        $title = $this->normalise($person->position);

        if ($title === '') {
            return 0;
        }

        foreach (self::JUNIOR_MARKERS as $marker) {
            if (preg_match('/\b'.preg_quote($marker, '/').'\b/', $title)) {
                return 0;
            }
        }

        // The office's own name, said plainly: "Registrar", "Treasurer".
        if (in_array($title, $this->nameNeedles($office), true)) {
            return 3;
        }

        // Leads it without repeating the name: "Director, ICT Cell".
        foreach (self::LEADING_TITLES as $leading) {
            if (str_starts_with($title, $leading)) {
                return 2;
            }
        }

        return 1;
    }

    /** The office whose name this person's title points at, if any. */
    private function officeFor(Person $person, iterable $offices): ?Page
    {
        // An adviser's title names what they advise on, not an office they
        // run. "Advisor (Finance & Accounts)" mentions finance and accounts,
        // so this read it as the Finance & Accounts Office and made him its
        // head — and the badge outlived the office, because the Advisers form
        // has no headship toggle for anyone to turn off. Advisers have a list
        // of their own now and are out of the query above; this is for the ones
        // still filed elsewhere, and for anyone filed back.
        if ($this->isAdviser($person)) {
            return null;
        }

        // office_type carries the office an imported officer was filed under,
        // which is often the only clue for a title like "Section Officer".
        $title = $this->normalise($person->position.' '.$person->office_type);

        if ($title === '') {
            return null;
        }

        $best = null;
        $bestLength = 0;

        foreach ($offices as $office) {
            foreach ($this->needlesFor($office) as $needle) {
                if ($this->titleMentions($title, $needle) && strlen($needle) > $bestLength) {
                    $best = $office;
                    $bestLength = strlen($needle);
                }
            }
        }

        return $best;
    }

    /** Whether this person's post is an advisory one rather than an office. */
    private function isAdviser(Person $person): bool
    {
        return (bool) preg_match(
            '/\badvis[eo]r\b/i',
            (string) $person->position.' '.(string) $person->designation,
        );
    }

    /**
     * Whether a title names this office.
     *
     * Plain words are matched whole, or short ones would match inside longer
     * words — "PS" would claim every officer on a campus. Needles carrying
     * punctuation, such as "f.&a.", are matched as they appear, because a word
     * boundary after a full stop is not where the abbreviation ends.
     */
    private function titleMentions(string $title, string $needle): bool
    {
        if (preg_match('/^[a-z0-9 ]+$/', $needle)) {
            return (bool) preg_match('/\b'.preg_quote($needle, '/').'\b/', $title);
        }

        return str_contains($title, $needle);
    }

    /**
     * Everything that places someone in this office: its names, the jobs done
     * inside it, and the distinctive part of its own title so an office added
     * later still matches without being listed above.
     *
     * @return array<int, string>
     */
    private function needlesFor(Page $office): array
    {
        return array_merge(
            $this->nameNeedles($office),
            self::OFFICE_ALIASES[$office->slug]['roles'] ?? [],
        );
    }

    /**
     * Only the office's own name — what its head's title would say.
     *
     * @return array<int, string>
     */
    private function nameNeedles(Page $office): array
    {
        $needles = self::OFFICE_ALIASES[$office->slug]['names'] ?? [];

        $fromTitle = $this->normalise(Str::of($office->title)
            ->replaceMatches('/^(the )?office of the /i', '')
            ->replaceMatches('/^director,?\s*/i', '')
            ->replaceMatches('/\(.*?\)/', '')
            ->toString());

        if ($fromTitle !== '' && strlen($fromTitle) > 3) {
            $needles[] = $fromTitle;
        }

        return $needles;
    }

    /**
     * Clears the columns the old website wrote and this one no longer reads.
     *
     * `degrees`, `experience`, `publications` and `awards` each held one block
     * of text on the old site — a degree came across as the qualification, the
     * institution, the result and the years all run together in a single field.
     * Carrying that into the new structured lists only carries the mess with
     * it, so the profile page no longer reads these columns at all and this
     * empties them. What replaces them is typed in fresh, in the proper fields.
     *
     * The report prints what each column holds before removing it, so anything
     * worth re-typing can be copied out of the run first. Nothing here is
     * recoverable afterwards, which is why it takes a flag of its own.
     *
     * Tags are a different matter and are not cleared: a membership stored as
     * {"body":"IEEE"} flattens to "IEEE", which is simply correct, so those are
     * tidied into plain text instead of thrown away.
     */
    private function clearOldFormatText(): void
    {
        $this->components->info('Text in the old website\'s format');

        $columns = ['degrees', 'experience', 'publications', 'awards'];

        $people = Person::query()
            ->where(function ($query) use ($columns) {
                foreach ($columns as $column) {
                    $query->orWhere(fn ($q) => $q->whereNotNull($column)->where($column, '!=', ''));
                }
            })
            ->orderBy('name')
            ->get();

        if ($people->isEmpty()) {
            $this->components->info('Nothing is left in the old format.');

            $this->tidyTags();

            return;
        }

        $rows = [];

        foreach ($people as $person) {
            $clear = [];

            foreach ($columns as $column) {
                if (blank($person->{$column})) {
                    continue;
                }

                $text = is_array($person->{$column})
                    ? implode(' / ', TagList::of($person->{$column}))
                    : trim(strip_tags((string) $person->{$column}));

                $rows[] = [$person->name, $column, Str::limit(Str::of($text)->squish()->toString(), 70)];
                $clear[$column] = null;
            }

            if ($this->apply && $clear !== []) {
                $person->forceFill($clear)->save();
            }
        }

        $this->table(['Person', 'Column', $this->apply ? 'Removed' : 'Would be removed'], $rows);

        if (! $this->apply) {
            $this->components->warn('Copy anything worth re-typing out of this table first: --apply removes it for good.');
        }

        $this->tidyTags();
    }

    /**
     * Rewrites tag columns the old site stored as objects into plain text.
     *
     * Not a deletion: {"body":"IEEE"} becoming "IEEE" is the value it always
     * meant, and the tags box in the panel can then edit it like any other.
     */
    private function tidyTags(): void
    {
        $rows = [];

        foreach (['research_interests', 'memberships'] as $column) {
            $people = Person::query()->whereNotNull($column)->where($column, '!=', '')->get();

            foreach ($people as $person) {
                $value = $person->{$column};

                if (! is_array($value)) {
                    continue;
                }

                $plainText = $value === array_values(array_filter($value, 'is_string'));
                $hasPlaceholder = collect($value)->contains(
                    fn ($tag) => is_string($tag) && in_array(Str::lower(trim($tag)), self::PLACEHOLDER_VALUES, true),
                );

                // Already plain text and saying something: nothing to tidy.
                if ($plainText && ! $hasPlaceholder) {
                    continue;
                }

                // A tag saying "Not available." is the old site apologising for
                // an empty field. On a profile it becomes a chip announcing the
                // absence, which reads worse than showing nothing at all.
                $flattened = array_values(array_filter(
                    TagList::of($value),
                    fn (string $tag) => ! in_array(Str::lower(trim($tag)), self::PLACEHOLDER_VALUES, true),
                ));

                $rows[] = [$person->name, $column, implode(', ', $flattened) ?: '(nothing worth keeping — emptied)'];

                if ($this->apply) {
                    $person->forceFill([$column => $flattened ?: null])->save();
                }
            }
        }

        if ($rows !== []) {
            $this->newLine();
            $this->components->info('Tags stored as objects, rewritten as plain text');
            $this->table(['Person', 'Column', $this->apply ? 'Now reads' : 'Would read'], $rows);
        }
    }

    private function repairCategories(): void
    {
        $this->components->info('Legacy "all" and other empty categories');

        /** @var array<string, class-string<Model>> $models */
        $models = [
            'notices' => Notice::class,
            'news' => News::class,
            'research' => Research::class,
            'downloads' => Download::class,
        ];

        $found = false;

        foreach ($models as $label => $model) {
            $categories = $model::query()->select('category')->distinct()->pluck('category');

            foreach ($categories as $category) {
                $replacement = $this->replacementFor($category, $label, $categories);

                if ($replacement === null) {
                    continue;
                }

                $found = true;
                $count = $model::query()->where('category', $category)->count();

                $this->line(sprintf(
                    '  %-10s %-22s → %-12s (%d %s)',
                    $label,
                    $category === null ? 'NULL' : '"'.$category.'"',
                    $replacement === '' ? 'no category' : '"'.$replacement.'"',
                    $count,
                    $count === 1 ? 'record' : 'records'
                ));

                if ($this->apply) {
                    $model::query()->where('category', $category)
                        ->update(['category' => $replacement === '' ? null : $replacement]);
                }
            }
        }

        if (! $found) {
            $this->components->info('No leftover category values to clean up.');
        }
    }

    /**
     * What a category value should become, or null to leave it alone.
     *
     * Only two things are wrong with these values, and only those two are
     * touched. A sentinel never meant a category, so it becomes the general
     * one — matching however "general" is already spelled here, rather than
     * adding a second spelling of it. And where the same category is stored
     * under two casings it is merged onto the commoner one, since the filter
     * lists them separately.
     *
     * Everything else is left exactly as typed. Title-casing on principle
     * turned "cse" into "Cse" and "food-eng" into "Food-Eng", which is not a
     * repair — those are the editor's words, and renaming them is their call.
     *
     * @param  Collection<int, mixed>  $siblings  every category in this model
     */
    private function replacementFor(mixed $category, string $label, $siblings): ?string
    {
        $trimmed = trim(is_string($category) ? $category : '');

        if ($trimmed === '' || in_array(Str::lower($trimmed), self::CATEGORY_SENTINELS, true)) {
            // Downloads may hold no category; the others require one.
            return $label === 'downloads'
                ? ($category === null ? null : '')
                : $this->generalSpelling($siblings);
        }

        return $this->preferredCasing($trimmed, $siblings);
    }

    /**
     * How "general" is already written here, so replacing a sentinel joins the
     * existing category instead of creating a near-duplicate beside it.
     *
     * @param  Collection<int, mixed>  $siblings
     */
    private function generalSpelling($siblings): string
    {
        foreach ($siblings as $sibling) {
            if (is_string($sibling) && Str::lower(trim($sibling)) === 'general') {
                return trim($sibling);
            }
        }

        return 'General';
    }

    /**
     * The spelling this category should settle on when it is stored under more
     * than one casing, or null when there is nothing to merge.
     *
     * @param  Collection<int, mixed>  $siblings
     */
    private function preferredCasing(string $category, $siblings): ?string
    {
        $variants = [];

        foreach ($siblings as $sibling) {
            if (is_string($sibling) && Str::lower(trim($sibling)) === Str::lower($category) && trim($sibling) !== '') {
                $variants[] = trim($sibling);
            }
        }

        $variants = array_values(array_unique($variants));

        if (count($variants) < 2) {
            return null;
        }

        // Settle on the one that looks deliberate: a capitalised spelling over
        // an all-lowercase one, and otherwise whichever sorts first so the
        // choice is stable however the rows come back.
        usort($variants, function (string $a, string $b): int {
            $aTyped = $a !== Str::lower($a);
            $bTyped = $b !== Str::lower($b);

            return $aTyped === $bTyped ? strcmp($a, $b) : ($aTyped ? -1 : 1);
        });

        return $variants[0] === $category ? null : $variants[0];
    }

    private function normalise(?string $value): string
    {
        return Str::of((string) $value)
            ->lower()
            ->replace(['–', '—', '_'], ' ')
            ->replaceMatches('/\s+/', ' ')
            ->trim()
            ->toString();
    }
}
