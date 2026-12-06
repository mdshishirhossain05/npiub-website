<?php

namespace Database\Seeders;

use App\Models\Program;
use Illuminate\Database\Seeder;

/**
 * Fills professional default content for each programme (overview, career
 * prospects, admission requirements and a fees note) — but only where the
 * field is currently empty, so anything edited in admin is preserved.
 * Idempotent and non-destructive.
 */
class ProgramContentSeeder extends Seeder
{
    public function run(): void
    {
        $feesNote = '<p>Tuition is payable per semester. Merit-based and need-based scholarships, result waivers and support for freedom-fighter families are available. Contact the admissions office for the current fee schedule.</p>';

        $content = [
            'bachelor-of-science-in-computer-science-engineering' => [
                'overview' => '<p>The B.Sc. in Computer Science &amp; Engineering builds strong foundations in programming, algorithms, data structures, computer architecture, databases, networking, software engineering and artificial intelligence. Through modern laboratories, hands-on projects and an industry-aligned curriculum, students graduate ready to design and build reliable, scalable software and intelligent systems.</p>',
                'career_prospects' => '<p>Graduates work as Software Engineers, Web &amp; Mobile Developers, Data Scientists, Machine Learning Engineers, Cyber-security Analysts, Database Administrators and System Architects in local and multinational technology companies, or continue to postgraduate study and research.</p>',
                'admission_requirements' => '<p>SSC and HSC (or equivalent) with a science background including Mathematics. Selection is based on academic results and, where applicable, an admission assessment.</p>',
            ],
            'bachelor-of-science-in-electrical-electronic-engineering' => [
                'overview' => '<p>The B.Sc. in Electrical &amp; Electronic Engineering covers circuits, electronics, power systems, control, signals, communications and embedded systems. A blend of rigorous theory and well-equipped laboratories prepares students to design and maintain the electrical and electronic systems that power modern industry.</p>',
                'career_prospects' => '<p>Graduates pursue careers as Electrical Engineers, Power &amp; Energy Engineers, Electronics &amp; Embedded Systems Engineers, Telecommunication Engineers and Automation Engineers in power utilities, manufacturing, telecoms and the electronics industry.</p>',
                'admission_requirements' => '<p>SSC and HSC (or equivalent) with a science background including Mathematics and Physics. Selection is based on academic results and, where applicable, an admission assessment.</p>',
            ],
            'bachelor-of-science-in-food-engineering' => [
                'overview' => '<p>The B.Sc. in Food Engineering combines engineering principles with food science — covering food processing, preservation, safety, quality control and packaging. Students learn to apply engineering to the safe, efficient production of food, supported by practical laboratory work.</p>',
                'career_prospects' => '<p>Graduates work as Food Engineers, Quality Assurance &amp; Food Safety Officers, Production &amp; Process Engineers and R&amp;D specialists in food and beverage manufacturing, regulatory bodies and research organisations.</p>',
                'admission_requirements' => '<p>SSC and HSC (or equivalent) with a science background including Chemistry and Biology or Mathematics. Selection is based on academic results and, where applicable, an admission assessment.</p>',
            ],
            'bachelor-of-arts-in-english' => [
                'overview' => '<p>The B.A. in English develops advanced skills in language, literature and linguistics, alongside critical thinking, research and communication. Students engage with literary traditions and applied language study that prepare them for careers where clear, persuasive communication matters.</p>',
                'career_prospects' => '<p>Graduates pursue careers in teaching, journalism and media, content writing, translation, corporate communication, public relations and the civil service, or continue to postgraduate study.</p>',
                'admission_requirements' => '<p>SSC and HSC (or equivalent) from any group. Selection is based on academic results and, where applicable, an admission assessment.</p>',
            ],
            'bachelor-of-business-administration-bba' => [
                'overview' => '<p>The BBA offers a broad grounding in management, marketing, finance, accounting, human resources and entrepreneurship. Case studies, presentations and real-world projects build the analytical and leadership skills employers value, preparing graduates to manage and grow modern organisations.</p>',
                'career_prospects' => '<p>Graduates begin careers in marketing, finance, banking, human resources, supply chain and general management, join the family business, launch start-ups, or continue to an MBA.</p>',
                'admission_requirements' => '<p>SSC and HSC (or equivalent) from any group. Selection is based on academic results and, where applicable, an admission assessment.</p>',
            ],
            'master-of-business-administration-mba' => [
                'overview' => '<p>The MBA is an advanced management programme for graduates and working professionals, deepening expertise in strategy, marketing, finance, operations and leadership. Its practical, decision-focused approach prepares students for senior management and entrepreneurial roles.</p>',
                'career_prospects' => '<p>Graduates advance into managerial and leadership positions across industries — in marketing, finance, operations, consulting and general management — or strengthen and scale their own ventures.</p>',
                'admission_requirements' => '<p>A bachelor&rsquo;s degree from a recognised university. Selection is based on academic results and, where applicable, an interview or admission assessment.</p>',
            ],
        ];

        foreach ($content as $slug => $fields) {
            $program = Program::where('slug', $slug)->first();

            if (! $program) {
                continue;
            }

            $update = [];
            foreach ($fields as $key => $value) {
                if (blank($program->{$key})) {
                    $update[$key] = $value;
                }
            }
            if (blank($program->fees)) {
                $update['fees'] = $feesNote;
            }

            if (! empty($update)) {
                $program->update($update);
            }
        }
    }
}
