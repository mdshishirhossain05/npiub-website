<?php

namespace Database\Seeders;

use App\Models\AcademicTerm;
use App\Models\Alumnus;
use App\Models\Department;
use App\Models\Event;
use App\Models\Faculty;
use App\Models\GalleryAlbum;
use App\Models\GalleryImage;
use App\Models\News;
use App\Models\Notice;
use App\Models\Page;
use App\Models\Person;
use App\Models\Research;
use App\Models\Slider;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Professional SAMPLE content so every public section renders full and
 * polished for design review. Idempotent and additive (create-by-slug /
 * fill-if-blank) — it never deletes or overwrites real data, and everything
 * it adds is fully editable/replaceable from the admin panel. Safe to re-run.
 *
 * Images are the branded placeholder set in database/seeders/media/showcase
 * (abstract academic gradients, not photographs) so nothing looks broken; the
 * university replaces them with real photos in the admin panel.
 */
class ShowcaseContentSeeder extends Seeder
{
    private string $img;

    public function run(): void
    {
        $this->img = database_path('seeders/media/showcase');

        $this->seedSliders();
        $this->seedLeadership();
        $this->seedNews();
        $this->seedEvents();
        $this->seedResearch();
        $this->seedAlumni();
        $this->seedNotices();
        $this->seedGallery();
        $this->seedDepartments();
        $this->seedCseAdmission();
        $this->seedDepartmentAdmissions();
        $this->seedDepartmentPeople();
        $this->seedFacultyProfiles();
        $this->seedOfficerProfiles();
        $this->seedOfficeMembers();
        $this->seedVcOffice();
        $this->seedAcademicInformation();
        $this->seedAcademicCalendar();
        $this->seedAdmissionPages();
        $this->seedPeopleContacts();
        $this->seedDeans();
    }

    /**
     * Fill any missing email / phone (fill-if-empty) so every people card can
     * show both contact icons out of the box. Admins edit the real values later.
     */
    private function seedPeopleContacts(): void
    {
        foreach (Person::where('is_active', true)->get() as $person) {
            $dirty = false;

            if (blank($person->email)) {
                $person->email = str_replace('-', '.', $person->slug).'@npiub.edu.bd';
                $dirty = true;
            }

            if (blank($person->contact) || $person->contact === '01700-000000') {
                $digits = str_pad((string) (1300000000 + ($person->id * 7919) % 699999999), 10, '0', STR_PAD_LEFT);
                $person->contact = '0'.substr($digits, 0, 4).'-'.substr($digits, 4, 6);
                $dirty = true;
            }

            if ($dirty) {
                $person->saveQuietly();
            }
        }
    }

    /**
     * Assign a dean to each faculty (fill-if-empty) so the "Deans of Faculty"
     * view has content out of the box — a senior faculty member from one of the
     * faculty's departments. Admins can change the dean from the Faculty form.
     */
    private function seedDeans(): void
    {
        foreach (Faculty::where('is_active', true)->get() as $faculty) {
            if ($faculty->dean_person_id) {
                continue;
            }

            $deptIds = $faculty->departments()->pluck('id');
            $dean = Person::where('type', Person::TYPE_FACULTY)
                ->where('is_active', true)
                ->whereIn('department_id', $deptIds)
                ->orderByRaw("CASE WHEN designation LIKE '%Head%' OR designation LIKE '%Professor%' THEN 0 ELSE 1 END")
                ->orderBy('priority')
                ->first();

            if ($dean) {
                $faculty->update(['dean_person_id' => $dean->id]);
            }
        }
    }

    /**
     * Fill two CSE faculty with complete demo data (education, experience,
     * publications, awards, memberships, interests, office & links) so the
     * faculty profile page shows its full design. Idempotent — each field is
     * only filled when the record left it blank.
     */
    private function seedFacultyProfiles(): void
    {
        $profiles = [
            'dr-md-kamrul-hasan-cse' => [
                'office_room' => 'Room 402, Academic Building',
                'office_hours' => 'Sun–Tue, 3:00–5:00 PM',
                'joining_date' => '2016-02-01',
                'linkedin' => 'https://www.linkedin.com/',
                'google_scholar' => 'https://scholar.google.com/',
                'orcid' => 'https://orcid.org/',
                'research_interests' => ['Machine Learning', 'Computer Vision', 'Deep Learning', 'Medical Imaging', 'Pattern Recognition'],
                'memberships' => ['IEEE', 'ACM', 'Bangladesh Computer Society'],
                'education' => [
                    ['degree' => 'PhD', 'field' => 'Computer Science', 'institution' => 'Bangladesh University of Engineering & Technology (BUET)', 'year' => '2015'],
                    ['degree' => 'MSc', 'field' => 'Computer Science & Engineering', 'institution' => 'University of Dhaka', 'year' => '2009'],
                    ['degree' => 'BSc', 'field' => 'Computer Science & Engineering', 'institution' => 'University of Dhaka', 'year' => '2007'],
                ],
                'work_experience' => [
                    ['title' => 'Associate Professor & Head', 'organisation' => 'NPI University of Bangladesh', 'from' => '2019', 'to' => 'Present', 'description' => 'Leads the Department of Computer Science & Engineering, overseeing curriculum, research and industry collaboration.'],
                    ['title' => 'Assistant Professor', 'organisation' => 'NPI University of Bangladesh', 'from' => '2016', 'to' => '2019', 'description' => 'Taught core CSE courses and supervised undergraduate research in machine learning.'],
                    ['title' => 'Lecturer', 'organisation' => 'Stamford University Bangladesh', 'from' => '2010', 'to' => '2015', 'description' => 'Delivered courses in programming, algorithms and data structures.'],
                ],
                'publication_list' => [
                    ['title' => 'A Deep Learning Framework for Automated Detection of Retinal Diseases', 'authors' => 'M. K. Hasan, S. Islam, A. Rahman', 'venue' => 'IEEE Transactions on Medical Imaging', 'year' => '2023', 'url' => ''],
                    ['title' => 'Lightweight Convolutional Networks for Real-Time Object Detection on Edge Devices', 'authors' => 'M. K. Hasan, T. Ahmed', 'venue' => 'Pattern Recognition Letters', 'year' => '2022', 'url' => ''],
                    ['title' => 'Transfer Learning Approaches for Low-Resource Bangla Handwriting Recognition', 'authors' => 'M. K. Hasan, F. Rahman', 'venue' => 'ICPR 2021', 'year' => '2021', 'url' => ''],
                ],
                'awards_list' => [
                    ['title' => 'Best Paper Award', 'issuer' => 'International Conference on Pattern Recognition (ICPR)', 'year' => '2021'],
                    ['title' => 'University Research Excellence Award', 'issuer' => 'NPI University of Bangladesh', 'year' => '2022'],
                ],
                'biography' => '<p>Dr. Md. Kamrul Hasan is an Associate Professor and Head of the Department of Computer Science &amp; Engineering at NPI University of Bangladesh. His research sits at the intersection of machine learning and computer vision, with a particular focus on medical image analysis and efficient deep-learning models for resource-constrained settings.</p><p>He has published in leading venues, supervised numerous undergraduate theses, and actively collaborates with industry partners to bring applied research into the classroom. He is committed to mentoring the next generation of engineers who are technically strong, ethical and ready for a rapidly changing world.</p>',
            ],
            'dr-shahidul-islam-cse' => [
                'office_room' => 'Room 405, Academic Building',
                'office_hours' => 'Mon–Wed, 2:00–4:00 PM',
                'joining_date' => '2017-07-15',
                'linkedin' => 'https://www.linkedin.com/',
                'google_scholar' => 'https://scholar.google.com/',
                'research_interests' => ['Artificial Intelligence', 'Natural Language Processing', 'Text Mining', 'Knowledge Graphs'],
                'memberships' => ['IEEE', 'Association for Computational Linguistics (ACL)'],
                'education' => [
                    ['degree' => 'PhD', 'field' => 'Artificial Intelligence', 'institution' => 'Jahangirnagar University', 'year' => '2016'],
                    ['degree' => 'MSc', 'field' => 'Computer Science', 'institution' => 'Jahangirnagar University', 'year' => '2010'],
                    ['degree' => 'BSc', 'field' => 'Computer Science & Engineering', 'institution' => 'Jahangirnagar University', 'year' => '2008'],
                ],
                'work_experience' => [
                    ['title' => 'Professor', 'organisation' => 'NPI University of Bangladesh', 'from' => '2017', 'to' => 'Present', 'description' => 'Teaches artificial intelligence and natural language processing, and leads the NLP research group.'],
                    ['title' => 'Assistant Professor', 'organisation' => 'Green University of Bangladesh', 'from' => '2011', 'to' => '2017', 'description' => 'Taught AI, machine learning and software engineering courses.'],
                ],
                'publication_list' => [
                    ['title' => 'A Transformer-Based Model for Bangla Sentiment Analysis', 'authors' => 'S. Islam, M. K. Hasan', 'venue' => 'ACL Findings', 'year' => '2023', 'url' => ''],
                    ['title' => 'Building a Knowledge Graph for Low-Resource Languages', 'authors' => 'S. Islam, R. Karim', 'venue' => 'LREC 2022', 'year' => '2022', 'url' => ''],
                ],
                'awards_list' => [
                    ['title' => 'Outstanding Reviewer Award', 'issuer' => 'ACL', 'year' => '2022'],
                ],
                'biography' => '<p>Dr. Shahidul Islam is a Professor of Computer Science &amp; Engineering specialising in artificial intelligence and natural language processing. His work focuses on language technologies for low-resource languages, including Bangla text understanding and knowledge representation.</p><p>He leads the department\'s NLP research group and enjoys guiding students from their first line of code to publishable research.</p>',
            ],
        ];

        foreach ($profiles as $slug => $fields) {
            $person = Person::where('slug', $slug)->first();
            if (! $person) {
                continue;
            }
            $update = [];
            foreach ($fields as $key => $value) {
                if (blank($person->{$key})) {
                    $update[$key] = $value;
                }
            }
            if (! empty($update)) {
                $person->update($update);
            }
        }
    }

    /**
     * Demo profile data for a department officer, so the shared profile page
     * (which officers reach at /officers/{slug}) shows a complete, realistic
     * administrative-staff profile. Fill-if-blank per field — never overwrites.
     */
    private function seedOfficerProfiles(): void
    {
        $profiles = [
            // The Pro-Vice-Chancellor is the worked example of a senior office
            // holder: a full academic record alongside the administrative one,
            // so every section of the profile design has something in it.
            'prof-dr-md-habibur-rahman-office-pro-vc' => [
                'specialization' => 'Power systems engineering, renewable energy & higher-education quality assurance',
                'joining_date' => '2019-01-06',
                'linkedin' => 'https://www.linkedin.com/',
                'google_scholar' => 'https://scholar.google.com/',
                'orcid' => 'https://orcid.org/',
                'researchgate' => 'https://www.researchgate.net/',
                'research_interests' => ['Power System Stability', 'Renewable Energy Integration', 'Smart Grid', 'Engineering Education', 'Quality Assurance in Higher Education'],
                'memberships' => ['Institution of Engineers, Bangladesh (IEB)', 'IEEE Power & Energy Society', 'Bangladesh Solar & Renewable Energy Association'],
                'education' => [
                    ['degree' => 'PhD', 'field' => 'Electrical & Electronic Engineering', 'institution' => 'Universiti Teknologi Malaysia', 'year' => '2008'],
                    ['degree' => 'MSc Engineering', 'field' => 'Electrical & Electronic Engineering', 'institution' => 'Bangladesh University of Engineering & Technology (BUET)', 'year' => '2001'],
                    ['degree' => 'BSc Engineering', 'field' => 'Electrical & Electronic Engineering', 'institution' => 'Bangladesh University of Engineering & Technology (BUET)', 'year' => '1996'],
                ],
                'work_experience' => [
                    ['title' => 'Pro-Vice-Chancellor', 'organisation' => 'NPI University of Bangladesh', 'from' => '2019', 'to' => 'Present', 'description' => 'Assists the Vice-Chancellor in the academic and administrative leadership of the university, and chairs the academic planning and quality assurance committees.'],
                    ['title' => 'Dean, Faculty of Engineering', 'organisation' => 'NPI University of Bangladesh', 'from' => '2016', 'to' => '2019', 'description' => 'Led curriculum reform across the engineering departments and prepared the faculty for accreditation review.'],
                    ['title' => 'Professor, Department of Electrical & Electronic Engineering', 'organisation' => 'Khulna University of Engineering & Technology', 'from' => '2010', 'to' => '2016', 'description' => 'Taught power systems and supervised postgraduate research on renewable energy integration.'],
                    ['title' => 'Assistant Professor', 'organisation' => 'Khulna University of Engineering & Technology', 'from' => '2002', 'to' => '2010', 'description' => 'Taught undergraduate electrical engineering and established the power systems laboratory.'],
                ],
                'publication_list' => [
                    ['title' => 'Stability Assessment of Distribution Networks with High Photovoltaic Penetration', 'authors' => 'M. H. Rahman, A. K. Sarker, N. Islam', 'venue' => 'IEEE Transactions on Sustainable Energy', 'year' => '2023', 'url' => ''],
                    ['title' => 'Techno-Economic Analysis of Rooftop Solar for Campus Buildings in Bangladesh', 'authors' => 'M. H. Rahman, S. Ahmed', 'venue' => 'Renewable Energy', 'year' => '2021', 'url' => ''],
                    ['title' => 'A Framework for Outcome-Based Engineering Education in Private Universities', 'authors' => 'M. H. Rahman', 'venue' => 'Journal of Engineering Education Transformations', 'year' => '2020', 'url' => ''],
                    ['title' => 'Optimal Placement of Distributed Generation Using a Hybrid Genetic Algorithm', 'authors' => 'M. H. Rahman, R. Chowdhury', 'venue' => 'Electric Power Systems Research', 'year' => '2017', 'url' => ''],
                ],
                'awards_list' => [
                    ['title' => 'IEB Gold Medal for Engineering Research', 'issuer' => 'Institution of Engineers, Bangladesh', 'year' => '2018'],
                    ['title' => 'Best Paper Award', 'issuer' => 'International Conference on Electrical & Computer Engineering (ICECE)', 'year' => '2015'],
                    ['title' => 'Commonwealth Academic Fellowship', 'issuer' => 'Commonwealth Scholarship Commission', 'year' => '2012'],
                ],
                'responsibilities' => '<p>As Pro-Vice-Chancellor, Prof. Dr. Md. Habibur Rahman assists the Vice-Chancellor in the academic and administrative leadership of the university and acts on the Vice-Chancellor&rsquo;s behalf as required.</p><p>His office coordinates academic planning across the faculties, oversees quality assurance and accreditation, chairs the Academic Council&rsquo;s standing committees on curriculum and examinations, and leads the university&rsquo;s research and industry-collaboration agenda.</p>',
                'biography' => '<p>Prof. Dr. Md. Habibur Rahman has spent more than twenty-five years in engineering education, first as a teacher and researcher in electrical engineering and later in academic leadership. He completed his BSc and MSc at BUET and his PhD at Universiti Teknologi Malaysia, where he worked on the stability of power networks carrying large amounts of renewable generation.</p><p>He joined NPI University of Bangladesh as Dean of the Faculty of Engineering in 2016 and was appointed Pro-Vice-Chancellor in 2019. He has published widely on power systems and on outcome-based engineering education, and he continues to teach one undergraduate course each year — a habit he describes as the best way to stay honest about what the university is actually like for its students.</p>',
            ],
            'md-rashedul-islam-cse' => [
                'designation' => 'Lab & Systems Support Officer',
                'specialization' => 'Systems administration, network infrastructure & laboratory management',
                'office_room' => 'CSE Laboratory Complex, Room 210',
                'office_hours' => 'Sun–Thu, 9:00 AM–5:00 PM',
                'joining_date' => '2018-03-01',
                'linkedin' => 'https://www.linkedin.com/',
                'website' => 'https://npiub.edu.bd/',
                'memberships' => ['Bangladesh Computer Society', 'Linux Professional Institute (LPIC-1)'],
                'awards_list' => [
                    ['title' => 'Employee of the Year', 'issuer' => 'NPI University of Bangladesh', 'year' => '2021'],
                    ['title' => 'Excellence in Technical Support', 'issuer' => 'NPI University of Bangladesh', 'year' => '2023'],
                ],
                'education' => [
                    ['degree' => 'BSc', 'field' => 'Computer Science & Engineering', 'institution' => 'Daffodil International University', 'year' => '2012'],
                    ['degree' => 'Diploma', 'field' => 'Computer Technology', 'institution' => 'Dhaka Polytechnic Institute', 'year' => '2008'],
                ],
                'work_experience' => [
                    ['title' => 'Senior Lab & Systems Support Officer', 'organisation' => 'NPI University of Bangladesh', 'from' => '2018', 'to' => 'Present', 'description' => 'Manages the department\'s computer laboratories, network and server infrastructure, software licensing and day-to-day technical support for classes, examinations and student projects.'],
                    ['title' => 'IT Support Engineer', 'organisation' => 'Systech Solutions Ltd.', 'from' => '2012', 'to' => '2018', 'description' => 'Maintained client networks and workstations, and provided helpdesk support across multiple corporate sites.'],
                ],
                'responsibilities' => '<p>Md. Rashedul Islam keeps the Department of Computer Science &amp; Engineering running behind the scenes. As Lab &amp; Systems Support Officer he is responsible for the department\'s laboratories, network and server infrastructure, and the software environments students rely on for coursework and research.</p><p>He is the first point of contact for lab access, equipment issues and technical support during classes and examinations, and works closely with faculty to prepare the labs for practical sessions.</p>',
                'biography' => '<p>Rashedul grew up in Manikganj and has been fascinated by computers since he first opened one up as a teenager. He completed his diploma and then his BSc while working part-time in IT support, an experience that shaped his practical, hands-on approach.</p><p>Outside of work he mentors students preparing for programming contests, contributes to local open-source and Linux user groups, and enjoys photography on his weekends.</p>',
            ],
        ];

        foreach ($profiles as $slug => $fields) {
            $person = Person::where('slug', $slug)->first();
            if (! $person) {
                continue;
            }
            $update = [];
            foreach ($fields as $key => $value) {
                if (blank($person->{$key})) {
                    $update[$key] = $value;
                }
            }
            if (! empty($update)) {
                $person->update($update);
            }
        }
    }

    /**
     * The Vice-Chancellor's office reuses the university's actual VC leadership
     * record as its head (so there is no duplicate VC), fills that record's
     * contact details if blank, and gives it proper office staff — replacing
     * the placeholder faculty that were previously attached.
     */
    private function seedVcOffice(): void
    {
        $page = Page::where('slug', 'office-vice-chancellor')->first();
        if (! $page) {
            return;
        }

        $vc = Person::where('type', Person::TYPE_LEADERSHIP)
            ->whereRaw('LOWER(position) LIKE ?', ['%vice%chancellor%'])
            ->whereRaw('LOWER(position) NOT LIKE ?', ['%pro%'])
            ->orderBy('priority')->first();

        if ($vc) {
            $vc->fill([
                'email' => $vc->email ?: 'vc@npiub.edu.bd',
                'contact' => $vc->contact ?: '01969-992015',
                'office_room' => $vc->office_room ?: 'Room 101, Admin Building',
                'office_hours' => $vc->office_hours ?: 'Sun–Tue, 3–5 PM',
                'office_type' => $vc->office_type ?: 'Administration',
            ])->save();
            $this->attach($vc, 'portrait-1.jpg', 'photo');
            if (! $page->headPerson) {
                $vc->update(['office_page_id' => $page->id, 'is_office_head' => true]);
            }
        }

        // Detach any placeholder faculty that had been wrongly attached to the office.
        Person::where('office_page_id', $page->id)->where('name', 'like', '%Faculty%')
            ->update(['office_page_id' => null, 'is_office_head' => false]);

        // Add proper office staff if the office has no (non-head) staff.
        if ($page->staffPeople()->isEmpty()) {
            $staffDefs = [
                ['Mr. Mizanur Rahman', 'Personal Officer to the Vice-Chancellor', 'vc.office@npiub.edu.bd', '01700-000011', 'portrait-2.jpg'],
                ['Ms. Farzana Haque', 'Administrative Officer', null, '01700-000012', 'portrait-4.jpg'],
            ];
            foreach ($staffDefs as [$sName, $sRole, $sEmail, $sContact, $sPhoto]) {
                $person = Person::updateOrCreate(
                    ['slug' => Str::slug($sName).'-office-vice-chancellor'],
                    ['name' => $sName, 'type' => Person::TYPE_OFFICER, 'office_type' => 'Vice-Chancellor',
                        'designation' => $sRole, 'position' => $sRole, 'email' => $sEmail, 'contact' => $sContact,
                        'is_active' => true, 'priority' => 5, 'office_page_id' => $page->id, 'is_office_head' => false],
                );
                $this->attach($person, $sPhoto, 'photo');
            }
        }
    }

    /**
     * Curated faculty and a technical officer for each department, with proper
     * names, designations, specialisations, contacts and placeholder photos —
     * so the faculty/officer cards show professional content. Idempotent.
     */
    private function seedDepartmentPeople(): void
    {
        // [name, designation, specialisation, isHead]
        $faculty = [
            'cse' => [
                ['Dr. Md. Kamrul Hasan', 'Associate Professor & Head', 'Machine Learning & Computer Vision', true],
                ['Dr. Shahidul Islam', 'Professor', 'Artificial Intelligence & NLP', false],
                ['Farhana Rahman', 'Assistant Professor', 'Software Engineering & Databases', false],
                ['Tanvir Ahmed', 'Assistant Professor', 'Computer Networks & Cyber-security', false],
                ['Ayesha Siddika', 'Assistant Professor', 'Data Science & Big Data', false],
                ['Rifat Mahmud', 'Lecturer', 'Cloud Computing & DevOps', false],
                ['Sumaiya Kabir', 'Lecturer', 'Human–Computer Interaction', false],
                ['Nusrat Jahan Mim', 'Lecturer', 'Web & Mobile Application Development', false],
            ],
            'eee' => [
                ['Dr. Abdul Karim', 'Professor & Head', 'Power Systems & Renewable Energy', true],
                ['Shahriar Kabir', 'Assistant Professor', 'Electronics & Embedded Systems', false],
                ['Mahmuda Akter', 'Assistant Professor', 'Signals, Control & Communications', false],
            ],
            'food-engineering' => [
                ['Dr. Selina Akhter', 'Associate Professor & Head', 'Food Processing & Preservation', true],
                ['Rezaul Karim', 'Assistant Professor', 'Food Chemistry & Quality', false],
                ['Ishrat Jahan', 'Lecturer', 'Food Microbiology & Safety', false],
            ],
            'business-administration' => [
                ['Dr. Mizanur Rahman', 'Professor & Head', 'Finance & Strategic Management', true],
                ['Sadia Islam', 'Assistant Professor', 'Marketing & Consumer Behaviour', false],
                ['Arif Hossain', 'Assistant Professor', 'Human Resource Management', false],
            ],
            'english' => [
                ['Dr. Nasreen Sultana', 'Associate Professor & Head', 'English Literature & Linguistics', true],
                ['Kazi Anwarul Islam', 'Assistant Professor', 'Applied Linguistics & ELT', false],
                ['Farzana Yeasmin', 'Lecturer', 'Literary & Cultural Studies', false],
            ],
        ];
        $officers = [
            'cse' => ['Md. Rashedul Islam', 'Technical Officer', 'Computer Lab & Systems Support'],
            'eee' => ['Abul Kalam Azad', 'Technical Officer', 'Electronics & Power Labs'],
            'food-engineering' => ['Shamima Nasrin', 'Lab Officer', 'Food Processing Labs'],
            'business-administration' => ['Jahangir Alam', 'Administrative Officer', 'Department Office'],
            'english' => ['Sabbir Ahmed', 'Administrative Officer', 'Department Office'],
        ];

        $portraits = ['portrait-3.jpg', 'portrait-4.jpg', 'portrait-5.jpg', 'portrait-6.jpg'];
        $p = 0;

        foreach ($faculty as $deptSlug => $members) {
            $dept = Department::where('slug', $deptSlug)->first();
            if (! $dept) {
                continue;
            }
            // Retire the generic "Dr. X Faculty N" demo people for this department.
            Person::where('type', Person::TYPE_FACULTY)->where('department_id', $dept->id)
                ->where('name', 'like', 'Dr. % Faculty %')->update(['is_active' => false]);

            foreach ($members as $i => [$name, $designation, $spec, $isHead]) {
                $slug = Str::slug($name).'-'.$deptSlug;
                $person = Person::updateOrCreate(
                    ['slug' => $slug],
                    [
                        'name' => $name, 'type' => Person::TYPE_FACULTY, 'department_id' => $dept->id,
                        'position' => $designation, 'designation' => $designation, 'specialization' => $spec,
                        'email' => Str::of($name)->replace(['Dr. ', 'Engr. '], '')->slug('.').'@npiub.edu.bd',
                        'contact' => '01700-'.str_pad((string) (100000 + $p * 137 % 900000), 6, '0', STR_PAD_LEFT),
                        'biography' => $name.' is a dedicated member of the '.$dept->name.' faculty, specialising in '.$spec.'.',
                        'priority' => $i + 1, 'is_active' => true,
                    ],
                );
                $this->attach($person, $portraits[$p % count($portraits)], 'photo');
                $p++;

                if ($isHead) {
                    $update = ['head_person_id' => $person->id];
                    if (blank($dept->head_message)) {
                        $update['head_message'] = '<p>Welcome to the Department of '.$dept->name.'. Our programme blends rigorous theory with hands-on practice and close mentoring, preparing graduates who are skilled, ethical and ready for a changing world. I invite you to explore what our department has to offer.</p>';
                    }
                    $dept->update($update);
                }
            }

            // Technical / administrative officer for the department.
            if (isset($officers[$deptSlug])) {
                [$oname, $otitle, $ooffice] = $officers[$deptSlug];
                $officer = Person::updateOrCreate(
                    ['slug' => Str::slug($oname).'-'.$deptSlug],
                    [
                        'name' => $oname, 'type' => Person::TYPE_OFFICER, 'department_id' => $dept->id,
                        'position' => $otitle, 'designation' => $otitle, 'office_type' => $ooffice,
                        'email' => Str::slug($oname, '.').'@npiub.edu.bd',
                        'contact' => '01700-'.str_pad((string) (200000 + $p * 91 % 700000), 6, '0', STR_PAD_LEFT),
                        'office_room' => 'Room '.(101 + ($p % 20)).', Academic Building',
                        'priority' => 1, 'is_active' => true,
                    ],
                );
                $this->attach($officer, $portraits[$p % count($portraits)], 'photo');
                $p++;
            }
        }
    }

    /**
     * Give each department its accent theme, tagline, icon, facilities and hero
     * banner (fill-if-blank), and tag sample content to departments so the
     * themed department pages render fully.
     */
    private function seedDepartments(): void
    {
        $stat = fn ($value, $suffix, $label, $count = true) => compact('value', 'suffix', 'label', 'count');
        $founded = fn ($year) => ['value' => $year, 'suffix' => '', 'label' => 'Founded', 'count' => false];

        $themes = [
            'cse' => ['#3730a3', 'Building the software, systems and intelligence of tomorrow.', 'computer-desktop', [
                ['title' => 'Software & Programming Lab', 'description' => 'Modern workstations for programming, web and mobile development.'],
                ['title' => 'AI & Data Science Lab', 'description' => 'GPU-enabled machines for machine learning and data analytics.'],
                ['title' => 'Networking & Security Lab', 'description' => 'Hands-on infrastructure for networking and cyber-security.'],
            ], [$stat(620, '+', 'Students'), $stat(18, '', 'Faculty'), $stat(6, '', 'Labs'), $founded(2016)]],
            'eee' => ['#b45309', 'Powering industry with circuits, energy and control.', 'light-bulb', [
                ['title' => 'Circuits & Electronics Lab', 'description' => 'Benches for analogue and digital electronics experiments.'],
                ['title' => 'Power Systems Lab', 'description' => 'Equipment for machines, power and energy studies.'],
                ['title' => 'Embedded & Control Lab', 'description' => 'Microcontrollers and control-systems workstations.'],
            ], [$stat(480, '+', 'Students'), $stat(15, '', 'Faculty'), $stat(6, '', 'Labs'), $founded(2016)]],
            'food-engineering' => ['#0f766e', 'Engineering safe, quality food from farm to table.', 'beaker', [
                ['title' => 'Food Processing Lab', 'description' => 'Pilot-scale processing and preservation equipment.'],
                ['title' => 'Food Chemistry Lab', 'description' => 'Analysis of composition, quality and safety.'],
                ['title' => 'Microbiology Lab', 'description' => 'Food safety and microbiological testing.'],
            ], [$stat(240, '+', 'Students'), $stat(12, '', 'Faculty'), $stat(5, '', 'Labs'), $founded(2017)]],
            'business-administration' => ['#1e40af', 'Developing the leaders and entrepreneurs of tomorrow.', 'briefcase', [
                ['title' => 'Business Simulation Lab', 'description' => 'Software for finance, analytics and decision-making.'],
                ['title' => 'Presentation Studio', 'description' => 'Spaces for case studies, pitches and group work.'],
                ['title' => 'Incubation Corner', 'description' => 'Support for student start-ups and entrepreneurship.'],
            ], [$stat(900, '+', 'Students'), $stat(22, '', 'Faculty'), $stat(2, '', 'Programmes'), $founded(2015)]],
            'english' => ['#9f1239', 'Language, literature and the power of communication.', 'book-open', [
                ['title' => 'Language Lab', 'description' => 'Audio-visual resources for listening and speaking.'],
                ['title' => 'Literature Resource Room', 'description' => 'A curated collection of literary and reference texts.'],
                ['title' => 'Writing & Media Studio', 'description' => 'Facilities for creative and professional writing.'],
            ], [$stat(320, '+', 'Students'), $stat(14, '', 'Faculty'), $stat(3, '', 'Courses'), $founded(2015)]],
        ];

        foreach ($themes as $slug => [$accent, $tagline, $icon, $facilities, $extraStats]) {
            $d = Department::where('slug', $slug)->first();
            if (! $d) {
                continue;
            }
            $update = [];
            if (blank($d->accent_color)) {
                $update['accent_color'] = $accent;
            }
            if (blank($d->tagline)) {
                $update['tagline'] = $tagline;
            }
            if (blank($d->icon)) {
                $update['icon'] = $icon;
            }
            if (blank($d->facilities)) {
                $update['facilities'] = $facilities;
            }
            if (blank($d->extra_stats)) {
                $update['extra_stats'] = $extraStats;
            }
            if (blank($d->summary)) {
                $update['summary'] = "The Department of {$d->name} offers industry-focused education with modern labs and experienced faculty.";
            }
            if (blank($d->overview)) {
                $update['overview'] = "<p>The Department of <strong>{$d->name}</strong> is committed to academic excellence, research, and producing job-ready graduates. Our curriculum blends theory with hands-on practice.</p>";
            }
            if (! empty($update)) {
                $d->update($update);
            }
            $heroFile = $this->img.'/dept-hero-'.$slug.'.jpg';
            if (! $d->getFirstMedia('hero') && file_exists($heroFile)) {
                $d->addMedia($heroFile)->preservingOriginal()->toMediaCollection('hero');
            }
        }

        // Tag sample research to its department (fill-if-blank).
        $researchDept = [
            'machine-learning-crop-yield-prediction' => 'cse',
            'renewable-microgrid-rural-electrification' => 'eee',
            'food-preservation-local-produce' => 'food-engineering',
        ];
        foreach ($researchDept as $slug => $deptSlug) {
            $r = Research::where('slug', $slug)->first();
            $dept = Department::where('slug', $deptSlug)->first();
            if ($r && $dept && blank($r->department_id)) {
                $r->update(['department_id' => $dept->id]);
            }
        }

        // Link sample alumni to departments via their label.
        $labelMap = ['CSE' => 'cse', 'EEE' => 'eee', 'Food Engineering' => 'food-engineering', 'BBA' => 'business-administration', 'MBA' => 'business-administration', 'English' => 'english'];
        foreach (Alumnus::whereNull('department_id')->whereNotNull('department_label')->get() as $a) {
            $deptSlug = $labelMap[$a->department_label] ?? null;
            $dept = $deptSlug ? Department::where('slug', $deptSlug)->first() : null;
            if ($dept) {
                $a->update(['department_id' => $dept->id]);
            }
        }

        // Tag a couple of notices + the gallery album to CSE so its page is fully populated.
        if ($cse = Department::where('slug', 'cse')->first()) {
            foreach (['final-exam-routine-published', 'library-extended-hours-notice'] as $slug) {
                $n = Notice::where('slug', $slug)->first();
                if ($n && blank($n->department_id)) {
                    $n->update(['department_id' => $cse->id]);
                }
            }
            $album = GalleryAlbum::where('slug', 'campus-life')->first();
            if ($album && blank($album->department_id)) {
                $album->update(['department_id' => $cse->id]);
            }
        }
    }

    /** Attach an image to a single-file collection only if it has none yet. */
    /**
     * A head plus a couple of officers/staff for each administrative office
     * page, so the "Officers & Staff" section renders full. Only fills an
     * office that has no head assigned yet (real assignments are never
     * overwritten); people are created by slug so re-running is safe.
     */
    private function seedOfficeMembers(): void
    {
        $offices = [
            'office-pro-vc' => [
                ['Prof. Dr. Md. Habibur Rahman', 'Pro-Vice-Chancellor', 'provc@npiub.edu.bd', '01969-992016', 'Room 102, Admin Building', 'Sun–Thu, 3–5 PM'],
                [['Mr. Abdul Karim', 'Executive Assistant', 'provc.office@npiub.edu.bd', '01700-000101'], ['Ms. Nasrin Akter', 'Office Assistant', null, '01700-000102']],
            ],
            'office-treasurer' => [
                ['Mr. Md. Shahidul Islam', 'Treasurer', 'treasurer@npiub.edu.bd', '01969-992017', 'Room 201, Admin Building', 'Sun–Thu, 10 AM–4 PM'],
                [['Mr. Rafiqul Alam', 'Accounts Officer', 'accounts@npiub.edu.bd', '01700-000201'], ['Ms. Sultana Razia', 'Assistant', null, '01700-000202']],
            ],
            'office-registrar' => [
                ['Prof. Md. Anisur Rahman', 'Registrar', 'registrar@npiub.edu.bd', '01969-992018', 'Room 105, Admin Building', 'Sun–Thu, 10 AM–4 PM'],
                [['Mr. Jahangir Alam', 'Assistant Registrar', 'ar@npiub.edu.bd', '01700-000301'], ['Ms. Farhana Yasmin', 'Section Officer', null, '01700-000302']],
            ],
            'office-controller' => [
                ['Prof. Dr. Kamrul Hasan', 'Controller of Examinations', 'controller@npiub.edu.bd', '01969-992019', 'Room 106, Admin Building', 'Sun–Thu, 10 AM–4 PM'],
                [['Mr. Selim Reza', 'Deputy Controller', 'dce@npiub.edu.bd', '01700-000401'], ['Ms. Ayesha Siddika', 'Exam Officer', null, '01700-000402']],
            ],
            'iqac' => [
                ['Prof. Dr. Nazrul Islam', 'Director, IQAC', 'iqac@npiub.edu.bd', '01969-992020', 'Room 301, Academic Building', 'Sun–Thu, 10 AM–4 PM'],
                [['Mr. Tanvir Ahmed', 'Additional Director', 'iqac.ad@npiub.edu.bd', '01700-000501']],
            ],
            'office-finance-accounts' => [
                ['Mr. Abdur Rob', 'Director, Finance & Accounts', 'finance@npiub.edu.bd', '01969-992021', 'Room 202, Admin Building', 'Sun–Thu, 10 AM–4 PM'],
                [['Mr. Habib Ullah', 'Senior Accountant', 'accountant@npiub.edu.bd', '01700-000601'], ['Ms. Rehana Parvin', 'Cashier', null, '01700-000602']],
            ],
            'office-proctor' => [
                ['Mr. Mahfuzur Rahman', 'Proctor', 'proctor@npiub.edu.bd', '01969-992022', 'Room 110, Admin Building', 'Sun–Thu, 10 AM–5 PM'],
                [['Mr. Shamsul Haque', 'Assistant Proctor', null, '01700-000701']],
            ],
            'library' => [
                ['Ms. Shirin Sultana', 'Librarian', 'library@npiub.edu.bd', '01969-992023', 'Central Library, Ground Floor', 'Sun–Thu, 9 AM–6 PM'],
                [['Mr. Nurul Amin', 'Assistant Librarian', 'library.asst@npiub.edu.bd', '01700-000801'], ['Ms. Marufa Khatun', 'Library Assistant', null, '01700-000802']],
            ],
            'ict-cell' => [
                ['Mr. Rifat Mahmud', 'Director, ICT Cell', 'ict@npiub.edu.bd', '01969-992024', 'ICT Cell, Academic Building', 'Sun–Thu, 9 AM–5 PM'],
                [['Mr. Sabbir Hossain', 'System Administrator', 'sysadmin@npiub.edu.bd', '01700-000901'], ['Mr. Imran Kabir', 'Network Engineer', null, '01700-000902']],
            ],
            'office-admission' => [
                ['Mr. Golam Mostafa', 'Director, Admissions', 'admission@npiub.edu.bd', '01969-992025', 'Admission Office, Ground Floor', 'Sun–Thu, 9 AM–5 PM'],
                [['Ms. Taslima Begum', 'Admission Officer', 'admission.officer@npiub.edu.bd', '01700-001001'], ['Mr. Arif Hossain', 'Counsellor', null, '01700-001002']],
            ],
        ];

        $portraits = ['portrait-1.jpg', 'portrait-2.jpg', 'portrait-3.jpg', 'portrait-4.jpg', 'portrait-5.jpg', 'portrait-6.jpg'];
        $pi = 0;

        foreach ($offices as $slug => [$headData, $staffData]) {
            $page = Page::where('slug', $slug)->first();
            if (! $page || $page->headPerson) {
                continue; // no such office, or a head is already assigned
            }

            [$hName, $hRole, $hEmail, $hContact, $hRoom, $hHours] = $headData;
            $head = Person::updateOrCreate(
                ['slug' => Str::slug($hName).'-'.Str::slug($slug)],
                ['name' => $hName, 'type' => Person::TYPE_OFFICER, 'office_type' => $hRole,
                    'designation' => $hRole, 'position' => $hRole, 'email' => $hEmail, 'contact' => $hContact,
                    'office_room' => $hRoom, 'office_hours' => $hHours, 'is_active' => true, 'priority' => 1,
                    'office_page_id' => $page->id, 'is_office_head' => true],
            );
            $this->attach($head, $portraits[$pi++ % count($portraits)], 'photo');

            foreach ($staffData as $s) {
                [$sName, $sRole, $sEmail, $sContact] = array_pad($s, 4, null);
                $person = Person::updateOrCreate(
                    ['slug' => Str::slug($sName).'-'.Str::slug($slug)],
                    ['name' => $sName, 'type' => Person::TYPE_OFFICER, 'office_type' => $hRole,
                        'designation' => $sRole, 'position' => $sRole, 'email' => $sEmail, 'contact' => $sContact,
                        'is_active' => true, 'priority' => 5,
                        'office_page_id' => $page->id, 'is_office_head' => false],
                );
                $this->attach($person, $portraits[$pi++ % count($portraits)], 'photo');
            }
        }
    }

    private function attach(Model $model, string $file, string $collection = 'image'): void
    {
        $path = $file === 'ceremony.webp' ? public_path('images/convocation/'.$file) : $this->img.'/'.$file;

        if (! file_exists($path)) {
            return;
        }
        if ($model->getFirstMedia($collection)) {
            return;
        }
        $model->addMedia($path)->preservingOriginal()->toMediaCollection($collection);
    }

    private function seedSliders(): void
    {
        $slides = [
            ['The first convocation', 'NPI University of Bangladesh, 2025', 'University gallery', url('/galleries'), 'graduates.webp'],
            ['The academic procession', 'From the first convocation, 2025', 'University gallery', url('/galleries'), 'procession.webp'],
            ['At the ceremony', 'NPI University of Bangladesh, 2025', 'University gallery', url('/galleries'), 'ceremony.webp'],
        ];

        foreach ($slides as $i => [$title, $subtitle, $cta, $ctaUrl, $image]) {
            $slider = Slider::updateOrCreate(
                ['title' => $title],
                ['subtitle' => $subtitle, 'cta_label' => $cta, 'cta_url' => $ctaUrl, 'sort_order' => $i + 1, 'is_active' => true],
            );
            // Replace a placeholder logo image with a proper hero image.
            $existing = $slider->getFirstMedia('image');
            if (! $existing || str_contains((string) $existing->file_name, 'logo')) {
                $existing?->delete();
                $slider->addMedia(public_path('images/convocation/'.$image))->preservingOriginal()->toMediaCollection('image');
            }
        }
    }

    private function seedLeadership(): void
    {
        // Vice-Chancellor (Office/Leadership) — fill message + photo if blank;
        // create a sample only when none exists at all.
        $vc = Person::where('type', Person::TYPE_LEADERSHIP)
            ->whereRaw('LOWER(position) LIKE ?', ['%vice%chancellor%'])->first()
            ?? Person::where('type', Person::TYPE_LEADERSHIP)
                ->whereRaw('LOWER(position) LIKE ?', ['%vice chancellor%'])->first();

        if (! $vc) {
            $vc = Person::firstOrCreate(
                ['slug' => 'vice-chancellor'],
                ['name' => 'Prof. Dr. A. K. M. Rahman', 'type' => Person::TYPE_LEADERSHIP, 'position' => 'Vice-Chancellor', 'office_type' => 'Administration', 'priority' => 1, 'is_active' => true],
            );
        }
        $this->fillLeader($vc,
            'Education is the surest investment a nation can make in its future.',
            'Welcome to NPI University of Bangladesh. Since our founding in 2015 we have grown into a community where rigorous academics meet practical skill and ethical grounding. Our faculty are committed teachers and researchers; our campus is a place where students are known, supported and challenged. I warmly invite you to join us and build a future of purpose and contribution.',
            'portrait-1.jpg');

        // Board of Trustees Chairman — fill message + photo if blank.
        $chair = Person::where('type', Person::TYPE_TRUSTEE)
            ->whereRaw('LOWER(position) LIKE ?', ['%chairman%'])
            ->whereRaw('LOWER(position) NOT LIKE ?', ['%vice%'])
            ->orderBy('priority')->first();

        if ($chair) {
            $this->fillLeader($chair,
                'We are building an institution of integrity, opportunity and lasting national contribution.',
                'On behalf of the Board of Trustees, it is my privilege to welcome you to NPI University of Bangladesh. Our vision is an institution that combines academic excellence with strong values — one that opens doors for capable students regardless of background, and that serves the wider development of Bangladesh. We are committed to good governance, sound stewardship and steady, principled growth.',
                'portrait-2.jpg');
        }
    }

    private function fillLeader(Person $p, string $quote, string $message, string $photo): void
    {
        $update = [];
        if (blank($p->home_quote)) {
            $update['home_quote'] = $quote;
        }
        if (blank($p->home_message)) {
            $update['home_message'] = $message;
        }
        if (blank($p->biography)) {
            $update['biography'] = $message;
        }
        if (! empty($update)) {
            $p->update($update);
        }
        $this->attach($p, $photo, 'photo');
    }

    private function seedNews(): void
    {
        $items = [
            ['first-convocation-in-pictures', 'The first convocation in pictures', 'Campus', 'University gallery', 'ceremony.webp',
                'Photographs from NPI University of Bangladesh’s first convocation in 2025.',
                'The university’s photo archive records the graduates in academic dress, the procession and the convocation ceremony.'],
            ['cse-national-programming-contest', 'Department of CSE hosts national programming contest', 'Academics', 'CSE Department', 'cover-2.jpg',
                'Teams from universities across the country competed in a day-long programming contest organised by the Department of Computer Science & Engineering.',
                'The Department of Computer Science & Engineering hosted a national programming contest on campus, drawing competitive teams from across Bangladesh. The event featured algorithmic challenges, a technical seminar and a career fair with industry partners.'],
            ['npiub-industry-mou-internships', 'NPIUB signs MoU with industry partners for internships', 'Partnership', 'Public Relations', 'cover-3.jpg',
                'A new memorandum of understanding will create structured internship and placement opportunities for students in leading local firms.',
                'NPI University of Bangladesh has signed a memorandum of understanding with several industry partners to expand internship, training and placement opportunities for its students, strengthening the link between classroom learning and professional practice.'],
            ['research-symposium-student-innovation', 'Research symposium showcases student innovation', 'Research', 'Research Cell', 'cover-4.jpg',
                'Undergraduate and graduate researchers presented projects spanning artificial intelligence, renewable energy and food technology.',
                'The annual research symposium brought together students and faculty to present original work across the university’s disciplines. Selected projects were recognised for their originality and potential real-world impact.'],
            ['central-library-wing-inaugurated', 'New library wing inaugurated on campus', 'Campus', 'Public Relations', 'cover-5.jpg',
                'The expanded central library adds modern reading spaces, a digital resource centre and an enlarged print collection for students.',
                'The university inaugurated a new wing of its central library, adding quiet reading rooms, group-study spaces and an expanded digital resource centre to support teaching, learning and research across all faculties.'],
        ];

        foreach ($items as $i => [$slug, $title, $cat, $author, $cover, $excerpt, $content]) {
            $news = News::updateOrCreate(
                ['slug' => $slug],
                ['title' => $title, 'category' => $cat, 'author_name' => $author, 'excerpt' => $excerpt,
                    'content' => "<p>{$content}</p>", 'status' => 'published',
                    'is_featured' => $i === 0, 'published_at' => now()->subDays(3 + $i * 4)],
            );
            $this->attach($news, $cover, 'cover');
        }
    }

    private function seedEvents(): void
    {
        $items = [
            ['spring-2026-admission-open-house', 'Spring 2026 Admission Open House', 'Main Campus Auditorium', 'Admission Office', 3, 'cover-6.jpg',
                'Meet faculty, tour the campus and learn about programmes, scholarships and the admission process for the Spring 2026 intake.'],
            ['national-seminar-sustainable-engineering', 'National Seminar on Sustainable Engineering', 'Engineering Building Seminar Hall', 'Faculty of Engineering', 12, 'cover-7.jpg',
                'A day of talks and panels on sustainable technology, renewable energy and responsible engineering practice, with speakers from academia and industry.'],
            ['npiub-annual-cultural-festival', 'NPIUB Annual Cultural Festival', 'University Central Field', 'Cultural Club', 22, 'cover-8.jpg',
                'A celebration of music, drama and art bringing together students, staff and alumni for a day of performances and community.'],
        ];

        foreach ($items as [$slug, $title, $venue, $org, $days, $cover, $desc]) {
            $event = Event::updateOrCreate(
                ['slug' => $slug],
                ['title' => $title, 'venue' => $venue, 'organizer' => $org, 'status' => 'published',
                    'starts_at' => now()->addDays($days)->setTime(10, 0), 'ends_at' => now()->addDays($days)->setTime(16, 0),
                    'description' => "<p>{$desc}</p>"],
            );
            $this->attach($event, $cover, 'cover');
        }
    }

    private function seedResearch(): void
    {
        $items = [
            ['machine-learning-crop-yield-prediction', 'Machine-learning approaches for crop-yield prediction in Bangladesh', 'Journal', 'Research Cell, Faculty of Engineering', 'hero-4.jpg',
                'A study applying machine-learning models to local agricultural data to forecast crop yields and support planning for smallholder farmers.'],
            ['renewable-microgrid-rural-electrification', 'Renewable microgrid design for rural electrification', 'Conference', 'Department of Electrical & Electronic Engineering', 'hero-5.jpg',
                'A design study for solar-based microgrids aimed at reliable, affordable electrification of off-grid communities.'],
            ['food-preservation-local-produce', 'Low-cost preservation techniques for local produce', 'Journal', 'Department of Food Engineering', 'hero-6.jpg',
                'An investigation of accessible food-preservation and packaging methods to reduce post-harvest loss for local growers.'],
        ];

        foreach ($items as $i => [$slug, $title, $cat, $author, $cover, $excerpt]) {
            $r = Research::updateOrCreate(
                ['slug' => $slug],
                ['title' => $title, 'category' => $cat, 'author_name' => $author, 'excerpt' => $excerpt,
                    'content' => "<p>{$excerpt} This is sample abstract text; the full paper and citation details are managed from the admin panel.</p>",
                    'status' => 'published', 'published_at' => now()->subDays(10 + $i * 9)],
            );
            $this->attach($r, $cover, 'cover');
        }
    }

    private function seedAlumni(): void
    {
        $items = [
            ['tahmid-hasan', 'Tahmid Hasan', 'CSE', 2020, 'Software Engineer', 'BJIT Group', 'portrait-3.jpg',
                'NPIUB gave me both the technical foundation and the confidence to compete for a role in a leading software company.'],
            ['nusrat-jahan', 'Nusrat Jahan', 'BBA', 2019, 'Management Trainee Officer', 'BRAC Bank', 'portrait-4.jpg',
                'The BBA programme’s focus on real projects and presentations prepared me for the demands of the corporate world.'],
            ['rakibul-islam', 'Rakibul Islam', 'EEE', 2018, 'Assistant Engineer', 'Bangladesh Power Development Board', 'portrait-5.jpg',
                'Hands-on lab work at NPIUB translated directly into my engineering career in the power sector.'],
            ['sadia-afrin', 'Sadia Afrin', 'English', 2021, 'Lecturer', 'A leading English-medium school', 'portrait-6.jpg',
                'My teachers encouraged critical thinking and clear communication — skills I now pass on to my own students.'],
            ['imran-khan', 'Imran Khan', 'Food Engineering', 2020, 'Quality Assurance Officer', 'PRAN-RFL Group', 'portrait-1.jpg',
                'The Food Engineering programme connected classroom science to the realities of the food industry.'],
            ['farhana-akter', 'Farhana Akter', 'BBA', 2017, 'Entrepreneur & Founder', 'Own venture', 'portrait-2.jpg',
                'NPIUB nurtured the entrepreneurial mindset that gave me the courage to start my own business.'],
        ];

        foreach ($items as $i => [$slug, $name, $dept, $year, $position, $company, $photo, $testimonial]) {
            // A fuller biography for the details page, distinct from the short card quote.
            $bio = "<p>{$name} graduated from the Department of {$dept} at NPI University of Bangladesh in {$year}. Since then {$name} has built a career as {$position} at {$company}, applying the practical, hands-on foundation gained at NPIUB to real-world work.</p>"
                .'<p>'.$testimonial.'</p>';
            $data = ['name' => $name, 'department_label' => $dept, 'graduation_year' => $year, 'batch' => (string) $year,
                'current_position' => $position, 'company' => $company, 'designation' => $position,
                'testimonial' => $testimonial, 'bio' => $bio,
                'is_active' => true, 'is_featured' => true];
            // Give the first showcase alumnus a full achievements list too.
            if ($i === 0) {
                $data['achievements'] = '<ul><li>Promoted to Senior Software Engineer within three years of joining.</li><li>Led the migration of a core product to a modern microservice architecture.</li><li>Mentors junior developers and volunteers as a guest speaker at NPIUB career events.</li></ul>';
            }
            $a = Alumnus::updateOrCreate(['slug' => $slug], $data);
            $this->attach($a, $photo, 'photo');
        }

        // A few more alumni per department (shown on department pages, not
        // featured on the homepage) so those sections look full.
        $more = [
            ['zahid-hasan-cse', 'Zahid Hasan', 'CSE', 2019, 'Backend Engineer', 'Therap (BD)', 'portrait-5.jpg',
                'The problem-solving habits I built at NPIUB are exactly what I rely on as a backend engineer every day.'],
            ['maria-sultana-cse', 'Maria Sultana', 'CSE', 2021, 'Frontend Developer', 'Brain Station 23', 'portrait-6.jpg',
                'From my first project to my first job, NPIUB kept pushing me to build real, usable software.'],
            ['omar-faruk-cse', 'Omar Faruk', 'CSE', 2018, 'DevOps Engineer', 'Cefalo', 'portrait-3.jpg',
                'The faculty here cared about how we think, not just what we memorise — that shaped my whole career.'],
        ];
        foreach ($more as [$slug, $name, $dept, $year, $position, $company, $photo, $testimonial]) {
            $a = Alumnus::updateOrCreate(
                ['slug' => $slug],
                ['name' => $name, 'department_label' => $dept, 'graduation_year' => $year, 'batch' => (string) $year,
                    'current_position' => $position, 'company' => $company, 'designation' => $position,
                    'testimonial' => $testimonial, 'bio' => $testimonial,
                    'is_active' => true, 'is_featured' => false],
            );
            $this->attach($a, $photo, 'photo');
        }

        $this->tidyAlumni();
    }

    /**
     * Safely repair mis-mapped legacy alumni records where a full biography was
     * imported into the short "testimonial" field. Non-destructive: an over-long
     * testimonial is moved into the biography ONLY when the biography is empty,
     * and a testimonial that merely repeats the person's name is cleared (the
     * name is preserved in its own field). Idempotent.
     */
    private function tidyAlumni(): void
    {
        Alumnus::query()->whereNotNull('testimonial')->where('testimonial', '!=', '')->get()
            ->each(function (Alumnus $a) {
                $t = trim((string) $a->testimonial);
                if ($t === '') {
                    return;
                }
                if (strcasecmp($t, (string) $a->name) === 0) {
                    $a->update(['testimonial' => null]);

                    return;
                }
                if (mb_strlen($t) > 170 && blank($a->bio)) {
                    $a->update(['bio' => '<p>'.$t.'</p>', 'testimonial' => null]);
                }
            });

        // Split a combined "Title, Company, …" position into the separate job
        // title and company fields when those are still empty, so the card can
        // show just the short title. current_position is kept for the details
        // page. Non-destructive and idempotent.
        Alumnus::query()->whereNotNull('current_position')->where('current_position', '!=', '')->get()
            ->each(function (Alumnus $a) {
                if (filled($a->designation)) {
                    return;
                }
                $pos = trim((string) $a->current_position);
                if (! str_contains($pos, ',')) {
                    $a->update(['designation' => $pos]);

                    return;
                }
                $title = trim(Str::before($pos, ','));
                $rest = trim(Str::after($pos, ','));
                $update = ['designation' => $title];
                if (blank($a->company) && $rest !== '') {
                    $update['company'] = $rest;
                }
                $a->update($update);
            });
    }

    /**
     * Professional demo admission content for the CSE department, so the
     * Admission Information section renders complete. Fill-if-blank per field.
     */
    /**
     * Turn the thin Academic Information stub into a real academic overview.
     * Fill-if-placeholder: only replaces the generic seeded paragraph (or a
     * blank), so any content edited from the admin panel is preserved.
     */
    /**
     * Enrich the admission overview pages (fill-if-placeholder). The tuition and
     * financial-aid pages carry the editable policy prose; the per-department
     * tables are fetched live by their controllers.
     */
    private function seedAdmissionPages(): void
    {
        $pages = [
            'financial-aid' => [
                'placeholder' => '<p>NPIUB offers merit-based and need-based tuition waivers, as well as special scholarships for outstanding results, siblings and freedom-fighter families. Eligibility and amounts are reviewed each semester.</p>',
                'content' => <<<'HTML'
<p>NPI University of Bangladesh is committed to keeping quality higher education within reach. A wide range of merit-based and need-based tuition waivers is available, and every admitted student is automatically assessed for the aid they qualify for.</p>
<h3>Types of financial aid</h3>
<ul>
<li><strong>Merit waivers</strong> — based on your SSC/HSC, Diploma or previous degree results.</li>
<li><strong>Special-category waivers</strong> — for female students, siblings studying together, freedom-fighter families, and physically-challenged students.</li>
<li><strong>Need-based support</strong> — for students facing genuine financial hardship, reviewed case by case.</li>
</ul>
<h3>Good to know</h3>
<ul>
<li>A student receives one waiver — the highest for which they are eligible.</li>
<li>Waivers apply to tuition fees and are retained by maintaining the required CGPA.</li>
<li>Eligibility and amounts are reviewed each semester by the Admission Office.</li>
</ul>
HTML,
            ],
            'tuition-fees' => [
                'placeholder' => '<p>NPI University of Bangladesh is committed to keeping quality education affordable. Costs typically comprise a one-time admission fee and per-credit tuition, along with modest fees for laboratories, the library and other services.</p><p>Fees vary by programme and are payable each semester. For the current fee schedule and payment options, please contact the Admission Office or the Finance &amp; Accounts Office, and see the available waivers on the Financial Aid &amp; Scholarships page.</p>',
                'content' => <<<'HTML'
<p>NPI University of Bangladesh keeps quality education affordable through a transparent, semester-based fee structure. Costs comprise a one-time admission fee and per-credit tuition, together with modest fees for laboratories, the library and co-curricular activities.</p>
<p>The tables below show the current fees for each department. Fees are payable each semester, and generous waivers are available to reduce them.</p>
HTML,
            ],
            'admission-brochure' => [
                'placeholder' => '<p>Download the NPIUB admission brochure and programme flyers for detailed information on our faculties, programmes, facilities, fees and scholarships. The latest documents are available from the Forms &amp; Downloads section.</p>',
                'content' => <<<'HTML'
<p>Get everything you need to know about studying at NPI University of Bangladesh in one place. Our admission brochure and programme flyers cover our faculties and departments, programme structures, facilities and laboratories, tuition fees, scholarships and the step-by-step admission process.</p>
<h3>What&rsquo;s inside</h3>
<ul>
<li>Overview of faculties, departments and programmes</li>
<li>Admission requirements and how to apply</li>
<li>Tuition fees and available scholarships</li>
<li>Campus facilities and student life</li>
</ul>
<p>Download the latest brochure and flyers from the <a href="/downloads">Forms &amp; Downloads</a> section, or request a printed copy from the Admission Office.</p>
HTML,
            ],
            'admission-faqs' => [
                'placeholder' => '<h3>When can I apply?</h3><p>Admissions are open for the Spring, Summer and Fall intakes. You may submit an inquiry at any time and our team will advise you of the nearest intake.</p><h3>What are the minimum requirements?</h3><p>Undergraduate applicants need SSC and HSC (or equivalent); graduate applicants need a recognised Bachelor’s degree. Specific GPA requirements depend on the programme.</p><h3>Are scholarships available?</h3><p>Yes — merit- and need-based tuition waivers are available. See the Financial Aid &amp; Scholarships page.</p><h3>How do I apply?</h3><p>Submit the inquiry form on the Admissions page or visit the Admission Office, and our team will guide you through the process.</p>',
                'content' => <<<'HTML'
<h3>Is NPI University of Bangladesh recognised?</h3>
<p>Yes. NPI University of Bangladesh is recognised by the University Grants Commission (UGC) of Bangladesh.</p>

<h3>What are the minimum requirements to apply?</h3>
<p><strong>Undergraduate:</strong> a minimum GPA of 2.5 in both SSC and HSC (or equivalent). If the GPA in either examination is 2.00, a combined GPA of at least 6.00 across the two examinations is required.</p>
<p><strong>Graduate (MBA):</strong> a minimum GPA of 2.5 in a Bachelor&rsquo;s/Honours degree or equivalent (including BBA).</p>

<h3>Which documents do I need to apply?</h3>
<ul>
<li>A photocopy of your National ID card (NID) or birth certificate</li>
<li>Photocopies of your SSC/equivalent and HSC/Diploma marksheets</li>
<li>Four passport-size photographs</li>
</ul>

<h3>What is the medium of instruction?</h3>
<p>Examinations are held in English and written work must be submitted in English, so a good command of English is recommended.</p>

<h3>Are classes held online?</h3>
<p>Classes are held on campus. Course materials are usually shared online as well, so students who occasionally cannot attend in person can keep up.</p>

<h3>Is attendance counted?</h3>
<p>Yes. Attendance carries marks, and regular attendance is important to properly follow each course.</p>

<h3>Are there classes for working professionals?</h3>
<p>Yes. Classes for working professionals are arranged on Fridays and Saturdays.</p>

<h3>Are there any hidden charges?</h3>
<p>No. There are no hidden fees beyond the published fee structure. See the Tuition Fees page for the full breakdown.</p>

<h3>What facilities are available on campus?</h3>
<p>Well-maintained classrooms, a library, physics, chemistry, computer, food and electrical laboratories, and bus transport for students coming from remote areas.</p>

<h3>Are scholarships available?</h3>
<p>Yes — merit-based and need-based tuition waivers are available. See the Financial Aid &amp; Scholarships page for details.</p>

<h3>How do I apply?</h3>
<p>Submit the inquiry form on the Admissions page or visit the Admission Office, and our team will guide you through the process.</p>
HTML,
            ],
        ];

        foreach ($pages as $slug => $def) {
            $page = Page::where('slug', $slug)->first();
            if ($page && in_array(trim((string) $page->content), ['', $def['placeholder']], true)) {
                $page->update(['content' => $def['content']]);
            }
        }
    }

    private function seedAcademicInformation(): void
    {
        $page = Page::where('slug', 'academic-information')->first();
        if (! $page) {
            return;
        }

        $placeholder = '<p>NPI University of Bangladesh delivers its programmes through three faculties — Engineering, Business Studies and Arts &amp; Humanities — each comprising academic departments that offer undergraduate and graduate programmes built on a credit-hour system.</p>';

        $content = <<<'HTML'
<p>NPI University of Bangladesh delivers higher education through three faculties — Engineering, Business Studies and Arts &amp; Humanities — each made up of academic departments offering undergraduate and graduate programmes. Teaching combines rigorous coursework with practical, hands-on training in modern classrooms and laboratories.</p>

<h3>Academic framework</h3>
<p>The university follows a semester-based, credit-hour system. Programmes are organised into semesters, and each course carries a defined number of credits reflecting its weekly class and laboratory hours. Students progress by completing the required credits for their programme, guided throughout by an assigned academic adviser.</p>

<h3>The credit-hour system</h3>
<ul>
<li>Undergraduate programmes typically require between 140 and 163 credits, completed over 7 to 8 semesters.</li>
<li>Each semester runs for about six months, with two semesters in an academic year.</li>
<li>One credit generally corresponds to one hour of theory class per week, or two to three hours of laboratory work, across the semester.</li>
<li>Continuous assessment — class tests, assignments, presentations, mid-term and final examinations — determines each course grade.</li>
</ul>

<h3>Medium of instruction</h3>
<p>English is the medium of instruction across all programmes. Classes, coursework, examinations and academic materials are conducted in English, preparing graduates for higher study and professional practice at home and abroad.</p>

<h3>Grading system</h3>
<p>Student performance is measured on a 4.00-point scale. The Grade Point Average (GPA) is calculated each semester and the Cumulative Grade Point Average (CGPA) reflects overall progress.</p>
<ul>
<li><strong>A+</strong> &nbsp; 80% and above &nbsp; — &nbsp; 4.00</li>
<li><strong>A</strong> &nbsp; 75–79% &nbsp; — &nbsp; 3.75</li>
<li><strong>A−</strong> &nbsp; 70–74% &nbsp; — &nbsp; 3.50</li>
<li><strong>B+</strong> &nbsp; 65–69% &nbsp; — &nbsp; 3.25</li>
<li><strong>B</strong> &nbsp; 60–64% &nbsp; — &nbsp; 3.00</li>
<li><strong>B−</strong> &nbsp; 55–59% &nbsp; — &nbsp; 2.75</li>
<li><strong>C+</strong> &nbsp; 50–54% &nbsp; — &nbsp; 2.50</li>
<li><strong>C</strong> &nbsp; 45–49% &nbsp; — &nbsp; 2.25</li>
<li><strong>D</strong> &nbsp; 40–44% &nbsp; — &nbsp; 2.00</li>
<li><strong>F</strong> &nbsp; below 40% &nbsp; — &nbsp; 0.00</li>
</ul>

<h3>Academic support</h3>
<p>Every student is supported by faculty advisers, well-equipped libraries and laboratories, and a student portal (i-EMS) for registration, results and academic records. The academic calendar sets out semester dates, registration periods, examinations and holidays for the year.</p>
HTML;

        if (in_array(trim((string) $page->content), ['', $placeholder], true)) {
            $page->update(['content' => $content]);
        }
    }

    /**
     * Seed a demo tri-semester calendar so the Academic Calendar page shows its
     * full design out of the box. Idempotent — only seeds when no terms exist,
     * so admin-managed terms are never overwritten.
     */
    private function seedAcademicCalendar(): void
    {
        if (AcademicTerm::query()->withTrashed()->exists()) {
            return;
        }

        $terms = [
            [
                'title' => 'Spring 2026', 'session' => '2025–2026', 'is_current' => true, 'sort' => 1,
                'events' => [
                    ['event' => 'Admission & registration', 'date' => '1–10 January 2026', 'note' => 'Late registration with a fee until 15 January.'],
                    ['event' => 'Classes begin', 'date' => '12 January 2026', 'note' => ''],
                    ['event' => 'Last date for course add/drop', 'date' => '22 January 2026', 'note' => ''],
                    ['event' => 'Mid-term examinations', 'date' => '2–7 March 2026', 'note' => ''],
                    ['event' => 'Spring recess', 'date' => '29 March – 4 April 2026', 'note' => ''],
                    ['event' => 'Classes end', 'date' => '4 June 2026', 'note' => ''],
                    ['event' => 'Final examinations', 'date' => '8–20 June 2026', 'note' => ''],
                    ['event' => 'Result publication', 'date' => '30 June 2026', 'note' => ''],
                ],
            ],
            [
                'title' => 'Summer 2026', 'session' => '2025–2026', 'is_current' => false, 'sort' => 2,
                'events' => [
                    ['event' => 'Admission & registration', 'date' => '1–8 July 2026', 'note' => ''],
                    ['event' => 'Classes begin', 'date' => '12 July 2026', 'note' => ''],
                    ['event' => 'Mid-term examinations', 'date' => '31 August – 5 September 2026', 'note' => ''],
                    ['event' => 'Classes end', 'date' => '3 December 2026', 'note' => ''],
                    ['event' => 'Final examinations', 'date' => '7–19 December 2026', 'note' => ''],
                    ['event' => 'Result publication', 'date' => '29 December 2026', 'note' => ''],
                ],
            ],
            [
                'title' => 'Fall 2026', 'session' => '2026–2027', 'is_current' => false, 'sort' => 3,
                'events' => [
                    ['event' => 'Admission & registration', 'date' => 'Announced before term', 'note' => 'Exact dates published by the Registrar.'],
                    ['event' => 'Classes begin', 'date' => 'January 2027', 'note' => ''],
                ],
            ],
        ];

        foreach ($terms as $t) {
            AcademicTerm::create($t);
        }
    }

    private function seedCseAdmission(): void
    {
        $dept = Department::where('slug', 'cse')->first();
        if (! $dept) {
            return;
        }

        $intro = <<<'HTML'
<p>Begin your journey in Computer Science &amp; Engineering with a clear, well-supported admission process designed to help you succeed.</p>
<p><strong>Semester system.</strong> Each academic semester runs for six months, and there are two semesters every year — the <strong>Winter</strong> semester (January–June) and the <strong>Summer</strong> semester (July–December).</p>
HTML;
        $elig = <<<'HTML'
<ul>
<li>A minimum GPA of <strong>2.5</strong> in both SSC/equivalent and HSC/equivalent from the Science group.</li>
<li>If the GPA in either SSC or HSC is 2.00, a combined GPA of at least <strong>6.00</strong> across the two examinations is required.</li>
<li>Holders of a Diploma in Engineering with a GPA of 2.5 (on a 4.0 scale) or at least a second division are eligible. Course waivers may be granted on the recommendation of the departmental equivalence committee.</li>
<li>Diploma-in-CSE students complete <strong>7 semesters in 3.5 years</strong> (140.5 credits); HSC/regular students complete <strong>8 semesters in 4 years</strong> (163 credits).</li>
</ul>
<p><strong>Available from the department office:</strong> Syllabus — 7 semesters (140.5 credits); Syllabus — 8 semesters (163 credits); and the waiver list for Diploma-in-Computer-Technology students.</p>
HTML;
        $feeNote = <<<'HTML'
<p><strong>Standard total —</strong> 8 semesters (163 credits): <strong>BDT 3,61,400</strong> &nbsp;·&nbsp; 7 semesters (140.5 credits): <strong>BDT 3,20,900</strong>.</p>
<p>To widen access to higher education in rural areas, tuition fees have been reduced (admission fee included):</p>
<ul>
<li>8 semesters (163 credits): <strong>BDT 2,00,000</strong></li>
<li>7 semesters (140.5 credits): <strong>BDT 1,70,000</strong></li>
</ul>
HTML;

        $update = [];

        // Rich-text fields: fill when blank, still the generic demo placeholder,
        // or an earlier version of this same seed. Genuine admin edits are kept.
        $replaceable = [
            'admission_info' => ['', '<p>Applications for the Spring and Fall intakes are accepted online. Shortlisted candidates are invited for an interview.</p>', $intro],
            'eligibility' => ['', '<p>HSC/A-Level with Mathematics, minimum GPA 3.0.</p>', $elig],
            'fee_structure' => ['', '<p>Admission fee, per-credit tuition and lab fees apply. See the office for the current schedule.</p>', $feeNote],
        ];
        foreach (['admission_info' => $intro, 'eligibility' => $elig, 'fee_structure' => $feeNote] as $key => $value) {
            if (in_array(trim((string) $dept->{$key}), $replaceable[$key], true)) {
                $update[$key] = $value;
            }
        }

        // Structured tables/contacts: fill only when still empty.
        if (empty($dept->fee_items)) {
            $update['fee_items'] = [
                ['description' => 'Admission Fee', 'amount' => '8,000'],
                ['description' => 'Semester Registration Fee', 'amount' => '3,000'],
                ['description' => 'Tuition Fee (per credit)', 'amount' => '1,800'],
                ['description' => 'Lab Charge (per semester)', 'amount' => '1,500'],
                ['description' => 'Library Fee (per semester)', 'amount' => '1,500'],
                ['description' => 'Co-curricular Fee (per semester)', 'amount' => '1,500'],
            ];
        }
        if (empty($dept->scholarship_groups)) {
            $update['scholarship_groups'] = [
                ['title' => 'Based on HSC result', 'rows' => [
                    ['label' => 'GPA 5.00', 'value' => '100%'],
                    ['label' => 'GPA 4.80', 'value' => '75%'],
                    ['label' => 'GPA 4.50', 'value' => '50%'],
                    ['label' => 'GPA 4.00', 'value' => '25%'],
                    ['label' => 'GPA 3.75', 'value' => '15%'],
                    ['label' => 'GPA 3.50', 'value' => '10%'],
                ]],
                ['title' => 'Based on Diploma (Engineering) result', 'rows' => [
                    ['label' => 'GPA 3.75', 'value' => '100%'],
                    ['label' => 'GPA 3.50', 'value' => '75%'],
                    ['label' => 'GPA 3.40', 'value' => '50%'],
                    ['label' => 'GPA 3.30', 'value' => '25%'],
                    ['label' => 'GPA 3.20', 'value' => '15%'],
                    ['label' => 'GPA 3.00', 'value' => '10%'],
                ]],
                ['title' => 'Special categories', 'rows' => [
                    ['label' => 'Female students', 'value' => '50%'],
                    ['label' => 'Tribal students', 'value' => '35%'],
                    ['label' => 'Physically disabled', 'value' => '30%'],
                    ['label' => 'Siblings (each)', 'value' => '30%'],
                    ['label' => 'Need-based', 'value' => '20%'],
                ]],
            ];
            // Clear the legacy scholarship HTML (which held the old tables/contacts)
            // so it does not duplicate the new structured tables.
            $update['scholarship_info'] = null;
        }
        if (empty($dept->admission_contacts)) {
            $update['admission_contacts'] = [
                ['name' => 'Md. Juwel Rana', 'role' => 'Admission Officer, NPIUB', 'phone' => '01703-444111'],
                ['name' => 'Md. Tanvir Rahman', 'role' => 'Technical Officer, CSE, NPIUB', 'phone' => '01576-739670'],
            ];
        }

        if (! empty($update)) {
            $dept->update($update);
        }
    }

    /**
     * Fill demo admission data for the remaining departments (fill-if-empty) so
     * the aggregated Tuition Fees and Financial Aid pages show their full design.
     * Numbers are indicative placeholders — the admin edits them from the
     * department form and the single source of truth flows to every page.
     */
    private function seedDepartmentAdmissions(): void
    {
        // A shared merit ladder used across departments (HSC/A-Level result).
        $hscLadder = [
            'title' => 'Based on HSC / A-Level result',
            'rows' => [
                ['label' => 'GPA 5.00', 'value' => '100%'],
                ['label' => 'GPA 4.80 – 4.99', 'value' => '60%'],
                ['label' => 'GPA 4.50 – 4.79', 'value' => '40%'],
                ['label' => 'GPA 4.00 – 4.49', 'value' => '25%'],
                ['label' => 'GPA 3.50 – 3.99', 'value' => '10%'],
            ],
        ];
        $special = [
            'title' => 'Special categories',
            'rows' => [
                ['label' => 'Female students', 'value' => '50%'],
                ['label' => 'Siblings (each)', 'value' => '30%'],
                ['label' => 'Freedom-fighter family', 'value' => '30%'],
                ['label' => 'Need-based', 'value' => '20%'],
            ],
        ];
        $diplomaLadder = [
            'title' => 'Based on Diploma (Engineering) result',
            'rows' => [
                ['label' => 'GPA 3.75 – 4.00', 'value' => '100%'],
                ['label' => 'GPA 3.50 – 3.74', 'value' => '60%'],
                ['label' => 'GPA 3.25 – 3.49', 'value' => '30%'],
                ['label' => 'GPA 3.00 – 3.24', 'value' => '15%'],
            ],
        ];

        $fees = fn (int $perCredit, int $admission = 8000) => [
            ['description' => 'Admission Fee (one-time)', 'amount' => number_format($admission)],
            ['description' => 'Semester Registration Fee', 'amount' => '3,000'],
            ['description' => 'Tuition Fee (per credit)', 'amount' => number_format($perCredit)],
            ['description' => 'Laboratory Fee (per semester)', 'amount' => '1,500'],
            ['description' => 'Library Fee (per semester)', 'amount' => '1,000'],
            ['description' => 'Co-curricular Fee (per semester)', 'amount' => '1,000'],
        ];

        $data = [
            'eee' => [
                'intro' => 'Electrical &amp; Electronic Engineering at NPIUB blends strong fundamentals with hands-on laboratory training. Admission is open for the Spring and Fall semesters.',
                'elig' => ['A minimum GPA of <strong>2.5</strong> in both SSC and HSC (Science group) is required.',
                    'A combined GPA of at least <strong>6.00</strong> is acceptable when either result is 2.00.',
                    'Diploma-in-Engineering holders may apply for credit waivers subject to the equivalence committee.'],
                'fees' => $fees(1800),
                'sch' => [$hscLadder, $diplomaLadder, $special],
                'contact' => ['name' => 'Md. Juwel Rana', 'role' => 'Admission Officer, NPIUB', 'phone' => '01703-444111'],
            ],
            'food-engineering' => [
                'intro' => 'Food Engineering combines engineering principles with food science and safety. Admission is open for the Spring and Fall semesters.',
                'elig' => ['A minimum GPA of <strong>2.5</strong> in both SSC and HSC (Science group) is required.',
                    'A combined GPA of at least <strong>6.00</strong> is acceptable when either result is 2.00.',
                    'Applicants with a relevant Diploma may apply for credit assessment.'],
                'fees' => $fees(1700),
                'sch' => [$hscLadder, $diplomaLadder, $special],
                'contact' => ['name' => 'Md. Juwel Rana', 'role' => 'Admission Officer, NPIUB', 'phone' => '01703-444111'],
            ],
            'business-administration' => [
                'intro' => 'The Department of Business Administration offers the BBA and MBA programmes, preparing students for leadership in business and management. Admission is open for all three intakes.',
                'elig' => ['<strong>BBA:</strong> SSC and HSC (or equivalent) in any group, with a minimum GPA of 2.5 in each.',
                    '<strong>MBA:</strong> a recognised Bachelor’s degree in any discipline with a satisfactory result.',
                    'Credit transfer from another recognised university may be considered on evaluation.'],
                'fees' => $fees(1600),
                'sch' => [$hscLadder, $special],
                'contact' => ['name' => 'Md. Juwel Rana', 'role' => 'Admission Officer, NPIUB', 'phone' => '01703-444111'],
            ],
            'english' => [
                'intro' => 'The Department of English offers a four-year B.A. in English with a focus on literature, language and communication. Admission is open for the Spring and Fall semesters.',
                'elig' => ['SSC and HSC (or equivalent) in any group, with a minimum GPA of 2.5 in each.',
                    'A good command of English is expected; applicants may be interviewed.',
                    'Credit transfer from another recognised university may be considered on evaluation.'],
                'fees' => $fees(1400),
                'sch' => [$hscLadder, $special],
                'contact' => ['name' => 'Md. Juwel Rana', 'role' => 'Admission Officer, NPIUB', 'phone' => '01703-444111'],
            ],
        ];

        foreach ($data as $slug => $d) {
            $dept = Department::where('slug', $slug)->first();
            if (! $dept) {
                continue;
            }

            $update = [];
            if (blank(trim(strip_tags((string) $dept->admission_info)))) {
                $update['admission_info'] = '<p>'.$d['intro'].'</p>';
            }
            if (blank(trim(strip_tags((string) $dept->eligibility)))) {
                $update['eligibility'] = '<ul>'.collect($d['elig'])->map(fn ($e) => '<li>'.$e.'</li>')->implode('').'</ul>';
            }
            if (empty($dept->fee_items)) {
                $update['fee_items'] = $d['fees'];
            }
            if (empty($dept->scholarship_groups)) {
                $update['scholarship_groups'] = $d['sch'];
            }
            if (empty($dept->admission_contacts)) {
                $update['admission_contacts'] = [$d['contact']];
            }

            if (! empty($update)) {
                $dept->update($update);
            }
        }
    }

    private function seedNotices(): void
    {
        $items = [
            ['spring-2026-admission-notice', 'Admission open for the Spring 2026 semester — apply now', 'admission', true],
            ['final-exam-routine-published', 'Final examination routine published for all departments', 'exam', true],
            ['tuition-fee-payment-deadline', 'Reminder: tuition fee payment deadline for the current semester', 'general', false],
            ['scholarship-application-open', 'Merit and need-based scholarship applications now open', 'admission', false],
            ['library-extended-hours-notice', 'Central library extended hours during examination period', 'general', false],
            ['convocation-registration-notice', 'Registration open for the upcoming convocation ceremony', 'general', false],
        ];

        foreach ($items as $i => [$slug, $title, $cat, $important]) {
            Notice::updateOrCreate(
                ['slug' => $slug],
                ['title' => $title, 'category' => $cat, 'is_important' => $important,
                    'description' => '<p>Please see the attached document or contact the relevant office for full details.</p>',
                    'published_by' => 'Registrar', 'notice_date' => now()->subDays($i * 2), 'status' => 'published'],
            );
        }
    }

    private function seedGallery(): void
    {
        $album = GalleryAlbum::updateOrCreate(
            ['slug' => 'campus-life'],
            ['title' => 'Campus Life', 'description' => 'Moments from around the NPIUB campus — academics, events and community.',
                'location' => 'NPIUB Campus, Manikganj', 'priority' => 1, 'is_active' => true],
        );

        $captions = [
            'Convocation ceremony on the main campus',
            'Students between classes on the academic quad',
            'Inside the central library',
            'Hands-on work in the engineering laboratory',
            'The annual cultural festival',
            'A guest lecture in the seminar hall',
            'Sports day on the university field',
            'Graduates celebrating on campus',
        ];

        foreach ($captions as $i => $caption) {
            $image = GalleryImage::updateOrCreate(
                ['gallery_album_id' => $album->id, 'title' => $caption],
                ['description' => $caption, 'sort_order' => $i + 1],
            );
            $this->attach($image, 'gallery-'.($i + 1).'.jpg', 'image');
        }

        // A few department-tagged albums so the gallery's section filter is
        // demonstrable. Tagged only when the department exists.
        $deptAlbums = [
            ['cse', 'CSE Project Showcase', 'Final-year projects and lab work from Computer Science & Engineering.', [
                'Students presenting their capstone project', 'Inside the computing laboratory',
                'A robotics demonstration', 'The departmental programming contest',
            ]],
            ['business-administration', 'Business Studies Seminar', 'Seminars, case competitions and industry visits in Business Studies.', [
                'A guest lecture by an industry leader', 'Students in a case-study competition',
                'An industry visit', 'The business idea pitch day',
            ]],
            ['eee', 'EEE Lab & Fieldwork', 'Laboratory and field activities in Electrical & Electronic Engineering.', [
                'Circuit design in the electronics lab', 'Measurement and instrumentation practical',
                'A field visit to a power facility',
            ]],
        ];

        foreach ($deptAlbums as $p => [$deptSlug, $title, $desc, $caps]) {
            $dept = Department::where('slug', $deptSlug)->first();
            if (! $dept) {
                continue;
            }
            $da = GalleryAlbum::updateOrCreate(
                ['slug' => Str::slug($title)],
                ['title' => $title, 'description' => $desc, 'department_id' => $dept->id,
                    'location' => 'NPIUB Campus, Manikganj', 'priority' => 5 + $p, 'is_active' => true],
            );
            foreach ($caps as $i => $caption) {
                $img = GalleryImage::updateOrCreate(
                    ['gallery_album_id' => $da->id, 'title' => $caption],
                    ['description' => $caption, 'sort_order' => $i + 1],
                );
                $this->attach($img, 'gallery-'.(($i % 8) + 1).'.jpg', 'image');
            }
        }
    }
}
