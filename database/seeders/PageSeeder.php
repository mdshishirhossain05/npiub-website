<?php

namespace Database\Seeders;

use App\Models\Page;
use App\Models\Person;
use App\Support\OfficeNames;
use Illuminate\Database\Seeder;

/**
 * Seeds the university's information architecture exactly as specified by the
 * ICT Cell navigation form — About, Offices, Academic, Admission, Faculty &
 * Staff, Research and Quick Links. Idempotent: pages are matched by slug,
 * hierarchy and menu metadata are always refreshed, and existing hand-edited
 * content is never overwritten (starter content is only written when empty).
 */
class PageSeeder extends Seeder
{
    public function run(): void
    {
        foreach (self::pages() as $page) {
            $parentId = null;
            if (! empty($page['parent'])) {
                $parentId = Page::where('slug', $page['parent'])->value('id');
            }

            $existing = Page::withTrashed()->where('slug', $page['slug'])->first();

            $attributes = [
                'title' => $page['title'],
                'parent_id' => $parentId,
                'menu_group' => $page['group'] ?? null,
                'icon' => $page['icon'] ?? null,
                'excerpt' => $page['excerpt'] ?? null,
                'sort_order' => $page['sort'] ?? 0,
                'show_in_menu' => $page['menu'] ?? true,
                'is_published' => true,
            ];

            // Seed body content when the page is new, still empty, or still
            // holds the auto-generated "coming soon" placeholder — but never
            // clobber real content an editor has already written. A page may
            // also declare a 'starter' signature: a phrase unique to an older
            // seeded draft. When the live content still contains that phrase it
            // has not been hand-edited, so refreshing it to the richer starter
            // is safe.
            $isPlaceholder = $existing && str_contains((string) $existing->content, 'will be published soon');
            $isOldStarter = $existing && ! empty($page['starter'])
                && str_contains((string) $existing->content, $page['starter']);
            if (! $existing || blank($existing->content) || $isPlaceholder || $isOldStarter) {
                $attributes['content'] = $page['content'] ?? self::placeholder($page['title']);
            }

            // Only set the roster when this seed entry specifies one, so an
            // admin's choice on other pages is never overwritten.
            if (array_key_exists('roster', $page)) {
                $attributes['roster_type'] = $page['roster'];
            }

            // A special layout (e.g. the VC / Chairman message) when specified.
            if (array_key_exists('template', $page)) {
                $attributes['template'] = $page['template'];
            }

            Page::withTrashed()->updateOrCreate(['slug' => $page['slug']], $attributes);
        }
    }

    private static function placeholder(string $title): string
    {
        return '<p>Content for “'.e($title).'” will be published soon. This page is managed from the admin panel.</p>';
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function pages(): array
    {
        $p = fn (string $t) => '<p>'.$t.'</p>';

        return array_merge(
            self::aboutPages($p),
            self::officePages($p),
            [[
                // Academic hub — the Academic menu links here; faculties,
                // departments and programmes are listed dynamically in the nav.
                'title' => 'Academic Information', 'slug' => 'academic-information', 'menu' => false,
                'icon' => 'academic-cap',
                'excerpt' => 'Faculties, departments, programmes and the academic framework of NPIUB.',
                'content' => $p('NPI University of Bangladesh delivers its programmes through three faculties — Engineering, Business Studies and Arts &amp; Humanities — each comprising academic departments that offer undergraduate and graduate programmes built on a credit-hour system.'),
            ]],
            self::admissionPages($p),
            self::researchPages($p),
            self::quickLinkPages($p),
            self::hiddenPages(),
        );
    }

    /** ABOUT — per ICT: About NPIUB, Mission & Vision, Chairman's Message, Board of Trustees, Advisory Body, Syndicate, Academic Council. */
    private static function aboutPages(callable $p): array
    {
        return [
            [
                'title' => 'About NPIUB', 'slug' => 'about', 'group' => Page::GROUP_ABOUT,
                'sort' => 1, 'icon' => 'building-library',
                'excerpt' => 'An overview of NPI University of Bangladesh — our identity, purpose and campus.',
                'starter' => 'modern institution of higher education',
                'content' => $p('NPI University of Bangladesh (North Pacific International University of Bangladesh) is a UGC-recognised private university established in 2015 at 495, Basta, Singair, Manikganj. The university is committed to affordable, quality higher education that prepares graduates for meaningful careers and responsible citizenship.')
                    .'<h2>Who we are</h2>'
                    .$p('From its founding, NPIUB has pursued a simple but ambitious goal: to make higher education of real quality accessible to capable students, whatever their background. Today the university serves students across three faculties — Engineering, Business Studies and Arts &amp; Humanities — through a modern, credit-hour curriculum.')
                    .'<h2>What sets us apart</h2>'
                    .'<ul>'
                    .'<li><strong>Affordable, quality education</strong> — rigorous academics kept within reach of ordinary families.</li>'
                    .'<li><strong>Practical, hands-on learning</strong> — laboratories, projects and industry exposure alongside theory.</li>'
                    .'<li><strong>Dedicated teachers</strong> — a committed faculty who mentor students inside and outside the classroom.</li>'
                    .'<li><strong>Values &amp; character</strong> — graduates prepared to serve their communities with integrity.</li>'
                    .'</ul>'
                    .'<h2>Our campus</h2>'
                    .$p('The university’s campus at Singair, Manikganj provides a calm, focused environment for study, with classrooms, laboratories, a central library and the facilities that student life requires.'),
            ],
            [
                'title' => 'Mission & Vision', 'slug' => 'vision-mission', 'group' => Page::GROUP_ABOUT,
                'parent' => 'about', 'sort' => 2, 'icon' => 'flag',
                'excerpt' => 'The purpose and long-term aspiration that guide the university.',
                'content' => '<h2>Our Vision</h2>'.$p('To be a centre of excellence in higher education that nurtures skilled, ethical and innovative graduates capable of contributing to national and global development.')
                    .'<h2>Our Mission</h2>'.$p('To deliver quality, accessible education; to advance knowledge through teaching and research; and to instil values of integrity, discipline and service in every student.'),
            ],
            [
                'title' => 'Message of the Honorable Chairman', 'slug' => 'chairmans-message', 'group' => Page::GROUP_ABOUT,
                'parent' => 'about', 'sort' => 3, 'icon' => 'chat-bubble-left-right',
                'template' => 'leadership-message',
                'excerpt' => 'A welcome from the Honorable Chairman of the Board of Trustees.',
                'starter' => 'Chairman, Board of Trustees, NPI University of Bangladesh',
                'content' => $p('It is my great pleasure to welcome you to NPI University of Bangladesh. Since our founding in 2015, we have been guided by a single conviction: that quality higher education, made affordable and accessible, can transform lives and strengthen the nation.')
                    .$p('We established this university to open doors — to give capable, hard-working students, whatever their background, a place to learn, to grow and to prepare for a meaningful career. That mission continues to guide every decision the Board of Trustees makes.')
                    .$p('Our university brings together dedicated teachers, modern facilities and a curriculum that balances knowledge with character. We are committed to nurturing graduates who are not only skilled professionals but also ethical, responsible citizens who will serve their families, their communities and their country.')
                    .$p('On behalf of the Board of Trustees, I warmly invite you to become part of the NPIUB family and to join us on this journey of learning, discovery and service.'),
            ],
            [
                'title' => "Vice-Chancellor's Message", 'slug' => 'vice-chancellors-message', 'group' => Page::GROUP_ABOUT,
                'parent' => 'about', 'sort' => 4, 'icon' => 'chat-bubble-left-right', 'menu' => false,
                'template' => 'leadership-message',
                'excerpt' => 'A message from the Vice-Chancellor of NPI University of Bangladesh.',
                'starter' => 'will be published soon',
                'content' => $p('Welcome to NPI University of Bangladesh. As Vice-Chancellor, it is my privilege to lead an academic community that is united by a shared purpose — to provide education of real quality and to help every student reach their full potential.')
                    .$p('A university is, above all, its people. Our faculty are committed teachers and scholars who care deeply about their students’ success, both in the classroom and beyond it. We continue to strengthen our programmes, expand hands-on learning, and build the facilities and support that today’s students need.')
                    .$p('We measure our success not only by results and degrees, but by the character of our graduates — their integrity, their skills and their readiness to contribute to society. I encourage you to explore all that NPIUB has to offer, and I look forward to welcoming you to our campus.'),
            ],
            [
                'title' => 'Board of Trustees', 'slug' => 'board-of-trustees', 'group' => Page::GROUP_ABOUT,
                'parent' => 'about', 'sort' => 4, 'icon' => 'user-group', 'roster' => 'trustee',
                'excerpt' => 'The Board of Trustees (BOT) that provides governance and strategic direction.',
                'content' => $p('The Board of Trustees (BOT) is the highest governing body of NPI University of Bangladesh. Constituted under the Private University Act, the Board sets the university’s strategic direction, safeguards its resources and ensures that its academic and administrative affairs are conducted with integrity and in the public interest.')
                    .$p('The Board is composed of distinguished educationists, professionals and philanthropists committed to the advancement of higher education in Bangladesh. The names and profiles of the current members are published here.'),
            ],
            [
                'title' => 'Advisory Body', 'slug' => 'advisory-body', 'group' => Page::GROUP_ABOUT,
                'parent' => 'about', 'sort' => 5, 'icon' => 'users',
                'excerpt' => 'Distinguished advisers who guide the growth of the university.',
                'starter' => 'The members of the Advisory Body are listed here.',
                // The page's last line promises names, and until advisers had
                // a list of their own no roster could keep that promise:
                // "leadership" would have listed the Vice-Chancellor and the
                // Registrar alongside them.
                'roster' => Person::TYPE_ADVISER,
                'content' => $p('The Advisory Body brings together respected academics, industry leaders and public figures who lend their experience and counsel to NPI University of Bangladesh. Their guidance helps the university align its programmes with national development priorities and the evolving needs of employers.')
                    .'<h2>How the Advisory Body helps</h2>'
                    .'<ul>'
                    .'<li>Advises on academic direction and the relevance of programmes.</li>'
                    .'<li>Strengthens links between the university, industry and the community.</li>'
                    .'<li>Shares perspective on national priorities and the changing needs of employers.</li>'
                    .'</ul>'
                    .$p('The members of the Advisory Body are drawn from academia, industry and public service. Their names and profiles are published here.'),
            ],
            [
                // The largest thing the university does, and the photographs of
                // the third one are the banner on the front page — with nowhere
                // to send anybody from it.
                'title' => 'Convocation', 'slug' => 'convocation', 'group' => Page::GROUP_ABOUT,
                'parent' => 'about', 'sort' => 7, 'icon' => 'academic-cap',
                'excerpt' => 'The ceremony at which graduates receive their degrees.',
                'content' => $p('Convocation is the ceremony at which the university confers its degrees. Graduates of every faculty are presented to the Chancellor, receive their certificates in person, and are admitted formally to the body of alumni of NPI University of Bangladesh.')
                    .'<h2>Who takes part</h2>'
                    .$p('Every student who has completed the requirements of their programme and whose results have been approved by the Academic Council is eligible to attend. Registration opens ahead of each ceremony and is announced on the Notices page.')
                    .'<h2>Academic dress</h2>'
                    .$p('Graduands wear the gown and hood of their degree, which the university issues on the day. Details of collection and return are sent to each registered graduand.')
                    .'<h2>Guests</h2>'
                    .$p('Each graduand may bring guests, subject to the capacity of the venue. Guest passes are issued with the graduand’s own registration.')
                    .$p('Photographs from previous convocations are in the <a href="/gallery">gallery</a>, and dates for the next ceremony are announced in <a href="/notices">notices</a>.'),
            ],
            [
                'title' => 'Syndicate', 'slug' => 'syndicate', 'group' => Page::GROUP_ABOUT,
                'parent' => 'about', 'sort' => 6, 'icon' => 'user-group',
                'excerpt' => 'The principal executive body of the university.',
                // The page's own last line said its composition "is published
                // here", and nothing published it: there was no kind of person
                // to list, so the Syndicate was named on the home page and
                // shown nowhere. The roster keeps the promise the page makes.
                'roster' => Person::TYPE_SYNDICATE,
                'content' => $p('The Syndicate is the principal executive body of NPI University of Bangladesh. It implements the policies of the Board of Trustees, oversees the general administration of the university, and takes decisions on financial, personnel and operational matters within its authority.')
                    .$p('The Syndicate is chaired by the Vice-Chancellor and includes senior members of the university and external representatives. Its current composition is published here.'),
            ],
            [
                'title' => 'Academic Council', 'slug' => 'academic-council', 'group' => Page::GROUP_ABOUT,
                'parent' => 'about', 'sort' => 7, 'icon' => 'academic-cap',
                'excerpt' => 'The body responsible for academic standards and policy.',
                // The page existed and said its members "are listed here".
                // Nothing listed them: there was no kind of person to list,
                // so the closing line of the page promised something the site
                // could not show. The roster keeps that promise.
                'roster' => Person::TYPE_ACADEMIC_COUNCIL,
                'content' => $p('The Academic Council is the highest academic authority of NPI University of Bangladesh. It is responsible for the maintenance of standards of teaching, learning, research and examinations across all faculties and departments.')
                    .$p('The Council approves curricula, academic regulations and the award of degrees, and advises the Syndicate on all academic matters. Its members are drawn from the university’s senior academics and are listed here.'),
            ],
            [
                'title' => 'Committees', 'slug' => 'committees', 'group' => Page::GROUP_ABOUT,
                'parent' => 'about', 'sort' => 8,
                'excerpt' => 'University committees for governance, academic affairs and student services.',
                'content' => '<ul>'
                    .'<li>Finance Committee</li>'
                    .'<li>Teacher &amp; Officer Recruitment Committee</li>'
                    .'<li>Disciplinary Committee</li>'
                    .'<li>Curriculum Committee</li>'
                    .'<li>Quality Assurance Committee (QAC)</li>'
                    .'<li>Sexual Harassment Prevention &amp; Complaint Committee</li>'
                    .'<li>Anti-Ragging &amp; Bullying Prevention Committee</li>'
                    .'<li>Admission &amp; Scholarship Committee</li>'
                    .'<li>Research &amp; Publication Committee</li>'
                    .'<li>Examination Committee</li>'
                    .'<li>Library Committee</li>'
                    .'<li>Purchase &amp; Procurement Committee</li>'
                    .'</ul>',
            ],
            [
                'title' => 'History', 'slug' => 'history', 'group' => Page::GROUP_ABOUT,
                'parent' => 'about', 'sort' => 8, 'icon' => 'clock', 'menu' => false,
                'excerpt' => 'The story of NPI University of Bangladesh, from its founding to today.',
                'starter' => 'began with a clear purpose',
                'content' => $p('NPI University of Bangladesh was established in 2015 with the approval of the University Grants Commission (UGC) and the Government of Bangladesh, under the vision of a group of educationists and philanthropists who believed that quality higher education should be within reach of every capable student.')
                    .$p('The university opened its doors at Singair, Manikganj, beginning with a small number of programmes and a clear commitment to affordable, practical education. From those early days it has grown steadily — adding faculties, departments and facilities while holding to its founding values.')
                    .'<h2>Milestones</h2>'
                    .'<ul>'
                    .'<li><strong>2015</strong> — NPI University of Bangladesh is founded and receives UGC recognition.</li>'
                    .'<li><strong>Early years</strong> — the first programmes in engineering, business and the humanities begin.</li>'
                    .'<li><strong>Growth</strong> — faculties, departments and campus facilities expand to meet student demand.</li>'
                    .'<li><strong>Today</strong> — a growing academic community serving students across three faculties.</li>'
                    .'</ul>',
            ],
            [
                'title' => 'NPIUB at a Glance', 'slug' => 'at-a-glance', 'group' => Page::GROUP_ABOUT,
                'parent' => 'about', 'sort' => 9, 'icon' => 'chart-bar', 'menu' => false,
                'excerpt' => 'Key facts about NPI University of Bangladesh at a glance.',
                'starter' => 'University Grants Commission (UGC) of Bangladesh',
                'content' => $p('A quick overview of NPI University of Bangladesh — who we are and what we offer.')
                    .'<h2>Key facts</h2>'
                    .'<ul>'
                    .'<li><strong>Established:</strong> 2015</li>'
                    .'<li><strong>Recognition:</strong> Approved by the UGC and the Government of Bangladesh</li>'
                    .'<li><strong>Location:</strong> 495, East Basta, Singair, Manikganj, Dhaka</li>'
                    .'<li><strong>Faculties:</strong> Engineering, Business Studies, and Arts &amp; Humanities</li>'
                    .'<li><strong>Academic system:</strong> Semester-based, credit-hour curriculum</li>'
                    .'<li><strong>Programmes:</strong> Undergraduate and graduate degrees across departments</li>'
                    .'</ul>'
                    .$p('For detailed statistics, programme information and admission requirements, explore the relevant sections of this website or contact the Admission Office.'),
            ],
            [
                'title' => 'Why NPIUB', 'slug' => 'why-npiub', 'group' => Page::GROUP_ABOUT,
                'parent' => 'about', 'sort' => 10, 'icon' => 'star', 'menu' => false,
                'excerpt' => 'Reasons to choose NPI University of Bangladesh.',
                'starter' => 'Affordable, UGC-recognised degrees',
                'content' => $p('Choosing a university is one of the most important decisions a student makes. Here is why students choose NPI University of Bangladesh.')
                    .'<h2>Reasons to choose NPIUB</h2>'
                    .'<ul>'
                    .'<li><strong>Affordable tuition</strong> — quality education kept within reach, with scholarships and waivers available.</li>'
                    .'<li><strong>Practical curriculum</strong> — hands-on learning that connects theory to real-world work.</li>'
                    .'<li><strong>Dedicated faculty</strong> — experienced teachers who mentor and support every student.</li>'
                    .'<li><strong>Modern facilities</strong> — laboratories, a central library and a focused campus environment.</li>'
                    .'<li><strong>Career readiness</strong> — industry links, internships and support that lead to employment.</li>'
                    .'<li><strong>Values &amp; community</strong> — a supportive community that builds character alongside skills.</li>'
                    .'</ul>',
            ],
        ];
    }

    /** OFFICES — per ICT: VC, Pro-VC, Treasurer, Registrar, Controller, IQAC, F&A, Library, Proctor, ICT Cell, Admission. */
    private static function officePages(callable $p): array
    {
        return [
            [
                'title' => 'Offices & Administration', 'slug' => 'offices', 'group' => Page::GROUP_OFFICES,
                'sort' => 0, 'icon' => 'building-office', 'menu' => false,
                'excerpt' => 'Administrative offices that support students and staff.',
                'content' => $p('The administrative offices of NPI University of Bangladesh keep the institution running smoothly — from the Vice-Chancellor and Registrar to examinations, accounts, quality assurance, the library and student services.'),
            ],
            [
                'title' => 'Office of the Vice-Chancellor', 'slug' => 'office-vice-chancellor', 'group' => Page::GROUP_OFFICES,
                'parent' => 'offices', 'sort' => 1, 'icon' => 'user-circle',
                'excerpt' => 'Message and office of the Vice-Chancellor (VC).',
                // What the office is, and nothing else. This used to carry a
                // second, shorter Vice-Chancellor's message and a signature of
                // its own, while the real one sat on the Vice-Chancellor's
                // Message page — so the office page and "View full profile"
                // told the visitor two different things in the same voice.
                // The message has one home: the person's own record, shown
                // here through the message page linked to this office.
                'content' => $p('The Vice-Chancellor is the chief executive and academic officer of NPI University of Bangladesh, responsible for the overall leadership and management of the university under the direction of the Board of Trustees.')
                    .$p('The office supports the Vice-Chancellor in the academic and administrative leadership of the university, coordinates the work of the faculties and the administrative offices, and handles correspondence addressed to the Vice-Chancellor.'),
            ],
            [
                'title' => 'Office of the Pro-Vice-Chancellor', 'slug' => 'office-pro-vc', 'group' => Page::GROUP_OFFICES,
                'parent' => 'offices', 'sort' => 2, 'icon' => 'user-circle',
                'excerpt' => 'Message and office of the Pro-Vice-Chancellor (Pro-VC).',
                'content' => $p('The Pro-Vice-Chancellor assists the Vice-Chancellor in the academic and administrative leadership of the university and acts on the Vice-Chancellor’s behalf as required. The office supports academic planning, quality assurance and the coordination of the faculties.'),
            ],
            [
                'title' => 'Office of the Treasurer', 'slug' => 'office-treasurer', 'group' => Page::GROUP_OFFICES,
                'parent' => 'offices', 'sort' => 3, 'icon' => 'banknotes',
                'excerpt' => 'Message and office of the Treasurer.',
                'content' => $p('The Treasurer is responsible for the financial management and stewardship of the university’s funds and property. The office oversees budgeting, financial planning and reporting, and ensures that the university’s resources are used prudently and transparently.'),
            ],
            [
                'title' => 'Office of the Registrar', 'slug' => 'office-registrar', 'group' => Page::GROUP_OFFICES,
                'parent' => 'offices', 'sort' => 4, 'icon' => 'identification',
                'excerpt' => 'Records, enrolment, certification and official correspondence.',
                'content' => $p('The Office of the Registrar is the custodian of the university’s official records and the hub of its administrative operations. It manages student enrolment and registration, maintains academic records, issues certificates and testimonials, and handles official correspondence and convocation.')
                    .'<p>Services include:</p><ul><li>Student registration and enrolment</li><li>Issuance of certificates, transcripts and testimonials</li><li>Maintenance of official academic and personnel records</li><li>Coordination of meetings of the statutory bodies</li></ul>',
            ],
            [
                'title' => OfficeNames::RENAMED['office-controller']['now'], 'slug' => 'office-controller', 'group' => Page::GROUP_OFFICES,
                'parent' => 'offices', 'sort' => 5, 'icon' => 'document-check',
                'excerpt' => 'Examinations, results and academic transcripts.',
                'content' => $p('The Office of the Controller of Examinations plans and conducts all university examinations and ensures the integrity, fairness and timeliness of the assessment process. It is responsible for scheduling examinations, processing results and issuing official transcripts and grade sheets.')
                    .'<p>Services include:</p><ul><li>Examination scheduling and conduct</li><li>Result processing and publication</li><li>Transcripts, grade sheets and certificates</li><li>Handling of examination-related grievances</li></ul>',
            ],
            [
                'title' => OfficeNames::RENAMED['iqac']['now'], 'slug' => 'iqac', 'group' => Page::GROUP_OFFICES,
                'parent' => 'offices', 'sort' => 6, 'icon' => 'shield-check',
                'excerpt' => OfficeNames::RENAMED['iqac']['excerpt'],
                'content' => $p('The Institutional Quality Assurance Cell (IQAC) works to continuously improve the quality of teaching, learning and services across the university, in line with national higher-education standards.'),
            ],
            [
                'title' => OfficeNames::RENAMED['office-finance-accounts']['now'], 'slug' => 'office-finance-accounts', 'group' => Page::GROUP_OFFICES,
                'parent' => 'offices', 'sort' => 7, 'icon' => 'calculator',
                'excerpt' => 'Fees, payments and financial administration.',
                'content' => $p('The Finance & Accounts (F&A) Office manages the day-to-day financial operations of the university. It handles the collection of tuition and other fees, disbursements, payroll, and the preparation of financial statements, working under the guidance of the Treasurer.')
                    .'<p>Services include:</p><ul><li>Tuition and fee collection and receipts</li><li>Payroll and vendor payments</li><li>Financial record-keeping and reporting</li><li>Assistance with fee-related queries and waivers</li></ul>',
            ],
            [
                'title' => 'Central Library', 'slug' => 'library', 'group' => Page::GROUP_OFFICES,
                'parent' => 'offices', 'sort' => 8, 'icon' => 'book-open',
                'excerpt' => 'Books, journals and digital resources for study and research.',
                'content' => $p('The Central Library is the intellectual heart of NPI University of Bangladesh. It houses a growing collection of textbooks, reference works, journals and digital resources that support teaching, learning and research across all faculties.')
                    .'<p>The library offers:</p><ul><li>A quiet reading and study environment</li><li>Textbook and reference lending</li><li>Access to e-books, journals and online databases</li><li>Support for research and referencing</li></ul>',
            ],
            [
                'title' => 'Office of the Proctor', 'slug' => 'office-proctor', 'group' => Page::GROUP_OFFICES,
                'parent' => 'offices', 'sort' => 9, 'icon' => 'shield-check',
                'excerpt' => 'Discipline, security and student conduct on campus.',
                'content' => $p('The Office of the Proctor is responsible for maintaining discipline, order and a safe environment on campus. The Proctor oversees student conduct, campus security and the enforcement of university rules, and works closely with students to resolve concerns fairly.'),
            ],
            [
                'title' => 'ICT Cell', 'slug' => 'ict-cell', 'group' => Page::GROUP_OFFICES,
                'parent' => 'offices', 'sort' => 10, 'icon' => 'computer-desktop',
                'excerpt' => 'Information and communication technology services and the university website.',
                'content' => $p('The ICT Cell manages the information and communication technology infrastructure of NPI University of Bangladesh. It maintains the campus network and computer laboratories, supports the university’s digital systems and website, and provides technical assistance to students, faculty and staff.')
                    .'<p>Responsibilities include:</p><ul><li>Campus network, internet and Wi-Fi</li><li>Computer laboratories and hardware support</li><li>The university website and online systems (i-EMS)</li><li>Technical support for teaching and administration</li></ul>',
            ],
            [
                'title' => 'Admission Office', 'slug' => 'office-admission', 'group' => Page::GROUP_OFFICES,
                'parent' => 'offices', 'sort' => 11, 'icon' => 'inbox-arrow-down',
                'excerpt' => 'Guidance and processing for prospective students.',
                'content' => $p('The Admission Office is the first point of contact for prospective students. It provides guidance on programmes, eligibility, fees and scholarships, and processes applications from inquiry through to enrolment.')
                    .'<p>The office can help you with:</p><ul><li>Choosing the right programme</li><li>Admission requirements and deadlines</li><li>The application and interview process</li><li>Fees, waivers and scholarships</li></ul>',
            ],
        ];
    }

    /** ADMISSION — per ICT. Admission Information is the /admissions route (added in the navbar). */
    private static function admissionPages(callable $p): array
    {
        return [
            [
                'title' => 'Undergraduate Admission', 'slug' => 'admission-undergraduate', 'group' => Page::GROUP_ADMISSIONS,
                'sort' => 2, 'icon' => 'academic-cap',
                'excerpt' => 'Undergraduate (Bachelor) programmes, requirements and how to apply.',
                'content' => $p('NPI University of Bangladesh offers four-year Bachelor’s programmes across its faculties of Engineering, Business Studies and Arts &amp; Humanities. Applications are accepted for the Spring, Summer and Fall intakes.')
                    .'<h3>General requirements</h3><ul><li>SSC/O-Level and HSC/A-Level (or equivalent), with the minimum GPA required by the chosen programme</li><li>Completed application form and required documents</li><li>Admission test / interview, where applicable</li></ul>'
                    .$p('Explore the programmes on the Academics page, then apply online or visit the Admission Office for guidance.'),
            ],
            [
                'title' => 'Graduate Admission', 'slug' => 'admission-graduate', 'group' => Page::GROUP_ADMISSIONS,
                'sort' => 3, 'icon' => 'academic-cap',
                'excerpt' => 'Graduate (Master) programmes, requirements and how to apply.',
                'content' => $p('Graduate (Master’s) admission at NPI University of Bangladesh is open to candidates who hold a recognised Bachelor’s degree in a relevant field. Programmes such as the MBA welcome applicants from a range of academic and professional backgrounds.')
                    .'<h3>General requirements</h3><ul><li>A recognised Bachelor’s degree with a satisfactory result</li><li>Completed application form and academic transcripts</li><li>Interview, where applicable</li></ul>'
                    .$p('Contact the Admission Office for programme-specific requirements and deadlines.'),
            ],
            [
                'title' => 'Brochure / Flyer', 'slug' => 'admission-brochure', 'group' => Page::GROUP_ADMISSIONS,
                'sort' => 4, 'icon' => 'document-arrow-down',
                'excerpt' => 'Download the admission brochure and programme flyers.',
                'content' => $p('Download the NPIUB admission brochure and programme flyers for detailed information on our faculties, programmes, facilities, fees and scholarships. The latest documents are available from the Forms &amp; Downloads section.'),
            ],
            [
                'title' => 'Financial Aid & Scholarships', 'slug' => 'financial-aid', 'group' => Page::GROUP_ADMISSIONS,
                'sort' => 5, 'icon' => 'gift',
                'excerpt' => 'Merit and need-based waivers available to students.',
                'content' => $p('NPIUB offers merit-based and need-based tuition waivers, as well as special scholarships for outstanding results, siblings and freedom-fighter families. Eligibility and amounts are reviewed each semester.'),
            ],
            [
                'title' => 'Credits Transfer Policy', 'slug' => 'credit-transfer', 'group' => Page::GROUP_ADMISSIONS,
                'sort' => 6, 'icon' => 'arrows-right-left',
                'excerpt' => 'How previously earned credits may be transferred to NPIUB.',
                'content' => $p('Students transferring from another recognised university may apply to have previously earned credits assessed for transfer to an equivalent NPIUB programme. Credit transfer is subject to evaluation by the relevant department and approval by the Academic Council.')
                    .'<h3>How it works</h3><ul><li>Submit official transcripts and course outlines with your application</li><li>The department reviews course equivalence and grades</li><li>Approved credits are recorded against your NPIUB programme</li></ul>'
                    .$p('The number of transferable credits is limited by university regulations; the Registrar’s Office can advise on the current policy.'),
            ],
            [
                'title' => 'Tuition Fees', 'slug' => 'tuition-fees', 'group' => Page::GROUP_ADMISSIONS,
                'sort' => 7, 'icon' => 'banknotes',
                'excerpt' => 'Programme costs, payment schedule and per-credit fees.',
                'content' => $p('NPI University of Bangladesh is committed to keeping quality education affordable. Costs typically comprise a one-time admission fee and per-credit tuition, along with modest fees for laboratories, the library and other services.')
                    .$p('Fees vary by programme and are payable each semester. For the current fee schedule and payment options, please contact the Admission Office or the Finance &amp; Accounts Office, and see the available waivers on the Financial Aid &amp; Scholarships page.'),
            ],
            [
                'title' => 'Online Admission Form', 'slug' => 'online-admission', 'group' => Page::GROUP_ADMISSIONS,
                'sort' => 8, 'icon' => 'clipboard-document-list',
                'excerpt' => 'Apply online for admission to NPI University of Bangladesh.',
                'content' => $p('You can begin your application to NPI University of Bangladesh online. Submit the admission inquiry form on the Admissions page and our team will contact you with the next steps, or apply directly through the student portal (i-EMS).')
                    .$p('If you need help at any stage, the Admission Office is glad to guide you through the process.'),
            ],
            [
                'title' => 'Academic Calendar', 'slug' => 'academic-calendar', 'group' => Page::GROUP_ADMISSIONS,
                'sort' => 9, 'icon' => 'calendar-days',
                'excerpt' => 'Semester dates, examinations and holidays for the academic year.',
                'content' => $p('The academic calendar sets out the key dates of the academic year — semester start and end dates, registration periods, mid-term and final examinations, and university holidays.')
                    .$p('NPIUB follows a tri-semester system (Spring, Summer and Fall). The current calendar is published here and updated each academic year.'),
            ],
            [
                'title' => 'Admission FAQs', 'slug' => 'admission-faqs', 'group' => Page::GROUP_ADMISSIONS,
                'sort' => 10, 'icon' => 'question-mark-circle',
                'excerpt' => 'Answers to common questions from prospective students.',
                'content' => '<h3>When can I apply?</h3>'.$p('Admissions are open for the Spring, Summer and Fall intakes. You may submit an inquiry at any time and our team will advise you of the nearest intake.')
                    .'<h3>What are the minimum requirements?</h3>'.$p('Undergraduate applicants need SSC and HSC (or equivalent); graduate applicants need a recognised Bachelor’s degree. Specific GPA requirements depend on the programme.')
                    .'<h3>Are scholarships available?</h3>'.$p('Yes — merit- and need-based tuition waivers are available. See the Financial Aid &amp; Scholarships page.')
                    .'<h3>How do I apply?</h3>'.$p('Submit the inquiry form on the Admissions page or visit the Admission Office, and our team will guide you through the process.'),
            ],
        ];
    }

    /** RESEARCH — per ICT: Research at NPIUB, Mission & Vision, Research Centres, Journal, Editorial Body, Publication Ethics, Publications. */
    private static function researchPages(callable $p): array
    {
        return [
            [
                'title' => 'Research at NPIUB', 'slug' => 'research-at-npiub', 'group' => Page::GROUP_RESEARCH,
                'sort' => 1, 'icon' => 'beaker',
                'excerpt' => 'Our approach to scholarship, innovation and applied research.',
                'starter' => 'driven by curiosity and relevance',
                'content' => $p('Research at NPI University of Bangladesh is driven by curiosity and relevance. Across our three faculties — Engineering, Business Studies and Arts &amp; Humanities — faculty and students pursue work that addresses real problems facing Bangladesh and the wider world, and share their findings through publications, seminars and collaboration.')
                    .'<h2>Areas of focus</h2>'
                    .'<ul>'
                    .'<li><strong>Engineering &amp; Technology</strong> — software systems, computing, electrical and civil engineering, and sustainable infrastructure.</li>'
                    .'<li><strong>Business &amp; Economics</strong> — entrepreneurship, finance, marketing and the development of small and medium enterprises.</li>'
                    .'<li><strong>Arts &amp; Humanities</strong> — language, education, society and culture in the Bangladeshi context.</li>'
                    .'</ul>'
                    .'<h2>Student research</h2>'
                    .$p('Final-year projects, theses and supervised studies give students first-hand experience of the research process — framing a question, reviewing the literature, gathering evidence and presenting results. The best student work is encouraged towards publication and conference presentation.')
                    .'<h2>Collaboration &amp; impact</h2>'
                    .$p('We value research that reaches beyond the campus. Faculty collaborate with industry, community organisations and other institutions so that knowledge created at NPIUB translates into practical benefit for society and the economy.'),
            ],
            [
                'title' => 'Research Mission & Vision', 'slug' => 'research-mission-vision', 'group' => Page::GROUP_RESEARCH,
                'sort' => 2, 'icon' => 'flag',
                'excerpt' => 'The purpose and direction of research at NPIUB.',
                'starter' => 'To foster a culture of research and innovation',
                'content' => '<h2>Vision</h2>'
                    .$p('To foster a culture of research and innovation that contributes knowledge and practical solutions to the challenges facing Bangladesh and the wider world, and to establish NPIUB as a trusted centre of applied scholarship.')
                    .'<h2>Mission</h2>'
                    .'<ul>'
                    .'<li>Support faculty and students in conducting high-quality, ethical research.</li>'
                    .'<li>Disseminate findings through publications, the university journal and collaboration.</li>'
                    .'<li>Translate knowledge into tangible benefit for industry, community and society.</li>'
                    .'<li>Build partnerships with academia, industry and government at home and abroad.</li>'
                    .'</ul>'
                    .'<h2>Guiding values</h2>'
                    .$p('Integrity, relevance and openness guide everything we do — from the questions we choose to the way we report our results. We hold research to the highest standards of honesty and academic rigour.'),
            ],
            [
                'title' => 'Research Centres', 'slug' => 'research-centres', 'group' => Page::GROUP_RESEARCH,
                'sort' => 3, 'icon' => 'building-library',
                'excerpt' => 'Centres and labs that bring faculty and students together around shared themes.',
                'content' => $p('Research centres and laboratories at NPI University of Bangladesh bring faculty and students together around shared themes, provide facilities and mentorship, and act as a bridge between the university and its partners in industry and the community.')
                    .'<h2>Our centres</h2>'
                    .'<ul>'
                    .'<li><strong>Centre for Applied Engineering &amp; Computing</strong> — applied and interdisciplinary work in software, computing and engineering systems.</li>'
                    .'<li><strong>Centre for Business &amp; Enterprise Research</strong> — studies in entrepreneurship, finance and the growth of small and medium enterprises.</li>'
                    .'<li><strong>Centre for Language, Education &amp; Society</strong> — research across the arts, humanities and social sciences.</li>'
                    .'</ul>'
                    .$p('Each centre is led by faculty and welcomes participation from students. Details of ongoing projects, facilities and opportunities to get involved are published here as centres develop.'),
            ],
            [
                'title' => 'Journal', 'slug' => 'research-journal', 'group' => Page::GROUP_RESEARCH,
                'sort' => 4, 'icon' => 'newspaper',
                'excerpt' => 'The peer-reviewed academic journal published by NPI University of Bangladesh.',
                'starter' => 'peer-reviewed academic journal that provides a platform',
                'content' => $p('NPI University of Bangladesh publishes a peer-reviewed academic journal that provides a platform for faculty, students and external scholars to share original research across engineering, business and the humanities.')
                    .'<h2>Scope</h2>'
                    .$p('The journal welcomes original research articles, review articles and case studies that make an original contribution to knowledge. Submissions are considered from all disciplines represented at the university and from external contributors.')
                    .'<h2>Peer review</h2>'
                    .$p('Every manuscript undergoes double-blind peer review by qualified reviewers. This safeguards the quality, originality and academic integrity of everything the journal publishes.')
                    .'<h2>Submissions</h2>'
                    .$p('Authors are encouraged to submit manuscripts that meet the journal’s standards of originality and academic rigour. Submission guidelines, formatting requirements and published issues are made available here.'),
            ],
            [
                'title' => 'Editorial Body', 'slug' => 'research-editorial-body', 'group' => Page::GROUP_RESEARCH,
                'sort' => 5, 'icon' => 'user-group',
                'excerpt' => 'The editorial board that oversees the university journal.',
                'starter' => 'oversees the university journal, upholding',
                'content' => $p('The Editorial Body oversees the university journal, upholding its academic standards and the integrity of the peer-review process. It comprises experienced academics who guide editorial policy, review submissions and ensure fair, timely publication.')
                    .'<h2>Responsibilities</h2>'
                    .'<ul>'
                    .'<li>Set and maintain the editorial policy and standards of the journal.</li>'
                    .'<li>Oversee an impartial, double-blind peer-review process.</li>'
                    .'<li>Make final decisions on the acceptance and publication of manuscripts.</li>'
                    .'<li>Safeguard publication ethics and resolve any concerns that arise.</li>'
                    .'</ul>'
                    .$p('The Editor-in-Chief, editors and members of the editorial board are drawn from across the university’s faculties. The full membership is listed here.'),
            ],
            [
                'title' => 'Publication Ethics', 'slug' => 'publication-ethics', 'group' => Page::GROUP_RESEARCH,
                'sort' => 6, 'icon' => 'shield-check',
                'excerpt' => 'The standards of honesty and integrity we expect in all published research.',
                'content' => $p('NPI University of Bangladesh is committed to the highest standards of integrity in research and publication. These principles apply to authors, reviewers and editors alike, and safeguard the trust that readers place in our work.')
                    .'<h2>For authors</h2>'
                    .'<ul>'
                    .'<li>Submit only original work; plagiarism in any form is unacceptable.</li>'
                    .'<li>Acknowledge all sources and give proper credit to the work of others.</li>'
                    .'<li>Do not submit the same manuscript to more than one journal at a time.</li>'
                    .'<li>Disclose any conflicts of interest and the sources of research funding.</li>'
                    .'</ul>'
                    .'<h2>For reviewers &amp; editors</h2>'
                    .'<ul>'
                    .'<li>Treat every manuscript as confidential and judge it purely on merit.</li>'
                    .'<li>Provide fair, constructive and timely feedback.</li>'
                    .'<li>Decline to handle submissions where a conflict of interest exists.</li>'
                    .'</ul>'
                    .'<h2>Misconduct</h2>'
                    .$p('Allegations of plagiarism, data fabrication or other misconduct are investigated seriously. Where misconduct is confirmed, the university will take appropriate action, which may include retracting published work.'),
            ],
        ];
    }

    /** QUICK LINKS — Career and Clubs are content pages; the rest are existing routes wired in the navbar. */
    private static function quickLinkPages(callable $p): array
    {
        return [
            [
                'title' => 'Career', 'slug' => 'career', 'group' => Page::GROUP_QUICK_LINKS,
                'sort' => 2, 'icon' => 'briefcase', 'menu' => false,
                'excerpt' => 'Job and career opportunities at NPI University of Bangladesh.',
                'content' => $p('NPI University of Bangladesh welcomes talented and committed individuals who share our passion for education. We periodically invite applications for teaching and administrative positions across our faculties and offices.')
                    .$p('Current vacancies and application details are published here. To be considered, please submit your CV and supporting documents to the university as indicated in each announcement.'),
            ],
            [
                'title' => 'Clubs', 'slug' => 'clubs', 'group' => Page::GROUP_QUICK_LINKS,
                'sort' => 5, 'icon' => 'users', 'menu' => false,
                'excerpt' => 'Student clubs, societies and extracurricular life at NPIUB.',
                'content' => $p('Life at NPIUB extends well beyond the classroom. Student clubs and societies — spanning academics, culture, sports, debate and community service — help students build friendships, leadership skills and lifelong memories.')
                    .$p('Explore the clubs active on campus and find out how to join or start one. Participation is a valued part of the NPIUB student experience.'),
            ],
        ];
    }

    /**
     * Published pages kept accessible by URL but not shown in the primary menus
     * (extra context pages and policy pages).
     *
     * @return array<int, array<string, mixed>>
     */
    private static function hiddenPages(): array
    {
        $extra = [
            ['title' => 'Admission Procedure', 'slug' => 'admission-procedure'],
            ['title' => 'Eligibility Criteria', 'slug' => 'admission-eligibility'],
            ['title' => 'International Students', 'slug' => 'international-students'],
            ['title' => 'Student Affairs', 'slug' => 'student-affairs'],
            ['title' => 'Accounts Office', 'slug' => 'office-accounts'],
            ['title' => 'Frequently Asked Questions', 'slug' => 'faqs'],
            ['title' => 'Privacy Policy', 'slug' => 'privacy'],
            ['title' => 'Terms of Use', 'slug' => 'terms'],
        ];

        return array_map(fn ($e) => $e + ['menu' => false, 'group' => null], $extra);
    }
}
