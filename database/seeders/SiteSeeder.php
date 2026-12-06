<?php

namespace Database\Seeders;

use App\Models\Page;
use App\Models\SiteSetting;
use App\Support\GovernanceCopy;
use Illuminate\Database\Seeder;

/**
 * Seeds baseline, editable site content: contact settings and the standard
 * static pages. Safe for production — these are real records staff edit in
 * the admin panel (created only if missing).
 */
class SiteSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            ['general', 'site_name', 'NPI University of Bangladesh', 'string'],
            ['contact', 'address', '495 East Basta, Singair, Manikganj, Dhaka, Bangladesh', 'string'],
            ['contact', 'phone', '01969-992015', 'string'],
            ['contact', 'email', 'info@npiub.edu.bd', 'string'],
            // Homepage "Welcome" section text — edited from the Homepage Text page.
            ['home', 'welcome_eyebrow', 'Welcome to NPIUB', 'string'],
            ['home', 'welcome_lead', 'A modern private university near Dhaka, dedicated to knowledge, character and national contribution.', 'text'],
            ['home', 'welcome_body_1', 'Founded in 2015 in Manikganj, NPI University of Bangladesh brings together rigorous academics, experienced faculty and modern facilities to prepare graduates who lead and serve — across faculties of engineering, business and the arts.', 'text'],
            ['home', 'welcome_body_2', 'Governed by a distinguished Board of Trustees and guided by its Syndicate and Academic Council, NPIUB is committed to academic integrity, innovation and enduring values.', 'text'],
        ] as [$group, $key, $value, $type]) {
            SiteSetting::firstOrCreate(['group' => $group, 'key' => $key], ['value' => $value, 'type' => $type]);
        }

        $pages = [
            'about' => ['About NPIUB', '<p>NPI University of Bangladesh is a modern institution dedicated to quality higher education, research, and skilled graduates. Edit this page from the admin panel.</p>'],
            'vision-mission' => ['Vision & Mission', '<h2>Our Vision</h2><p>To be a leading centre of learning and innovation.</p><h2>Our Mission</h2><p>To deliver quality education and produce ethical, skilled graduates.</p>'],
            // What each body is, rather than a promise that its members will
            // appear one day. The promise shipped on all three, and on the
            // Board of Trustees it printed directly above the seventeen
            // members the page was already listing.
            'board-of-trustees' => ['Board of Trustees', GovernanceCopy::PAGES['board-of-trustees']['now']],
            'syndicate' => ['Syndicate', GovernanceCopy::PAGES['syndicate']['now']],
            'academic-council' => ['Academic Council', GovernanceCopy::PAGES['academic-council']['now']],
            'faqs' => ['Frequently Asked Questions', '<p>Common questions and answers will appear here.</p>'],
            'privacy' => ['Privacy Policy', '<p>Our privacy policy will be published here.</p>'],
            'terms' => ['Terms of Use', '<p>Our terms of use will be published here.</p>'],
        ];

        foreach ($pages as $slug => [$title, $content]) {
            Page::firstOrCreate(['slug' => $slug], [
                'title' => $title,
                'content' => $content,
                'is_published' => true,
            ]);
        }
    }
}
