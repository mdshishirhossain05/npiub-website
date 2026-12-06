<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * A curated list of icons with friendly, non-technical names, so an editor can
 * pick an icon visually from a dropdown instead of typing a technical name.
 * The keys are Heroicon (outline) names; the labels are plain English.
 */
class IconChoices
{
    /** @var array<string, string> heroicon name => friendly label */
    public const MAP = [
        'academic-cap' => 'Graduation Cap',
        'user-group' => 'People / Group',
        'users' => 'Users',
        'building-library' => 'Institution',
        'building-office' => 'Office Building',
        'book-open' => 'Book',
        'newspaper' => 'News / Journal',
        'trophy' => 'Trophy / Award',
        'star' => 'Star',
        'sparkles' => 'Sparkles',
        'flag' => 'Flag',
        'globe-alt' => 'Globe / World',
        'beaker' => 'Research / Lab',
        'light-bulb' => 'Idea',
        'briefcase' => 'Briefcase / Career',
        'chart-bar' => 'Chart',
        'calendar-days' => 'Calendar',
        'clock' => 'Clock',
        'heart' => 'Heart',
        'shield-check' => 'Shield / Quality',
        'computer-desktop' => 'Computer',
        'document-text' => 'Document',
        'map-pin' => 'Location',
        'phone' => 'Phone',
        'envelope' => 'Email',
        'check-badge' => 'Verified Badge',

        // The icons the site had already chosen for its own pages, which this
        // list did not offer. A Select refuses a value that is not among its
        // options, so thirty of the university's sixty-three pages could not be
        // saved at all: change a title, press Save, and the panel objects to a
        // field the editor never touched. They are offered now.
        'user-circle' => 'Person',
        'identification' => 'ID Card',
        'chat-bubble-left-right' => 'Message',
        'banknotes' => 'Money / Fees',
        'calculator' => 'Accounts / Calculator',
        'document-check' => 'Certificate',
        'document-arrow-down' => 'Download',
        'clipboard-document-list' => 'Checklist',
        'inbox-arrow-down' => 'Inbox / Apply',
        'arrows-right-left' => 'Transfer / Exchange',
        'question-mark-circle' => 'Question / FAQ',
        'gift' => 'Gift / Scholarship',
    ];

    /**
     * The name this icon was stored under before, and what it is called now.
     *
     * Two vocabularies were in use. The seeder wrote Filament's enum spelling,
     * "OutlinedAcademicCap", while the picker offers Heroicon's own,
     * "academic-cap" — so every page the seeder gave an icon held a value the
     * picker would not accept, and could not be saved from the panel.
     *
     * Mechanical: drop "Outlined", then split the capitals.
     */
    public static function fromLegacy(?string $icon): ?string
    {
        if ($icon === null || $icon === '') {
            return null;
        }

        if (in_array($icon, self::names(), true)) {
            return $icon;
        }

        if (! str_starts_with($icon, 'Outlined')) {
            return null;
        }

        $kebab = Str::kebab(Str::after($icon, 'Outlined'));

        return in_array($kebab, self::names(), true) ? $kebab : null;
    }

    /** @return array<int, string> Valid heroicon names. */
    public static function names(): array
    {
        return array_keys(self::MAP);
    }

    /**
     * Options for a Filament Select with allowHtml(): each label renders the
     * actual icon next to its friendly name.
     *
     * Sized with inline styles rather than utility classes. This markup is
     * built in a PHP string, so Tailwind never sees it when it decides which
     * classes to compile — "w-5 h-5" went in and nothing came out the other
     * end. A heroicon carries no width or height of its own, so the icons then
     * took whatever size the dropdown happened to give them, and no two rows
     * matched. Inline styles cannot be compiled away.
     *
     * @return array<string, string>
     */
    public static function options(): array
    {
        $options = [];

        foreach (self::MAP as $name => $label) {
            $svg = svg('heroicon-o-'.$name, '', [
                // flex:none keeps the icon square when a long label pushes at it.
                'style' => 'width:1.25rem;height:1.25rem;flex:none;',
                'aria-hidden' => 'true',
            ])->toHtml();

            $options[$name] = '<span style="display:inline-flex;align-items:center;gap:.5rem;'
                .'font-size:.875rem;line-height:1.25rem;">'
                .$svg
                .'<span>'.e($label).'</span></span>';
        }

        return $options;
    }
}
