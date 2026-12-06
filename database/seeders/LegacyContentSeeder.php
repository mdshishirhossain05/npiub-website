<?php

namespace Database\Seeders;

use App\Models\Page;
use Illuminate\Database\Seeder;

/**
 * Loads the real institutional content transcribed from the previous NPIUB
 * website (which had it hardcoded in Blade) into the new editable Pages.
 * Idempotent — safe to re-run; content is fully editable in the admin panel.
 */
class LegacyContentSeeder extends Seeder
{
    public function run(): void
    {
        $this->upsert('vision-mission', 'Vision & Mission', $this->visionMission());
        $this->upsert('about', 'About NPIUB', $this->about());
        $this->upsert('board-of-trustees', 'Board of Trustees', $this->boardOfTrustees());
        $this->upsert('syndicate', 'Syndicate', $this->syndicate());
        $this->upsert('academic-council', 'Academic Council', $this->academicCouncil());
    }

    private function upsert(string $slug, string $title, string $content): void
    {
        Page::updateOrCreate(
            ['slug' => $slug],
            ['title' => $title, 'content' => $content, 'is_published' => true]
        );
    }

    private function visionMission(): string
    {
        return <<<'HTML'
        <p class="lead">Learn more about our commitment to excellence and the guiding principles that drive our institution.</p>
        <h2>Our Vision</h2>
        <p>To be a center of academic excellence and innovation in higher education—recognized nationally and globally for producing competent, ethical, and socially responsible graduates who will lead positive change in technology, industry, and society.</p>
        <h2>Our Mission</h2>
        <p>To foster an environment of excellence in teaching, research, and innovation that empowers students with knowledge, technical competence, and ethical values. NPI University of Bangladesh is committed to developing skilled graduates who can contribute effectively to national development and global advancement through critical thinking, creativity, and lifelong learning.</p>
        HTML;
    }

    private function about(): string
    {
        return <<<'HTML'
        <p>NPI University of Bangladesh (NPIUB) is a modern institution of higher education committed to quality teaching, research, and the development of skilled, ethical graduates. Founded in 2015, the university offers programs across engineering, business, and the arts, supported by experienced faculty and modern facilities.</p>
        <p>The university is governed by a distinguished Board of Trustees and guided by its Syndicate and Academic Council, ensuring academic integrity and institutional excellence.</p>
        HTML;
    }

    /**
     * The Board of Trustees roster — the single source of truth shared by the
     * Board of Trustees page and the People records (BoardOfTrusteeSeeder).
     *
     * @return array<int, array{0:string,1:string,2:string,3:string}> [role, name, phone, email]
     */
    public static function trustees(): array
    {
        return [
            ['Chairman (BOT)', 'Engr. Md. Shamsur Rahman', '', ''],
            ['Vice-Chairman (BOT)', 'Mahadev Kundu', '', ''],
            ['Vice-Chairman (BOT)', 'Md. Zakir Hossain', '', ''],
            ['Member Secretary (BOT)', 'Engr. Nirmal Chandra Sikder', '', ''],
            ['Member (BOT)', 'Freedom Fighter Engr. Md. Idris Ali', '', ''],
            ['Member (BOT)', 'FMA Salam', '', ''],
            ['Member (BOT)', 'Engr. Mohammod Faruque Hossain', '', ''],
            ['Member (BOT)', 'Engr. Md. Tariqul Islam', '', ''],
            ['Member (BOT)', 'Engr. Md. Mahbubul Alam', '', ''],
            ['Member (BOT)', 'Engr. Md. Asif Idris', '', ''],
            ['Member (BOT)', 'Engr. Argha Sikder Saurav', '', ''],
            ['Member (BOT)', 'Engr. Mohammad Arafat Idris', '', ''],
            ['Member (BOT)', 'A S M Shakib Rahman', '', ''],
            ['Member (BOT)', 'Engr. Md. Zahidul Islam', '', ''],
            ['Member (BOT)', 'Aurnob Kundu', '', ''],
            ['Member (BOT)', 'Afrin Haque Moni', '', ''],
            ['Member (BOT)', 'Engr. Nargish Pervin', '', ''],
            ['Member (BOT)', 'S M Kamruzzaman', '', ''],
        ];
    }

    private function boardOfTrustees(): string
    {
        $rows = '';
        foreach (self::trustees() as $i => [$role, $name, $phone, $email]) {
            $n = $i + 1;
            $rows .= "<tr><td>{$n}</td><td><strong>{$name}</strong></td><td>{$role}</td><td>{$phone}</td><td><a href=\"mailto:{$email}\">{$email}</a></td></tr>";
        }

        return '<p>The governance of NPI University of Bangladesh is entrusted to a distinguished panel of visionaries and thought leaders.</p>'
            .'<table><thead><tr><th>#</th><th>Name</th><th>Role</th><th>Phone</th><th>Email</th></tr></thead><tbody>'.$rows.'</tbody></table>';
    }

    private function syndicate(): string
    {
        $members = [
            ['সভাপতি', 'প্রফেসর ড. মোঃ ফরহাদ হোসেন', 'উপাচার্য, এনপিআইইউবি'],
            ['সদস্য', 'অধ্যাপক ড. মীর মাহফুজুল হক', 'ট্রেজারার, এনপিআইইউবি'],
            ['সদস্য', 'মোঃ মোশাররফ হোসেন', 'পরীক্ষা নিয়ন্ত্রক, উপাচার্য কর্তৃক মনোনীত, এনপিআইইউবি'],
            ['সদস্য', 'বীর মুক্তিযোদ্ধা প্রফেসর ড. ফরমুজুল হক', 'ডীন, ইঞ্জিনিয়ারিং অনুষদ, উপাচার্য কর্তৃক মনোনীত, এনপিআইইউবি'],
            ['সদস্য', 'সরকার কর্তৃক মনোনীত একজন সদস্য', 'সরকার মনোনীত সদস্য'],
            ['সদস্য', 'বীর মুক্তিযোদ্ধা মোঃ ইদ্রিস আলী', 'বোর্ড অব ট্রাস্টিজ কর্তৃক মনোনীত সদস্য, এনপিআইইউবি'],
            ['সদস্য', 'এফ. এম. এ. সালাম', 'বোর্ড অব ট্রাস্টিজ কর্তৃক মনোনীত সদস্য, এনপিআইইউবি'],
            ['সদস্য', 'ইঞ্জিঃ নির্মল চন্দ্র সিকদার', 'বোর্ড অব ট্রাস্টিজ কর্তৃক মনোনীত সদস্য, এনপিআইইউবি'],
            ['সদস্য', 'প্রফেসর ড. মোহাম্মদ আলমুজাদ্দিদ আলফেসানি', 'ইউজিসি কর্তৃক মনোনীত সদস্য'],
            ['সদস্য সচিব', 'মুহাম্মাদ আবদুল গফুর', 'রেজিস্ট্রার, এনপিআইইউবি'],
        ];

        return $this->bengaliMemberTable(
            'এনপিআইইউবির সিন্ডিকেট হলো বিশ্ববিদ্যালয়ের প্রশাসনিক ও নীতিনির্ধারণী সর্বোচ্চ নির্বাহী কমিটি।',
            'সিন্ডিকেটের সম্মানিত সদস্যবৃন্দ',
            $members
        );
    }

    /**
     * The intro and the heading only. The members are people filed under
     * Academic Council, entered in the panel, and the page prints them as
     * cards under this heading. The old site's twelve-row table was retired
     * on the owner's decision; it is in git history if it is ever needed.
     */
    private function academicCouncil(): string
    {
        return '<div class="font-bengali">'
            .'<p class="lead">এনপিআইইউবির একাডেমিক কাউন্সিল হলো বিশ্ববিদ্যালয়ের শিক্ষা, পাঠ্যক্রম, পরীক্ষা এবং একাডেমিক নীতিমালা প্রণয়ন ও অনুমোদনের সর্বোচ্চ একাডেমিক কর্তৃপক্ষ।</p>'
            .'<h2>সম্মানিত সদস্যবৃন্দ</h2>'
            .'</div>';
    }

    /**
     * @param  array<int, array{0:string,1:string,2:string}>  $members
     */
    private function bengaliMemberTable(string $intro, string $heading, array $members): string
    {
        $rows = '';
        foreach ($members as $i => [$role, $name, $detail]) {
            $n = $i + 1;
            $rows .= "<tr><td>{$n}</td><td>{$role}</td><td><strong>{$name}</strong></td><td>{$detail}</td></tr>";
        }

        return '<div class="font-bengali">'
            ."<p class=\"lead\">{$intro}</p>"
            ."<h2>{$heading}</h2>"
            .'<table><thead><tr><th>ক্রম</th><th>ভূমিকা</th><th>নাম</th><th>পদবি / পরিচিতি</th></tr></thead><tbody>'.$rows.'</tbody></table>'
            .'</div>';
    }
}
