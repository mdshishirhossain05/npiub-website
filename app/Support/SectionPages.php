<?php

namespace App\Support;

use App\Models\Page;
use Illuminate\Support\Facades\Cache;

/**
 * The heading, the line above it and the paragraph beneath it, for the pages
 * that list things — Notices, Alumni, Downloads, Research and the rest.
 *
 * Every one of those was written into its own Blade template:
 *
 *     <x-ui.page-hero title="Alumni" eyebrow="Our Graduates"
 *         intro="Meet the graduates carrying the NPIUB name into the world." />
 *
 * So the words were on the site with no field behind them anywhere in the
 * admin panel. Somebody looking for them found the page listed under Pages,
 * opened it, and saw an empty form — which is exactly the complaint that
 * started this.
 *
 * Each section now has a row in `pages`, seeded with the text that was in the
 * template, so the admin panel opens showing what the site is actually
 * displaying. The template keeps its own wording as a fallback: if the row is
 * missing, or a field in it is left blank, the page reads as it always did.
 */
class SectionPages
{
    /**
     * Slug => the wording the templates carried, which becomes the starting
     * content of each row.
     *
     * @var array<string, array{title: string, eyebrow: string, excerpt: string}>
     */
    public const SECTIONS = [
        'academics' => [
            'title' => 'Academics',
            'eyebrow' => 'Faculties & Departments',
            'excerpt' => 'The university teaches through its faculties and their departments. Every programme it offers is listed here, with the degree it leads to, its length and the credits it carries.',
        ],
        'admissions' => [
            'title' => 'Admissions',
            'eyebrow' => 'Join NPIUB',
            'excerpt' => 'Everything you need to apply — programmes, requirements, fees and the admissions team.',
        ],
        'faculty' => [
            'title' => 'Faculty Members',
            'eyebrow' => 'Our People',
            'excerpt' => 'Experienced educators and researchers dedicated to student success.',
        ],
        'faculty-deans' => [
            'title' => 'Deans of Faculty',
            'eyebrow' => 'Academic Leadership',
            'excerpt' => 'The academic leaders who guide each faculty at NPI University of Bangladesh.',
        ],
        'administration' => [
            'title' => 'Officers & Administration',
            'eyebrow' => 'Our People',
            'excerpt' => 'The administrative offices of the university and the officers who serve in them.',
        ],
        'notices' => [
            'title' => 'Notices',
            'eyebrow' => 'Notice Board',
            'excerpt' => 'Official announcements, examination schedules and circulars.',
        ],
        'news' => [
            'title' => 'News',
            'eyebrow' => 'Campus Life',
            'excerpt' => 'Reports and announcements from across the university.',
        ],
        'events' => [
            'title' => 'Events',
            'eyebrow' => "What's On",
            'excerpt' => 'Seminars, convocations, competitions and campus programmes.',
        ],
        'research' => [
            'title' => 'Research & Publications',
            'eyebrow' => 'Scholarship',
            'excerpt' => 'Papers, projects and scholarly work from the faculty and students of NPI University of Bangladesh.',
        ],
        'alumni' => [
            'title' => 'Alumni',
            'eyebrow' => 'Our Graduates',
            'excerpt' => 'Meet the graduates carrying the NPIUB name into the world.',
        ],
        'galleries' => [
            'title' => 'Gallery',
            'eyebrow' => 'Campus in Pictures',
            'excerpt' => 'Moments from campus life, events, and academic activities.',
        ],
        'downloads' => [
            'title' => 'Downloads',
            'eyebrow' => 'Documents & Forms',
            'excerpt' => 'Prospectus, application forms, results, and official documents.',
        ],
        'contact' => [
            'title' => 'Contact Us',
            'eyebrow' => 'Get in Touch',
            'excerpt' => 'Reach the university by phone, email or in person.',
        ],
    ];

    /**
     * Whether this slug names a section's heading row rather than a page.
     *
     * These rows live in the pages table because that is where an editor looks
     * for the words on a page, but they are not pages: they hold a title, an
     * eyebrow and a standfirst, and what fills the page beneath is a list drawn
     * by that section's own template. Twelve of the thirteen are shadowed by a
     * real route of the same address, so nobody ever reached the row itself.
     * The deans row is keyed "faculty-deans" while its page lives at
     * /faculty/deans, and that one address was serving an empty page — and the
     * sitemap was offering it to search engines.
     */
    public static function isHeading(string $slug): bool
    {
        return array_key_exists($slug, self::SECTIONS);
    }

    /**
     * The row behind a section, or null when there is none.
     *
     * Cached, and cleared whenever any page is saved — an editor who changes
     * the heading expects to see it changed.
     */
    public static function page(string $slug): ?Page
    {
        $rows = Cache::rememberForever('pages.sections', function (): array {
            return Page::query()
                ->whereIn('slug', array_keys(self::SECTIONS))
                ->get()
                ->keyBy('slug')
                ->all();
        });

        $page = $rows[$slug] ?? null;

        return $page instanceof Page ? $page : null;
    }

    /**
     * Whichever of these the editor has filled in, falling back to the wording
     * the template was written with.
     *
     * @return array{title: string, eyebrow: ?string, intro: ?string}
     */
    public static function heading(?string $slug, ?string $title, ?string $eyebrow, ?string $intro): array
    {
        $page = $slug ? self::page($slug) : null;

        return [
            'title' => self::pick($page?->title, $title) ?? '',
            'eyebrow' => self::pick($page?->eyebrow, $eyebrow),
            'intro' => self::pick($page?->excerpt, $intro),
        ];
    }

    /** The first of these that somebody actually wrote something in. */
    private static function pick(?string $stored, ?string $fallback): ?string
    {
        return filled($stored) ? $stored : (filled($fallback) ? $fallback : null);
    }
}
