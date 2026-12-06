<?php

namespace App\Filament\Pages;

use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

/**
 * A plain-language directory that answers one question for a non-technical
 * editor: "I want to change this page on the website — where do I do it?"
 * Every row links straight to the right admin screen. Purely informational.
 */
class ContentGuide extends Page
{
    protected string $view = 'filament.pages.content-guide';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMap;

    protected static ?string $navigationLabel = 'Content Guide';

    protected static ?string $title = 'Content Guide — where to edit each page';

    protected static ?int $navigationSort = -100;

    public static function canAccess(): bool
    {
        $user = auth()->user();

        // A department editor reaches only a handful of screens, and this guide
        // is a map of the whole site — most of its links would refuse them.
        // Their own scope is explained on their account page instead.
        return (bool) $user && ! $user->isDepartmentEditor();
    }

    /**
     * The handful of conventions that repeat on every screen. Explaining them
     * once here saves an editor from discovering each one by accident.
     *
     * @return array<int, array{title: string, note: string}>
     */
    public function conventions(): array
    {
        return [
            ['title' => 'Reorder', 'note' => 'Where the order matters, the list has a “Reorder” button. Turn it on, then drag the rows into the order visitors will see.'],
            ['title' => 'Published', 'note' => 'The Published toggle decides whether something appears on the website. Turn it off to hide an item without deleting it.'],
            ['title' => 'View', 'note' => 'The View link on a row opens that item on the live website in a new tab, so you can check your change.'],
            ['title' => 'Search', 'note' => 'The search box at the top searches across the whole panel — news, people, programmes, pages and more.'],
            ['title' => 'Filters', 'note' => 'The funnel icon above each list narrows it down, for example by department, category or published state.'],
            ['title' => 'Images', 'note' => 'Each image field says the shape and size that works best. Leave one blank and the university crest is shown instead.'],
            ['title' => 'Your own account', 'note' => 'Click your name in the top-right corner to change your password. If you forget it, use “Forgot password” on the sign-in page.'],
        ];
    }

    /**
     * @return array<int, array{title: string, intro?: string, items: array<int, array{page: string, note: string, admin: string, view?: string}>}>
     */
    public function guide(): array
    {
        $a = fn (string $slug) => url('/admin/'.$slug);

        return [
            [
                'title' => 'Home page',
                'items' => [
                    ['page' => 'Welcome text & alumni count', 'note' => 'The intro wording near the top and how many alumni to show.', 'admin' => $a('homepage-settings')],
                    ['page' => 'Hero slider', 'note' => 'The large rotating images at the very top.', 'admin' => $a('sliders')],
                    ['page' => 'Statistics', 'note' => 'The numbers strip (students, faculty, etc.).', 'admin' => $a('stats')],
                    ['page' => 'Highlights', 'note' => 'The "why choose us" feature cards.', 'admin' => $a('features')],
                ],
            ],
            [
                'title' => 'Admission',
                'items' => [
                    ['page' => 'Admissions page text', 'note' => 'Intro sentence, the "how to apply" steps and required-documents list.', 'admin' => $a('admissions-settings'), 'view' => url('/admissions')],
                    ['page' => 'Undergraduate / Graduate / FAQs / Brochure pages', 'note' => 'Their overview and requirements text.', 'admin' => $a('pages'), 'view' => url('/admission-undergraduate')],
                    ['page' => 'Tuition Fees & Financial Aid', 'note' => 'The fee tables and scholarship tables come from each department — edit them in Departments → Admission. The intro wording is a page in Pages.', 'admin' => $a('departments'), 'view' => url('/tuition-fees')],
                    ['page' => 'Inquiry form submissions', 'note' => 'Messages sent from the "Request Information" form.', 'admin' => $a('admission-inquiries')],
                ],
            ],
            [
                'title' => 'Academic',
                'items' => [
                    ['page' => 'Faculties (schools)', 'note' => 'The three faculties and their deans.', 'admin' => $a('faculties')],
                    ['page' => 'Departments', 'note' => 'Each department page — overview, facilities, and its admission fees, eligibility and scholarships.', 'admin' => $a('departments'), 'view' => url('/academics')],
                    ['page' => 'Programmes (degrees)', 'note' => 'The BBA, B.Sc., MBA, etc. degrees.', 'admin' => $a('programs')],
                    ['page' => 'Academic Calendar', 'note' => 'Semester terms and their dates.', 'admin' => $a('academic-terms'), 'view' => url('/academic-calendar')],
                    ['page' => 'Academic Information page', 'note' => 'The academic overview text.', 'admin' => $a('pages'), 'view' => url('/academic-information')],
                ],
            ],
            [
                'title' => 'About & Offices',
                'items' => [
                    ['page' => 'About pages (About, Mission, Chairman’s message, etc.)', 'note' => 'All About-menu pages.', 'admin' => $a('pages'), 'view' => url('/about')],
                    ['page' => 'Board of Trustees', 'note' => 'The trustee members.', 'admin' => $a('trustees')],
                    ['page' => 'Office pages & their staff', 'note' => 'Registrar, Controller of Exams, etc.', 'admin' => $a('pages'), 'view' => url('/offices')],
                ],
            ],
            [
                'title' => 'Faculty & Staff',
                'items' => [
                    ['page' => 'Faculty members', 'note' => 'Teachers and their profiles.', 'admin' => $a('faculty'), 'view' => url('/faculty')],
                    ['page' => 'Officers & staff', 'note' => 'Non-teaching officers and staff.', 'admin' => $a('officers')],
                ],
            ],
            [
                'title' => 'Research',
                'items' => [
                    ['page' => 'Research & publications', 'note' => 'Research items and papers.', 'admin' => $a('research'), 'view' => url('/research')],
                ],
            ],
            [
                'title' => 'News & updates',
                'items' => [
                    ['page' => 'Notices', 'note' => 'Official notices.', 'admin' => $a('notices'), 'view' => url('/notices')],
                    ['page' => 'News', 'note' => 'News articles.', 'admin' => $a('news'), 'view' => url('/news')],
                    ['page' => 'Events', 'note' => 'Upcoming and past events.', 'admin' => $a('events'), 'view' => url('/events')],
                    ['page' => 'Gallery', 'note' => 'Photo albums.', 'admin' => $a('gallery-albums'), 'view' => url('/galleries')],
                    ['page' => 'Alumni', 'note' => 'Alumni profiles.', 'admin' => $a('alumni'), 'view' => url('/alumni')],
                    ['page' => 'Forms & downloads', 'note' => 'Downloadable files and forms.', 'admin' => $a('downloads'), 'view' => url('/downloads')],
                ],
            ],
            [
                'title' => 'Messages & users',
                'items' => [
                    ['page' => 'Contact & site info', 'note' => 'Phone, email, office hours, address and the location map — used on the Contact page, footer and Admissions Office card.', 'admin' => $a('contact-settings'), 'view' => url('/contact')],
                    ['page' => 'Contact messages', 'note' => 'Messages from the Contact form.', 'admin' => $a('contact-messages')],
                    ['page' => 'Admin users', 'note' => 'Who can sign in to this panel. New people are emailed a link to set their own password — you never type one for them.', 'admin' => $a('users')],
                    ['page' => 'Activity', 'note' => 'Who changed what, and when. Kept for 90 days. Chief administrators only.', 'admin' => $a('activities')],
                ],
            ],
        ];
    }
}
