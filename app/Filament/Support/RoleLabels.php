<?php

namespace App\Filament\Support;

use App\Support\RoleHierarchy;
use Illuminate\Support\Str;

/**
 * Human wording for the permission roles.
 *
 * The roles are stored with technical names (super_admin, department_admin).
 * Showing those raw in the panel makes the software look unfinished to a
 * non-technical administrator, so every place that lists a role — the user
 * form, the table badge, the filter and the ladder shown above the user list —
 * reads them through here.
 *
 * The wording is chosen so the ladder can be read without a manual: "Editor"
 * and "Department editor" are visibly the same job, which is what they are —
 * one of them simply fenced to a single department. Calling the second one an
 * "administrator", as it once was, made it look like the senior of the two.
 */
class RoleLabels
{
    /** The owner is a flag on the account rather than a role, but it heads the ladder. */
    public const OWNER_LABEL = 'Owner';

    public const OWNER_DESCRIPTION = 'The person the site belongs to. Cannot be deleted or deactivated by anyone, and is the only one who may appoint a chief administrator or hand the site over.';

    /** @var array<string, string> */
    public const LABELS = [
        'super_admin' => 'Chief Administrator',
        'admin' => 'Administrator',
        'editor' => 'Editor',
        'department_admin' => 'Department editor',
    ];

    /** @var array<string, string> */
    public const DESCRIPTIONS = [
        'super_admin' => 'Everything on the site, plus the record of who changed what.',
        'admin' => 'All content and the site settings — navigation, sliders, the home page.',
        'editor' => 'Writes and publishes content across the whole site, and reads what visitors send in.',
        'department_admin' => 'One department only — its page, programmes, faculty, staff, notices, albums and alumni. Nothing university-wide.',
    ];

    public static function label(?string $name): string
    {
        if (blank($name)) {
            return '';
        }

        return self::LABELS[$name] ?? Str::of($name)->replace('_', ' ')->ucfirst()->toString();
    }

    public static function description(?string $name): string
    {
        return self::DESCRIPTIONS[$name] ?? '';
    }

    /**
     * The ladder, top first, as it is shown above the user list: what each tier
     * may do, and who it may appoint. The "appoints" line is derived from the
     * ranks themselves rather than written out by hand, so the explanation can
     * never drift away from the rule the server actually enforces.
     *
     * @return array<int, array{name: ?string, label: string, description: string, appoints: string}>
     */
    public static function ladder(): array
    {
        $rows = [[
            'name' => null,
            'label' => self::OWNER_LABEL,
            'description' => self::OWNER_DESCRIPTION,
            'appoints' => self::appointsLine(RoleHierarchy::OWNER),
        ]];

        $roles = collect(RoleHierarchy::RANKS)->sortDesc();

        foreach ($roles as $name => $rank) {
            $rows[] = [
                'name' => $name,
                'label' => self::label($name),
                'description' => self::description($name),
                'appoints' => self::appointsLine($rank),
            ];
        }

        return $rows;
    }

    /** Who someone of this rank may appoint, in plain words. */
    protected static function appointsLine(int $rank): string
    {
        $labels = collect(RoleHierarchy::grantableBelow($rank))
            ->map(fn (string $name) => self::label($name))
            ->unique()
            ->values();

        return $labels->isEmpty() ? 'Nobody' : $labels->join(', ', ' and ');
    }

    /** A one-line summary of what each role may do, for form help text. */
    public static function summary(): string
    {
        return collect(self::LABELS)
            ->map(fn (string $label, string $name) => $label.' — '.self::description($name))
            ->implode(' ');
    }
}
