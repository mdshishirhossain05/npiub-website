<?php

namespace App\Filament\Concerns;

/**
 * Gates an entire Filament resource behind a single Spatie permission.
 * super_admin bypasses all checks via the Gate::before rule in
 * AppServiceProvider, so this only constrains the tiers below it.
 *
 * Department editors are handled separately and strictly: they reach only
 * screens that have been deliberately fenced to a department with the
 * ScopedToDepartment trait. Denying by default means a resource added later is
 * invisible to them until someone decides what "their department" means on it,
 * rather than being exposed by an oversight.
 */
trait HasPanelAccess
{
    public static function canAccess(): bool
    {
        $user = auth()->user();

        if (! $user?->can(static::$accessPermission ?? 'manage_content')) {
            return false;
        }

        if ($user->isDepartmentEditor()) {
            return static::isScopedToDepartment()
                // With no department on their account there is nothing to show
                // them, so the screen stays hidden rather than sitting empty.
                && filled($user->department_id);
        }

        return true;
    }

    protected static function isScopedToDepartment(): bool
    {
        return in_array(
            ScopedToDepartment::class,
            class_uses_recursive(static::class),
            true,
        );
    }
}
