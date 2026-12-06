<?php

namespace App\Console\Commands;

use App\Models\Page;
use App\Models\Person;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Puts a sample office holder into offices that have nobody at all, so the page
 * design can be shown before the real names are known.
 *
 * The rule that matters is the one this does *not* break: an office with
 * anybody real in it is never touched. Sample people shadowing real ones was
 * the original fault — the real Registrar filed as staff beneath an invented
 * one — and filling only the empty offices cannot reproduce it.
 *
 * What it creates is deliberately complete: degrees, a career, publications,
 * honours, memberships, a message and contact details, so a profile page can be
 * demonstrated with every section showing rather than most of them hidden.
 *
 * The names are invented and the slugs follow the sample pattern, so
 * `npiub:repair --apply --drop-demo` removes every one of them again once the
 * real people are known.
 *
 * It will not write invented degrees onto a real person's profile. Putting a
 * doctorate somebody did not earn on a page under their own name is not a
 * demonstration, it is a claim about them.
 */
class FillEmptyOffices extends Command
{
    protected $signature = 'npiub:demo-offices {--apply : Create the sample people. Without this the command only reports.}';

    protected $description = 'Give offices with nobody in them a sample office holder, so the design can be shown. Reports first.';

    /**
     * A holder and one assistant for each office, with enough on the holder to
     * fill every section of the profile design.
     *
     * @var array<string, array{holder: array<string, mixed>, staff: array<string, mixed>}>
     */
    private const SAMPLES = [
        'office-pro-vc' => [
            'holder' => [
                'name' => 'Prof. Dr. Sample Pro-Vice-Chancellor',
                'position' => 'Pro-Vice-Chancellor',
                'specialization' => 'Academic planning, quality assurance and faculty development',
                'type' => Person::TYPE_LEADERSHIP,
            ],
            'staff' => ['name' => 'Sample Executive Assistant', 'position' => 'Executive Assistant'],
        ],
        'iqac' => [
            'holder' => [
                'name' => 'Prof. Dr. Sample Director, IQAC',
                'position' => 'Director, IQAC',
                'specialization' => 'Institutional quality assurance and accreditation',
            ],
            'staff' => ['name' => 'Sample Additional Director', 'position' => 'Additional Director, IQAC'],
        ],
        'office-proctor' => [
            'holder' => [
                'name' => 'Sample Proctor',
                'position' => 'Proctor',
                'specialization' => 'Student discipline, campus safety and welfare',
            ],
            'staff' => ['name' => 'Sample Assistant Proctor', 'position' => 'Assistant Proctor'],
        ],
        'ict-cell' => [
            'holder' => [
                'name' => 'Sample Director, ICT Cell',
                'position' => 'Director, ICT Cell',
                'specialization' => 'Campus network, systems and the student portal',
            ],
            'staff' => ['name' => 'Sample System Administrator', 'position' => 'System Administrator'],
        ],
        'office-registrar' => [
            'holder' => ['name' => 'Sample Registrar', 'position' => 'Registrar', 'specialization' => 'Records, admissions and university committees'],
            'staff' => ['name' => 'Sample Assistant Registrar', 'position' => 'Assistant Registrar'],
        ],
        'office-treasurer' => [
            'holder' => ['name' => 'Sample Treasurer', 'position' => 'Treasurer', 'specialization' => 'Budget, audit and financial governance', 'type' => Person::TYPE_LEADERSHIP],
            'staff' => ['name' => 'Sample Accounts Officer', 'position' => 'Accounts Officer'],
        ],
        'office-controller' => [
            'holder' => ['name' => 'Sample Controller of Examinations', 'position' => 'Controller of Examinations', 'specialization' => 'Examinations, results and certificates'],
            'staff' => ['name' => 'Sample Exam Officer', 'position' => 'Exam Officer'],
        ],
        'office-finance-accounts' => [
            'holder' => ['name' => 'Sample Director, Finance & Accounts', 'position' => 'Director, Finance & Accounts', 'specialization' => 'Accounts, payroll and procurement'],
            'staff' => ['name' => 'Sample Senior Accountant', 'position' => 'Senior Accountant'],
        ],
        'library' => [
            'holder' => ['name' => 'Sample Librarian', 'position' => 'Librarian', 'specialization' => 'Collections, digital resources and reader services'],
            'staff' => ['name' => 'Sample Assistant Librarian', 'position' => 'Assistant Librarian'],
        ],
        'office-admission' => [
            'holder' => ['name' => 'Sample Director, Admissions', 'position' => 'Director, Admissions', 'specialization' => 'Admissions, counselling and outreach'],
            'staff' => ['name' => 'Sample Admission Officer', 'position' => 'Admission Officer'],
        ],
        'office-vice-chancellor' => [
            'holder' => [
                'name' => 'Prof. Dr. Sample Vice-Chancellor', 'position' => 'Vice Chancellor',
                'specialization' => 'Academic leadership and institutional development',
                'type' => Person::TYPE_LEADERSHIP, 'message' => 'vice-chancellors-message',
            ],
            'staff' => ['name' => 'Sample Personal Officer', 'position' => 'Personal Officer to the Vice-Chancellor'],
        ],
    ];

    public function handle(): int
    {
        $apply = (bool) $this->option('apply');

        $this->info($apply
            ? 'NPIUB SAMPLE OFFICES — creating sample people where an office has nobody.'
            : 'NPIUB SAMPLE OFFICES — report only. Nothing is created. Re-run with --apply to write.');
        $this->newLine();

        $offices = Page::query()
            ->where('menu_group', Page::GROUP_OFFICES)
            ->where('slug', '!=', 'offices')
            ->orderBy('sort_order')->orderBy('title')
            ->get();

        $rows = [];
        $skipped = [];

        foreach ($offices as $office) {
            $existing = Person::query()->where('office_page_id', $office->id)->count();

            // The one rule this must not break. An office with anybody in it is
            // left exactly as it is, real or sample.
            if ($existing > 0) {
                $skipped[] = sprintf('%s — %d person(s) already listed', $office->title, $existing);

                continue;
            }

            $sample = self::SAMPLES[$office->slug] ?? null;

            if (! $sample) {
                $skipped[] = $office->title.' — no sample written for this office';

                continue;
            }

            $rows[] = [$office->title, $sample['holder']['name'], 'office holder'];
            $rows[] = ['', $sample['staff']['name'], 'staff'];

            if ($apply) {
                $this->create($office, $sample['holder'], true);
                $this->create($office, $sample['staff'], false);
            }
        }

        if ($rows === []) {
            $this->components->info('Every office has somebody in it. Nothing to fill.');
        } else {
            $this->table(['Office', 'Person', $apply ? 'Created as' : 'Would be created as'], $rows);
        }

        $this->adviser($apply);

        foreach ($skipped as $message) {
            $this->components->info('Left alone: '.$message);
        }

        $this->newLine();
        $this->line($apply
            ? 'Done. Remove them all again later with: php artisan npiub:repair --apply --drop-demo'
            : 'Nothing was created. Run again with --apply to create them.');

        return self::SUCCESS;
    }

    /**
     * A sample Adviser for the Advisory Body.
     *
     * This used to attach the person to the faculty-deans page as well, so a
     * card for them stood above the deans. That card has been taken off at
     * the owner's request, so attaching them to that page would now create a
     * link nothing follows. The person is still worth creating: they are a
     * TYPE_ADVISER, so the Advisory Body page lists them, and that page is a
     * roster with a Chief Advisor at its head that is hard to judge empty.
     *
     * It belongs here rather than in a migration for the reason the rest of
     * this command exists: a migration runs on every deployment and on every
     * test database, and content that appears without anybody asking for it is
     * content nobody can account for. Somebody types --apply, or it does not
     * happen.
     *
     * The name says what it is. A made-up name that reads like a real one would
     * stand on a public page as this university's Adviser, and nobody looking
     * at it would know to doubt it.
     */
    private function adviser(bool $apply): void
    {
        $page = Page::query()->where('slug', 'faculty-deans')->first();

        if ($page === null) {
            return;
        }

        if (Person::query()->where('type', Person::TYPE_ADVISER)->exists()) {
            $this->components->info('Left alone: Advisory Body — an adviser already exists.');

            return;
        }

        $name = 'Prof. Dr. Sample Adviser';

        $this->table(
            ['Page', 'Person', $apply ? 'Created as' : 'Would be created as'],
            [['Advisory Body', $name, 'an Adviser']],
        );

        if (! $apply) {
            return;
        }

        $person = Person::firstOrCreate(
            ['name' => $name],
            [
                'slug' => Str::slug($name),
                // An adviser to the university is not a teacher, and is not an
                // office holder either. Filed as faculty they join the
                // teaching directory and stand among the lecturers — which is
                // where the university found one of their own. Filed as
                // leadership with no office they fell into the catch-all at
                // the foot of the administration page, under "Other Officers".
                // They have a list of their own now.
                'type' => Person::TYPE_ADVISER,
                'position' => 'Adviser',
                'is_active' => true,
                'priority' => 0,
            ],
        );

        // The panel that draws the adviser has a supporting line, contacts and
        // a way through to the profile. A record carrying only a name and a
        // post leaves most of it blank, and a design cannot be judged on a
        // record that fills a fifth of it — which is the whole reason these
        // samples exist.
        $person->forceFill($this->fullProfile(
            ['position' => 'Adviser', 'specialization' => 'Academic policy, curriculum and faculty development'],
            $page,
        ) + [
            'email' => 'adviser@npiub.edu.bd',
            'contact' => '01969-99'.random_int(1000, 9999),
            'designation' => 'Adviser (Academic)',
        ])->save();

        Cache::flush();
    }

    /**
     * @param  array<string, mixed>  $sample
     */
    private function create(Page $office, array $sample, bool $isHead): void
    {
        $attributes = [
            // The Vice-Chancellor, the Pro-Vice-Chancellor and the Treasurer
            // are the university's leadership, not its officers, and the
            // difference is not a label: only leadership carries a message, so
            // a sample Vice-Chancellor filed as an officer could not
            // demonstrate the one panel this office page exists for — and
            // their profile sat at /officers/ while the real one sits at
            // /offices/.
            'type' => $sample['type'] ?? Person::TYPE_OFFICER,
            'position' => $sample['position'],
            'office_type' => $office->title,
            'office_page_id' => $office->id,
            'is_office_head' => $isHead,
            'is_active' => true,
            'priority' => $isHead ? 1 : 5,
            'email' => Str::slug($sample['position']).'@npiub.edu.bd',
            'contact' => '01969-99'.random_int(1000, 9999),
        ];

        if ($isHead) {
            $attributes = array_merge($attributes, $this->fullProfile($sample, $office));
        }

        $person = Person::updateOrCreate(
            // The sample slug pattern, so --drop-demo finds them again.
            ['slug' => Str::slug($sample['name']).'-'.$office->slug],
            array_merge(['name' => $sample['name']], $attributes),
        );

        if ($isHead && isset($sample['message'])) {
            $this->wireMessage($office, $person, (string) $sample['message']);
        }
    }

    /**
     * Join the office page, the message page and the person who wrote it.
     *
     * The office page can show a holder's message in a panel at the top, which
     * is the thing most people open the page for. Nothing in the seed data
     * ever set that up, so the design had never once appeared on a sample
     * site: the panel needs an office page pointing at a message page, and a
     * message page pointing at a person, and the three were never joined.
     *
     * The words are copied onto the person as well, because that is where the
     * profile page reads them from. Leaving them only on the page gave the
     * office page a message and "View full profile" none.
     */
    private function wireMessage(Page $office, Person $person, string $messageSlug): void
    {
        $message = Page::query()->where('slug', $messageSlug)->first();

        if ($message === null) {
            return;
        }

        // Straight to the table: Eloquent caches a model's column list for the
        // life of the process, and these columns arrived in later migrations.
        if (blank($message->feature_person_id)) {
            DB::table('pages')->where('id', $message->id)
                ->update(['feature_person_id' => $person->id, 'updated_at' => now()]);
        }

        if (blank($office->message_page_id)) {
            DB::table('pages')->where('id', $office->id)
                ->update(['message_page_id' => $message->id, 'updated_at' => now()]);
        }

        if (blank($person->home_message) && filled($message->content)) {
            $person->forceFill(['home_message' => $message->content])->save();
        }
    }

    /**
     * Everything a profile page can show, so the design demonstrates in full
     * rather than with most of its sections hidden for want of content.
     *
     * @param  array<string, mixed>  $sample
     * @return array<string, mixed>
     */
    private function fullProfile(array $sample, Page $office): array
    {
        return [
            'specialization' => $sample['specialization'] ?? null,
            'office_room' => 'Room '.random_int(101, 405).', Admin Building',
            'office_hours' => 'Sun–Thu, 10:00 AM – 4:00 PM',
            'joining_date' => '2019-01-06',
            'linkedin' => 'https://www.linkedin.com/',
            'google_scholar' => 'https://scholar.google.com/',
            'orcid' => 'https://orcid.org/',
            'responsibilities' => '<p>This is sample text so the office page can be shown before the real details are known. '
                .'It describes what the '.$office->title.' is responsible for, and is replaced by the real description in the admin panel.</p>',
            'biography' => 'Sample biography. Replace this with the office holder’s own, written in the admin panel.',
            'research_interests' => ['Higher education policy', 'Quality assurance', 'Academic administration'],
            'memberships' => ['Institution of Engineers, Bangladesh (IEB)', 'Bangladesh University Grants Commission panel'],
            'education' => [
                ['degree' => 'PhD', 'field' => 'Education Management', 'institution' => 'University of Dhaka', 'year' => '2008'],
                ['degree' => 'MSc', 'field' => 'Applied Statistics', 'institution' => 'BUET', 'year' => '2001'],
                ['degree' => 'BSc', 'field' => 'Applied Statistics', 'institution' => 'BUET', 'year' => '1998'],
            ],
            'work_experience' => [
                ['title' => $sample['position'], 'organisation' => 'NPI University of Bangladesh', 'from' => '2019', 'to' => 'Present',
                    'description' => 'Leads the office and its staff, and sits on the university’s standing committees.'],
                ['title' => 'Associate Professor', 'organisation' => 'Khulna University of Engineering & Technology', 'from' => '2010', 'to' => '2019',
                    'description' => 'Taught and supervised postgraduate research.'],
            ],
            'publication_list' => [
                ['title' => 'Quality Assurance in Private Universities: A Bangladesh Case Study', 'authors' => 'A. Sample, B. Example',
                    'venue' => 'Journal of Higher Education Policy', 'year' => '2023', 'url' => ''],
                ['title' => 'Outcome-Based Curriculum Design for Engineering Programmes', 'authors' => 'A. Sample',
                    'venue' => 'Journal of Engineering Education', 'year' => '2020', 'url' => ''],
            ],
            'awards_list' => [
                ['title' => 'University Award for Administrative Excellence', 'issuer' => 'NPI University of Bangladesh', 'year' => '2022'],
                ['title' => 'Commonwealth Academic Fellowship', 'issuer' => 'Commonwealth Scholarship Commission', 'year' => '2012'],
            ],
        ];
    }
}
