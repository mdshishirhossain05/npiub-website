<?php

namespace App\Filament\Concerns;

use Illuminate\Database\Eloquent\Builder;

/**
 * Fences a resource to the signed-in person's own department.
 *
 * A department editor sees their department's records and nothing else — in
 * the list, in the global search, and when a record's address is typed
 * straight into the browser, because every one of those goes through the query
 * this trait narrows. Hiding rows in the interface alone would not be worth
 * much; this removes them from reach.
 *
 * Applying the trait is also what makes a screen visible to a department
 * editor at all (see HasPanelAccess). Screens are hidden from them by default,
 * so a resource added later cannot be exposed to them by forgetting something
 * — it has to be scoped on purpose.
 */
trait ScopedToDepartment
{
    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();
        $user = auth()->user();

        if ($user?->isDepartmentEditor()) {
            $query->where(
                $query->getModel()->getTable().'.'.static::departmentColumn(),
                $user->department_id,
            );
        }

        return $query;
    }

    /**
     * The column holding the department. Departments themselves are matched on
     * their own key, so a department editor reaches exactly one row.
     */
    protected static function departmentColumn(): string
    {
        return 'department_id';
    }
}
