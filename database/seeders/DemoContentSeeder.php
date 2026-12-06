<?php

namespace Database\Seeders;

use App\Models\Faculty;
use App\Models\Page;
use App\Models\Person;
use App\Models\Program;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Fills demonstration values into fields that are still empty, so an editor can
 * see how the complete design looks before they replace the samples with real
 * content. Strictly fill-if-empty: every write is guarded so nothing an admin
 * has already entered is ever overwritten. Safe to run repeatedly.
 */
class DemoContentSeeder extends Seeder
{
    public function run(): void
    {
        $this->fillAlumni();
        $this->fillPrograms();
        $this->fillPeople();
        $this->linkMessagePages();
        $this->linkDeans();
    }

    /**
     * Assign a dean to each faculty that has none, so the "Deans of Faculty"
     * page and the department "Message from the Dean" section show the full
     * design. Fill-if-empty: a dean an admin has already set is never changed.
     * The dean is picked from the faculty's own departments, preferring the
     * most senior teaching staff.
     */
    private function linkDeans(): void
    {
        Faculty::query()->with('departments')->get()->each(function (Faculty $faculty) {
            // Assign a dean when none is set — the most senior teaching member of
            // one of the faculty's own departments.
            if (blank($faculty->dean_person_id)) {
                $deptIds = $faculty->departments->pluck('id');
                if ($deptIds->isNotEmpty()) {
                    $dean = Person::query()
                        ->where('type', Person::TYPE_FACULTY)
                        ->where('is_active', true)
                        ->whereIn('department_id', $deptIds)
                        ->orderByRaw("CASE
                            WHEN designation LIKE '%Professor%' AND designation NOT LIKE '%Assistant%' AND designation NOT LIKE '%Associate%' THEN 0
                            WHEN designation LIKE '%Associate Professor%' THEN 1
                            WHEN designation LIKE '%Professor%' THEN 2
                            ELSE 3 END")
                        ->orderBy('id')
                        ->first();

                    if ($dean) {
                        $faculty->dean_person_id = $dean->id;
                    }
                }
            }

            // Seed a dean message when blank — whether the dean was just assigned
            // or was already set — so the Deans page and the department "Message
            // from the Dean" section always show the full design. Fill-if-empty.
            if ($faculty->dean_person_id && blank($faculty->dean_message)) {
                $faculty->dean_message = $this->deanMessage($faculty->name);
            }

            // A short, dignified line for the Deans card (full message on profile).
            if ($faculty->dean_person_id && blank($faculty->dean_quote)) {
                $faculty->dean_quote = $this->deanQuote($faculty->id);
            }

            if ($faculty->isDirty()) {
                $faculty->save();
            }
        });
    }

    private function deanQuote(int $facultyId): string
    {
        $quotes = [
            'A university is measured by the character of its graduates — here we shape both the mind and the conscience.',
            'We believe education should be rigorous in knowledge and generous in values.',
            'Our purpose is to prepare graduates who lead with skill, integrity and genuine care for others.',
        ];

        return $quotes[$facultyId % count($quotes)];
    }

    private function deanMessage(string $facultyName): string
    {
        $short = Str::of($facultyName)->replaceFirst('Faculty of ', '');

        return "<p>Welcome to the {$facultyName} at NPI University of Bangladesh. Our departments bring together dedicated teachers and motivated students in a shared pursuit of knowledge and practical skill.</p>"
            ."<p>In {$short}, we balance strong theoretical foundations with hands-on, real-world learning — through modern laboratories, projects and close mentorship. Our aim is to prepare graduates who are not only technically capable, but thoughtful and ready to serve their communities.</p>"
            .'<p>I invite you to explore our programmes and to become part of a faculty that takes genuine pride in the success of every student.</p>';
    }

    /**
     * Link the VC / Chairman message pages to the person shown beside them, and
     * seed each leader's message onto their own record — the single source of
     * truth used by both the message page and the home teaser. Fill-if-empty.
     */
    private function linkMessagePages(): void
    {
        $vc = Person::where('type', Person::TYPE_LEADERSHIP)->where('position', 'like', '%Vice Chancellor%')->first()
            ?? Person::where('slug', 'vice-chancellor')->first();

        $chairman = Person::where('type', Person::TYPE_TRUSTEE)
            ->where('position', 'like', '%Chairman%')
            ->where('position', 'not like', '%Vice%')
            ->first();

        $messages = [
            'vice-chancellors-message' => [$vc, $this->vcMessage(), 'A university is, above all, its people.'],
            'chairmans-message' => [$chairman, $this->chairmanMessage(), 'Quality education, made accessible, can transform lives.'],
        ];

        foreach ($messages as $slug => [$person, $message, $quote]) {
            if (! $person) {
                continue;
            }

            $this->fillBlank($person, [
                'home_message' => $message,
                'home_quote' => $quote,
            ]);

            $page = Page::where('slug', $slug)->first();
            if ($page && blank($page->feature_person_id)) {
                $page->feature_person_id = $person->id;
                $page->save();
            }
        }
    }

    private function vcMessage(): string
    {
        return '<p>Welcome to NPI University of Bangladesh. As Vice-Chancellor, it is my privilege to lead an academic community that is united by a shared purpose — to provide education of real quality and to help every student reach their full potential.</p>'
            .'<p>A university is, above all, its people. Our faculty are committed teachers and scholars who care deeply about their students’ success, both in the classroom and beyond it. We continue to strengthen our programmes, expand hands-on learning, and build the facilities and support that today’s students need.</p>'
            .'<p>We measure our success not only by results and degrees, but by the character of our graduates — their integrity, their skills and their readiness to contribute to society. I encourage you to explore all that NPIUB has to offer, and I look forward to welcoming you to our campus.</p>';
    }

    private function chairmanMessage(): string
    {
        return '<p>It is my great pleasure to welcome you to NPI University of Bangladesh. Since our founding in 2015, we have been guided by a single conviction: that quality higher education, made affordable and accessible, can transform lives and strengthen the nation.</p>'
            .'<p>We established this university to open doors — to give capable, hard-working students, whatever their background, a place to learn, to grow and to prepare for a meaningful career. That mission continues to guide every decision the Board of Trustees makes.</p>'
            .'<p>Our university brings together dedicated teachers, modern facilities and a curriculum that balances knowledge with character. On behalf of the Board of Trustees, I warmly invite you to become part of the NPIUB family and to join us on this journey of learning, discovery and service.</p>';
    }

    /** Copy a value into a model attribute only when it is currently blank. */
    private function fillBlank($model, array $values): void
    {
        $dirty = false;
        foreach ($values as $field => $value) {
            if (blank($model->{$field})) {
                $model->{$field} = $value;
                $dirty = true;
            }
        }
        if ($dirty) {
            $model->save();
        }
    }

    /**
     * Nothing. Deliberately.
     *
     * This used to write a quote, a biography and a list of achievements into
     * every alumnus record that had those fields empty, so the design could be
     * seen filled in. The records are real graduates, named. The result was
     * published prose in their name that they never said:
     *
     *   "My time at NPI University of Bangladesh gave me the foundation and
     *    confidence to build a career as {position}."
     *
     * — on seven of the eight alumni on the live home page, word for word the
     * same sentence under seven different faces. The biography went further and
     * narrated their career; the achievements list credited them with things
     * nobody had checked. Worse, an alumnus whose employer the university had
     * not filled in was assigned one from a hard-coded list of eight real
     * companies, by position in the loop: $employers[$i % 8]. That publishes a
     * claim that a named person works somewhere they may never have worked.
     *
     * A demo seeder filling in a layout is a reasonable idea for a product with
     * invented users. It is not reasonable for a university's real graduates,
     * and the brief is explicit: do not invent student experiences, and do not
     * fabricate testimonials.
     *
     * The design does not need it. Every one of these fields is already guarded
     * in the templates, so an empty one simply leaves its section out.
     */
    private function fillAlumni(): void
    {
        // Intentionally empty. See above.
    }

    private function fillPrograms(): void
    {
        Program::query()->get()->each(function (Program $p) {
            $isGrad = str_contains(strtolower((string) $p->level), 'grad')
                || str_contains(strtolower((string) $p->degree), 'master');
            $credits = $isGrad ? 40 : 150;

            $this->fillBlank($p, [
                'total_credits' => $credits,
                'credit_hours' => $credits,
            ]);
        });
    }

    /**
     * A job title, and nothing anybody could try to use.
     *
     * This used to give every faculty member and officer an office, an email
     * address and a telephone number, all three computed from their database
     * id: "Academic Building A, Room 213", name.surname@npiub.edu.bd, and
     * 01700-000042. None of it was true. A visitor who rang that number
     * reached whoever really owns it; a visitor who wrote to that address
     * reached nobody; and a reader had no way to tell any of it from the
     * contact details the university had actually entered, because by then it
     * was sitting in the same database column.
     *
     * It has not reached the live data -- four faculty profiles on staging
     * carry none of it -- but DEPLOYMENT.md tells the operator to run
     * `db:seed --force` on the server, so it was one documented command from
     * publishing a fake phone number for every member of staff.
     *
     * The designation stays. "Lecturer" or "Officer" where the university has
     * not given a title is a category, not a claim about a person, and the
     * directory needs something to group by.
     */
    private function fillPeople(): void
    {
        Person::query()->whereIn('type', [Person::TYPE_FACULTY, Person::TYPE_OFFICER])->get()
            ->each(function (Person $person) {
                $default = $person->type === Person::TYPE_OFFICER ? 'Officer' : 'Lecturer';

                $this->fillBlank($person, [
                    'designation' => $person->position ?: $default,
                ]);
            });
    }
}
