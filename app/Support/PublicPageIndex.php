<?php

namespace App\Support;

use App\Models\Alumnus;
use App\Models\Department;
use App\Models\Event;
use App\Models\Faculty;
use App\Models\GalleryAlbum;
use App\Models\News;
use App\Models\Notice;
use App\Models\Page;
use App\Models\Person;
use App\Models\Program;
use App\Models\Research;
use Illuminate\Support\Carbon;

class PublicPageIndex
{
    /** @return list<array{loc: string, title: string, group: string, lastmod: ?string, freq: string, priority: string}> */
    public static function entries(): array
    {
        $entries = [];
        $add = function (string $url, string $title, string $group, $updatedAt, string $freq, string $priority) use (&$entries): void {
            $entries[$url] = [
                'loc' => $url,
                'title' => $title,
                'group' => $group,
                'lastmod' => $updatedAt ? Carbon::parse($updatedAt)->toAtomString() : null,
                'freq' => $freq,
                'priority' => $priority,
            ];
        };

        $sections = [
            '/' => 'Home',
            '/academics' => 'Academic programmes',
            '/faculty/deans' => 'Deans of faculty',
            '/administration' => 'Officers and administration',
            '/academic-calendar' => 'Academic calendar',
            '/admissions' => 'Admissions',
            '/faculty' => 'Faculty members',
            '/notices' => 'Notices',
            '/news' => 'News',
            '/events' => 'Events',
            '/research' => 'Research',
            '/alumni' => 'Alumni',
            '/galleries' => 'Photo galleries',
            '/downloads' => 'Forms and downloads',
            '/contact' => 'Contact',
            '/navigation/directory' => 'Site directory',
            '/navigation/pages' => 'All public pages',
            '/tuition-fees' => 'Tuition and fees',
            '/financial-aid' => 'Financial aid',
            '/admission-undergraduate' => 'Undergraduate requirements',
            '/admission-graduate' => 'Graduate requirements',
        ];
        foreach ($sections as $path => $title) {
            $add(url($path), $title, 'University services', null, $path === '/' ? 'daily' : 'weekly', $path === '/' ? '1.0' : '0.7');
        }

        Page::published()->get(['title', 'slug', 'updated_at'])
            ->reject(fn ($page) => SectionPages::isHeading((string) $page->slug))
            ->each(fn ($page) => $add(url('/'.$page->slug), $page->title, 'University information', $page->updated_at, 'monthly', '0.5'));

        Faculty::where('is_active', true)->get(['slug', 'name', 'updated_at'])
            ->each(fn ($item) => $add(url('/academics/'.$item->slug), $item->name, 'Faculties', $item->updated_at, 'monthly', '0.7'));
        Department::where('is_active', true)->get(['slug', 'name', 'updated_at'])
            ->each(fn ($item) => $add(url('/departments/'.$item->slug), $item->name, 'Departments', $item->updated_at, 'monthly', '0.8'));
        Program::where('is_active', true)->get(['slug', 'name', 'updated_at'])
            ->each(fn ($item) => $add(url('/programmes/'.$item->slug), $item->name, 'Programmes', $item->updated_at, 'monthly', '0.8'));
        Alumnus::where('is_active', true)->get(['slug', 'name', 'updated_at'])
            ->each(fn ($item) => $add(url('/alumni/'.$item->slug), $item->name, 'Alumni', $item->updated_at, 'monthly', '0.5'));
        Notice::where('status', 'published')->get(['slug', 'title', 'updated_at'])
            ->each(fn ($item) => $add(url('/notices/'.$item->slug), $item->title, 'Notices', $item->updated_at, 'weekly', '0.6'));
        News::where('status', 'published')->get(['slug', 'title', 'updated_at'])
            ->each(fn ($item) => $add(url('/news/'.$item->slug), $item->title, 'News', $item->updated_at, 'weekly', '0.6'));
        Event::where('status', 'published')->get(['slug', 'title', 'updated_at'])
            ->each(fn ($item) => $add(url('/events/'.$item->slug), $item->title, 'Events', $item->updated_at, 'weekly', '0.5'));
        Research::where('status', 'published')->get(['slug', 'title', 'updated_at'])
            ->each(fn ($item) => $add(url('/research/'.$item->slug), $item->title, 'Research', $item->updated_at, 'monthly', '0.5'));
        GalleryAlbum::where('is_active', true)->get(['slug', 'title', 'updated_at'])
            ->each(fn ($item) => $add(url('/galleries/'.$item->slug), $item->title, 'Photo albums', $item->updated_at, 'monthly', '0.4'));
        Person::where('is_active', true)->with('samePerson')->get()->each(function (Person $person) use ($add): void {
            $canonical = $person->canonical();
            if ($canonical->is_active) {
                $add($person->profileUrl(), $canonical->name, 'People', $canonical->updated_at, 'monthly', '0.5');
            }
        });

        return array_values($entries);
    }
}
