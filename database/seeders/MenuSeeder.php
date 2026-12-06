<?php

namespace Database\Seeders;

use App\Models\Menu;
use App\Models\MenuItem;
use App\Models\Page;
use Illuminate\Database\Seeder;

/**
 * Seeds the navigation into editable records so the whole navbar (and the top
 * utility strip) can be managed from the admin panel. Idempotent and
 * non-destructive: a menu is only populated when it has no items yet, so an
 * admin's later edits and re-ordering are never overwritten.
 */
class MenuSeeder extends Seeder
{
    private const IEMS = 'https://npiub.pipilikasoft.com/';

    public function run(): void
    {
        $this->seedMenu('primary', 'Main navigation', $this->primaryTree());
        $this->seedMenu('topbar', 'Top utility strip', $this->topbarTree());
    }

    /**
     * @param  array<int, array<string, mixed>>  $tree
     */
    private function seedMenu(string $location, string $name, array $tree): void
    {
        $menu = Menu::firstOrCreate(['location' => $location], ['name' => $name]);

        // Populate only an empty menu, so hand-edited navigation is preserved.
        if ($menu->allItems()->exists()) {
            return;
        }

        $topSort = 0;
        foreach ($tree as $top) {
            /** @var MenuItem $parent */
            $parent = $menu->items()->create([
                'type' => $top['type'] ?? MenuItem::TYPE_LINK,
                'label' => $top['label'] ?? null,
                'url' => $top['url'] ?? null,
                'dynamic_source' => $top['dynamic_source'] ?? null,
                'target' => ($top['new_tab'] ?? false) ? '_blank' : null,
                'sort_order' => $topSort++,
                'is_active' => true,
            ]);

            $childSort = 0;
            foreach ($top['children'] ?? [] as $child) {
                $menu->allItems()->create([
                    'parent_id' => $parent->id,
                    'type' => $child['type'] ?? MenuItem::TYPE_LINK,
                    'label' => $child['label'] ?? null,
                    'url' => $child['url'] ?? null,
                    'dynamic_source' => $child['dynamic_source'] ?? null,
                    'target' => ($child['new_tab'] ?? false) ? '_blank' : null,
                    'sort_order' => $childSort++,
                    'is_active' => true,
                ]);
            }
        }
    }

    /** @return array<int, array<string, mixed>> */
    private function primaryTree(): array
    {
        return [
            ['label' => 'About', 'url' => '/about', 'children' => [
                ['type' => MenuItem::TYPE_PAGE_GROUP, 'label' => 'About pages', 'dynamic_source' => Page::GROUP_ABOUT],
                ['label' => 'Location', 'url' => '/contact#location'],
                ['label' => 'Contact Us', 'url' => '/contact'],
            ]],
            ['label' => 'Offices & Administration', 'url' => '/offices', 'children' => [
                ['type' => MenuItem::TYPE_PAGE_GROUP, 'label' => 'Office pages', 'dynamic_source' => Page::GROUP_OFFICES],
            ]],
            ['label' => 'Academic', 'url' => '/academics', 'children' => [
                ['label' => 'Deans of Faculty', 'url' => '/faculty/deans'],
                ['label' => 'Academic Information', 'url' => '/academic-information'],
                ['type' => MenuItem::TYPE_ACADEMIC, 'label' => 'Faculties & departments'],
                ['type' => MenuItem::TYPE_DIVIDER],
                ['label' => 'Academic Calendar', 'url' => '/academic-calendar'],
            ]],
            ['label' => 'Admission', 'url' => '/admissions', 'children' => [
                ['label' => 'Admission Information', 'url' => '/admissions'],
                ['type' => MenuItem::TYPE_PAGE_GROUP, 'label' => 'Admission pages', 'dynamic_source' => Page::GROUP_ADMISSIONS],
                ['label' => 'Admission Contact', 'url' => '/contact'],
            ]],
            ['label' => 'Faculty & Staff', 'url' => '/faculty', 'children' => [
                ['label' => 'Deans of Faculty', 'url' => '/faculty/deans'],
                ['label' => 'Faculty Members', 'url' => '/faculty'],
                ['label' => 'Officers & Administration', 'url' => '/administration'],
            ]],
            ['label' => 'Research', 'url' => '/research', 'children' => [
                ['type' => MenuItem::TYPE_PAGE_GROUP, 'label' => 'Research pages', 'dynamic_source' => Page::GROUP_RESEARCH],
                ['label' => 'Publications', 'url' => '/research'],
            ]],
            ['label' => 'Quick Links', 'url' => '/notices', 'children' => [
                ['label' => 'Notice', 'url' => '/notices'],
                ['label' => 'Career', 'url' => '/career'],
                ['label' => 'Student Portal', 'url' => self::IEMS, 'new_tab' => true],
                ['label' => 'Alumni', 'url' => '/alumni'],
                ['label' => 'Clubs', 'url' => '/clubs'],
                ['label' => 'News', 'url' => '/news'],
                ['label' => 'Events', 'url' => '/events'],
                ['label' => 'Galleries', 'url' => '/galleries'],
                // /admission-faqs, not /faqs. Both pages exist and both
                // answer, but only one of them has anything in it: /faqs
                // reads "Common questions and answers will appear here."
                // Sending the main navigation to an empty page is worse than
                // not offering the link. Point this at /faqs once it has
                // answers on it.
                ['label' => 'FAQs', 'url' => '/admission-faqs'],
                ['label' => 'Locations', 'url' => '/contact#location'],
            ]],
        ];
    }

    /** @return array<int, array<string, mixed>> */
    private function topbarTree(): array
    {
        return [
            ['label' => 'Academic Calendar', 'url' => '/academic-calendar'],
            ['label' => 'Careers', 'url' => '/career'],
            ['label' => 'Forms & Downloads', 'url' => '/downloads'],
            ['label' => 'i-EMS Portal', 'url' => self::IEMS, 'new_tab' => true],
            ['label' => 'Student Verification', 'url' => '/student-verification'],
        ];
    }
}
