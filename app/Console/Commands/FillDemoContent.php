<?php

namespace App\Console\Commands;

use App\Models\Department;
use App\Models\Download;
use App\Models\Faculty;
use App\Models\Person;
use App\Models\Program;
use App\Support\PlaceholderPdf;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Fills the rest of the site the way npiub:demo-offices filled the offices: a
 * sample dean, a sample faculty member in each department, and the paragraphs
 * the faculty, department and programme pages hide when they have nothing to
 * show. The point is a design that can be demonstrated whole.
 *
 * Two rules, and they are the reason this is safe to run on the real data.
 *
 * It only ever writes where a field is **empty**. Nothing already entered is
 * overwritten, so a run cannot cost anybody their work, and running it twice
 * does nothing the second time.
 *
 * It never writes a claim about a real, named person. An invented degree or a
 * fabricated message signed by somebody who did not write it is not a
 * demonstration of the design, it is a statement about them — and a reviewer
 * reading their own page is the first person who will notice. So the complete
 * profiles go on people whose names say "Sample", and every sample paragraph
 * says on its face that it is sample text waiting to be replaced.
 *
 * Everything is reversible. What was written is recorded in a small ledger
 * beside the database, and --undo puts every one of those fields back to empty
 * and removes the sample people again.
 */
class FillDemoContent extends Command
{
    protected $signature = 'npiub:demo-content
        {--apply : Write the sample content. Without this the command only reports.}
        {--undo : Put back every field this command filled, and remove the people it created.}';

    protected $description = 'Fill empty deans, faculty profiles, department and programme sections with sample content, so the whole design can be shown. Reports first.';

    /** Where the command records what it wrote, so --undo knows exactly what to take back. */
    private string $ledgerPath;

    /** @var array<int, array{model: class-string<Model>, id: int, column: string}> */
    private array $columns = [];

    /** @var array<int, int> */
    private array $people = [];

    /**
     * Records this command created that are not people — each removed again by
     * --undo, so one flag still takes back everything.
     *
     * @var array<int, array{model: class-string<Model>, id: int}>
     */
    private array $records = [];

    /** @var array<int, array{0: string, 1: string, 2: string}> */
    private array $rows = [];

    /**
     * What was passed over and why. A command that says only "nothing to fill"
     * cannot be told apart from one that failed — and the first time this ran
     * on the real site, that is exactly how it read.
     *
     * @var array<string, int>
     */
    private array $alreadyWritten = [];

    /** @var array<int, string> */
    private array $alreadySampled = [];

    public function handle(): int
    {
        $this->ledgerPath = storage_path('app/npiub-demo-content.json');

        // Laravel keeps the resolved command instance, so a second run inside
        // one process begins with everything the first run recorded still
        // sitting in these properties: the report repeats itself and the
        // ledger is written twice over. Start each run empty.
        $this->columns = [];
        $this->people = [];
        $this->records = [];
        $this->rows = [];
        $this->alreadyWritten = [];
        $this->alreadySampled = [];

        if ($this->option('undo')) {
            return $this->undo();
        }

        $apply = (bool) $this->option('apply');

        $this->info($apply
            ? 'NPIUB SAMPLE CONTENT — filling empty sections so the design can be shown.'
            : 'NPIUB SAMPLE CONTENT — report only. Nothing is written. Re-run with --apply to write.');
        $this->newLine();

        $this->fillFaculties($apply);
        $this->fillDepartments($apply);
        $this->fillProgrammes($apply);
        $this->fillFacultyMembers($apply);
        $this->fillDownloads($apply);

        if ($this->rows === []) {
            $this->components->info('Nothing to fill — everything below already has content.');
            $this->reportWhatWasLeftAlone();

            return self::SUCCESS;
        }

        $this->table(['Where', 'What', $apply ? 'Filled' : 'Would fill'], $this->rows);
        $this->reportWhatWasLeftAlone();

        if ($apply) {
            $this->writeLedger();
            $this->newLine();
            $this->line('Done. '.count($this->rows).' item(s) filled.');
            $this->line('Undo all of it with: php artisan npiub:demo-content --undo');
        } else {
            $this->newLine();
            $this->line('Nothing was written. Run again with --apply to fill these.');
        }

        return self::SUCCESS;
    }

    /**
     * Says what was passed over, so a quiet run can be told apart from a
     * failed one. A second run of this command is meant to do nothing — the
     * report is how somebody sees that it did nothing *on purpose*.
     */
    private function reportWhatWasLeftAlone(): void
    {
        if ($this->alreadyWritten === [] && $this->alreadySampled === []) {
            return;
        }

        $this->newLine();

        foreach ($this->alreadyWritten as $area => $count) {
            $this->components->info(sprintf('Left alone: %d %s field(s) already written.', $count, strtolower($area)));
        }

        foreach ($this->alreadySampled as $note) {
            $this->components->info('Left alone: '.$note);
        }

        if ($this->alreadySampled !== []) {
            $this->newLine();
            $this->line('Sample people from an earlier run are still in place. Remove them with:');
            $this->line('  php artisan npiub:demo-content --undo');
        }
    }

    /**
     * The dean's quotation on the Deans of Faculty cards, and the message on
     * the dean's own profile.
     *
     * Written as visibly unfinished text rather than as words in a real dean's
     * mouth. A card that reads "Sample quotation — the Dean's own words go
     * here" shows the design and tells the truth at the same time; an invented
     * quotation under a real name does neither.
     */
    private function fillFaculties(bool $apply): void
    {
        foreach (Faculty::query()->where('is_active', true)->orderBy('priority')->get() as $faculty) {
            $this->fill($faculty, 'dean_quote', sprintf(
                'Sample quotation — the Dean of the %s writes their own line here, from the admin panel.',
                $faculty->name
            ), $apply, $faculty->name, 'quotation on the Deans page');

            $this->fill($faculty, 'dean_message', sprintf(
                '<p>Sample text so the Dean\'s message can be shown in the design before the real one is written. '
                .'It stands in for what the Dean of the %s would say to students and visitors, and is replaced from the admin panel.</p>',
                $faculty->name
            ), $apply, $faculty->name, 'message on the dean\'s profile');
        }
    }

    private function fillDepartments(bool $apply): void
    {
        foreach (Department::query()->where('is_active', true)->orderBy('priority')->get() as $department) {
            $this->fill($department, 'fee_structure', sprintf(
                '<p>Sample text. The tuition and fee details for %s are entered here from the admin panel, '
                .'and appear on this page and on the Tuition Fees page.</p>',
                $department->name
            ), $apply, $department->name, 'fees section');

            $this->fill($department, 'scholarship_info', sprintf(
                '<p>Sample text. The scholarships and waivers available to %s students are described here, '
                .'and appear on this page and on the Financial Aid page.</p>',
                $department->name
            ), $apply, $department->name, 'scholarships section');
        }
    }

    /**
     * Numbers are filled here as well as prose, because a chip with nothing in
     * it is simply missing from the design and cannot be judged. They are
     * plainly placeholders — and the whole set comes back out with --undo.
     */
    private function fillProgrammes(bool $apply): void
    {
        foreach (Program::query()->where('is_active', true)->orderBy('priority')->get() as $programme) {
            $name = Str::limit($programme->name, 42);

            $this->fill($programme, 'curriculum', '<p>Sample outline so the curriculum section can be shown. '
                .'The semester-by-semester course list is entered here from the admin panel.</p>'
                .'<ul><li>Year 1 — foundation courses and general education</li>'
                .'<li>Year 2 — core courses of the discipline</li>'
                .'<li>Year 3 — specialisation and laboratory work</li>'
                .'<li>Year 4 — electives, internship and final-year project</li></ul>',
                $apply, $name, 'curriculum');

            $this->fill($programme, 'career_prospects', '<p>Sample text describing where graduates of this programme go — '
                .'industry, research, further study and public service. Replaced from the admin panel.</p>',
                $apply, $name, 'career prospects');

            $this->fill($programme, 'admission_requirements', '<p>Sample text. The entry requirements for this programme — '
                .'previous results, subject prerequisites and any entrance test — are entered here.</p>',
                $apply, $name, 'admission requirements');

            $this->fill($programme, 'seats', 60, $apply, $name, 'seats (a placeholder number)');
            $this->fill($programme, 'application_deadline', now()->addMonths(2)->startOfMonth()->toDateString(), $apply, $name, 'application deadline (a placeholder date)');
        }
    }

    /**
     * One sample teacher in each department, with every section of the profile
     * design filled, and a sample dean for any faculty that has none.
     *
     * One per department rather than one for the whole site, because each
     * department page is looked at on its own and each should have a complete
     * card to show. They sit alongside the real teachers rather than above
     * them — nothing here makes anybody a head of anything.
     */
    private function fillFacultyMembers(bool $apply): void
    {
        foreach (Department::query()->where('is_active', true)->orderBy('priority')->get() as $department) {
            $short = $department->short_name ?: $department->name;
            $name = 'Prof. Dr. Sample Professor, '.$short;
            $slug = Str::slug($name).'-'.$department->slug;

            if (Person::withTrashed()->where('slug', $slug)->exists()) {
                $this->alreadySampled[] = $name.' is already here.';

                continue;
            }

            $this->rows[] = [$department->name, $name, 'a complete sample profile'];

            if (! $apply) {
                continue;
            }

            $person = Person::create(array_merge([
                'name' => $name,
                'slug' => $slug,
                'type' => Person::TYPE_FACULTY,
                'department_id' => $department->id,
                'position' => 'Professor',
                'designation' => 'Professor, Department of '.$department->name,
                'is_active' => true,
                'priority' => 90,
            ], $this->completeProfile('Professor', $department->name)));

            $this->people[] = (int) $person->getKey();
        }

        // A faculty with nobody assigned shows an empty Deans page. One sample
        // dean is enough to show what the page looks like when it is filled.
        foreach (Faculty::query()->where('is_active', true)->orderBy('priority')->get() as $faculty) {
            if (filled($faculty->dean_person_id)) {
                $this->alreadySampled[] = $faculty->name.' has a dean.';

                continue;
            }

            $name = 'Prof. Dr. Sample Dean, '.($faculty->short_name ?: $faculty->name);
            $slug = Str::slug($name).'-'.Str::slug($faculty->name);

            $this->rows[] = [$faculty->name, $name, 'a sample dean, with a complete profile'];

            if (! $apply) {
                continue;
            }

            $person = Person::create(array_merge([
                'name' => $name,
                'slug' => $slug,
                'type' => Person::TYPE_FACULTY,
                'position' => 'Dean',
                'designation' => 'Dean, '.$faculty->name,
                'is_active' => true,
                'priority' => 5,
            ], $this->completeProfile('Dean', $faculty->name)));

            $this->people[] = (int) $person->getKey();
            $this->fill($faculty, 'dean_person_id', $person->getKey(), true, $faculty->name, 'dean assigned');
        }
    }

    /**
     * The forms the downloads page exists to hand out.
     *
     * Each one carries a real PDF, because a row without a file does not
     * demonstrate that page: the link falls back to "#", and the format and
     * size shown beside the title are both blank. The documents say on their
     * first line that they are placeholders, and the categories are there so
     * the grouping and the category filter can be seen working.
     */
    private function fillDownloads(bool $apply): void
    {
        $samples = [
            ['Undergraduate Admission Form (Sample)', 'Admission', 'Filled in by applicants to an undergraduate programme.'],
            ['Credit Transfer Application (Sample)', 'Admission', 'For students transferring credits from another university.'],
            ['Semester Registration Form (Sample)', 'Academic', 'Submitted at the start of each semester.'],
            ['Examination Retake Form (Sample)', 'Academic', 'For students sitting a retake examination.'],
            ['Scholarship Application (Sample)', 'Financial', 'For merit and need-based scholarship applicants.'],
            ['Tuition Fee Waiver Request (Sample)', 'Financial', 'Requesting a waiver against tuition fees.'],
        ];

        foreach ($samples as [$title, $category, $description]) {
            $slug = Str::slug($title);

            if (Download::withTrashed()->where('slug', $slug)->exists()) {
                $this->alreadySampled[] = $title.' is already here.';

                continue;
            }

            $this->rows[] = ['Forms & Downloads', $title, 'a sample form, with a PDF'];

            if (! $apply) {
                continue;
            }

            $download = Download::create([
                'title' => $title,
                'slug' => $slug,
                'category' => $category,
                'description' => $description,
                'is_active' => true,
            ]);

            $download->addMediaFromString(PlaceholderPdf::make($title, [
                'This is a placeholder document, not a real university form.',
                'Replace it with the real one from the admin panel:',
                'Downloads → '.$title.' → File.',
            ]))
                ->usingFileName($slug.'.pdf')
                ->toMediaCollection('file');

            $this->records[] = ['model' => Download::class, 'id' => (int) $download->getKey()];
        }
    }

    /**
     * Everything a profile page can show, so a sample person demonstrates the
     * design in full rather than with most of its sections hidden.
     *
     * @return array<string, mixed>
     */
    private function completeProfile(string $role, string $where): array
    {
        return [
            'specialization' => 'Sample specialisation — the subjects this teacher works in.',
            'biography' => 'Sample biography, written here so the design can be shown. Replace it in the admin panel with this person\'s own.',
            'responsibilities' => sprintf('<p>Sample text describing what a %s at the %s is responsible for. Replaced from the admin panel.</p>', $role, $where),
            'office_room' => 'Room '.random_int(101, 405).', Academic Building',
            'office_hours' => 'Sun–Thu, 11:00 AM – 3:00 PM',
            'joining_date' => '2017-07-01',
            'email' => Str::slug($role).'.sample@npiub.edu.bd',
            'contact' => '01969-99'.random_int(1000, 9999),
            'linkedin' => 'https://www.linkedin.com/',
            'google_scholar' => 'https://scholar.google.com/',
            'orcid' => 'https://orcid.org/',
            'research_interests' => ['Machine learning', 'Signal processing', 'Engineering education'],
            'memberships' => ['Institution of Engineers, Bangladesh (IEB)', 'IEEE'],
            'education' => [
                ['degree' => 'PhD', 'field' => 'Engineering', 'institution' => 'Bangladesh University of Engineering & Technology', 'year' => '2012'],
                ['degree' => 'MSc', 'field' => 'Engineering', 'institution' => 'Bangladesh University of Engineering & Technology', 'year' => '2006'],
                ['degree' => 'BSc', 'field' => 'Engineering', 'institution' => 'Khulna University of Engineering & Technology', 'year' => '2003'],
            ],
            'work_experience' => [
                ['title' => $role, 'organisation' => 'NPI University of Bangladesh', 'from' => '2017', 'to' => 'Present',
                    'description' => 'Teaches undergraduate and postgraduate courses and supervises final-year projects.'],
                ['title' => 'Assistant Professor', 'organisation' => 'Khulna University of Engineering & Technology', 'from' => '2012', 'to' => '2017',
                    'description' => 'Taught core courses and ran the departmental laboratory.'],
            ],
            'publication_list' => [
                ['title' => 'A Sample Paper on Applied Machine Learning', 'authors' => 'A. Sample, B. Example',
                    'venue' => 'IEEE Transactions on Education', 'year' => '2023', 'url' => ''],
                ['title' => 'Sample Study of Laboratory Teaching Methods', 'authors' => 'A. Sample',
                    'venue' => 'Journal of Engineering Education', 'year' => '2019', 'url' => ''],
            ],
            'awards_list' => [
                ['title' => 'Best Paper Award (sample)', 'issuer' => 'International Conference on Engineering', 'year' => '2021'],
                ['title' => 'University Teaching Award (sample)', 'issuer' => 'NPI University of Bangladesh', 'year' => '2018'],
            ],
        ];
    }

    /**
     * Writes one field, but only if it is empty — and records it so --undo can
     * take it back. Anything already entered is left exactly as it is.
     */
    private function fill(Model $model, string $column, mixed $value, bool $apply, string $where, string $what): void
    {
        if (filled($model->getAttribute($column))) {
            $area = Str::plural(class_basename($model));
            $this->alreadyWritten[$area] = ($this->alreadyWritten[$area] ?? 0) + 1;

            return;
        }

        $this->rows[] = [$where, $what, $apply ? 'yes' : 'would fill'];

        if (! $apply) {
            return;
        }

        $model->forceFill([$column => $value])->save();

        $this->columns[] = ['model' => $model::class, 'id' => (int) $model->getKey(), 'column' => $column];
    }

    private function writeLedger(): void
    {
        $existing = $this->readLedger();

        file_put_contents($this->ledgerPath, json_encode([
            'columns' => array_merge($existing['columns'], $this->columns),
            'people' => array_merge($existing['people'], $this->people),
            'records' => array_merge($existing['records'], $this->records),
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    }

    /**
     * @return array{
     *     columns: array<int, array{model: class-string<Model>, id: int, column: string}>,
     *     people: array<int, int>,
     *     records: array<int, array{model: class-string<Model>, id: int}>
     * }
     */
    private function readLedger(): array
    {
        if (! is_file($this->ledgerPath)) {
            return ['columns' => [], 'people' => [], 'records' => []];
        }

        $data = json_decode((string) file_get_contents($this->ledgerPath), true);

        return [
            'columns' => is_array($data['columns'] ?? null) ? $data['columns'] : [],
            'people' => is_array($data['people'] ?? null) ? $data['people'] : [],
            'records' => is_array($data['records'] ?? null) ? $data['records'] : [],
        ];
    }

    /**
     * Puts back exactly what was written and nothing else. Fields entered by
     * hand since the fill are left alone — the ledger says a field was empty
     * when this command filled it, not that it is still sample text now.
     */
    private function undo(): int
    {
        $ledger = $this->readLedger();

        if ($ledger['columns'] === [] && $ledger['people'] === [] && $ledger['records'] === []) {
            $this->components->info('Nothing to undo — no sample content has been written on this site.');

            return self::SUCCESS;
        }

        $cleared = 0;
        $kept = 0;

        foreach ($ledger['columns'] as $entry) {
            /** @var class-string<Model> $class */
            $class = $entry['model'];

            if (! class_exists($class)) {
                continue;
            }

            $model = $class::query()->find($entry['id']);

            if (! $model) {
                continue;
            }

            // Somebody may have written the real text over the sample since.
            // Emptying that would be the command destroying their work.
            if (! $this->looksLikeSample($model->getAttribute($entry['column']))) {
                $kept++;

                continue;
            }

            $model->forceFill([$entry['column'] => null])->save();
            $cleared++;
        }

        $removed = Person::query()->whereIn('id', $ledger['people'])->get();

        foreach ($removed as $person) {
            $person->delete();
        }

        $records = 0;

        foreach ($ledger['records'] as $entry) {
            /** @var class-string<Model> $class */
            $class = $entry['model'];

            if (! class_exists($class)) {
                continue;
            }

            $record = $class::query()->find($entry['id']);

            if ($record) {
                $record->delete();
                $records++;
            }
        }

        @unlink($this->ledgerPath);

        $this->components->info(sprintf(
            '%d field(s) emptied, %d sample person(s) and %d sample record(s) removed.',
            $cleared,
            $removed->count(),
            $records
        ));

        if ($kept > 0) {
            $this->components->info($kept.' field(s) had been written over with real content and were left alone.');
        }

        $this->line('Nothing was destroyed: the people and forms are soft-deleted, and the Deleted');
        $this->line('filter in the admin panel restores any of them.');
        $this->newLine();
        $this->line('Running --apply again will not bring them back, because the deleted rows still');
        $this->line('hold their names. Restore them from that filter instead.');

        return self::SUCCESS;
    }

    /**
     * Whether a value still looks like what this command wrote. Prose says so
     * itself; a placeholder number or date cannot, so those are taken back on
     * the ledger's word alone.
     */
    private function looksLikeSample(mixed $value): bool
    {
        if (blank($value)) {
            return true;
        }

        if (! is_string($value)) {
            return true;
        }

        return Str::contains($value, ['Sample', 'sample'])
            || preg_match('/^\d{4}-\d{2}-\d{2}/', $value) === 1;
    }
}
