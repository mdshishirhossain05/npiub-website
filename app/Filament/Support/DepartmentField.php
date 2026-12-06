<?php

namespace App\Filament\Support;

use Filament\Forms\Components\Select;

/**
 * The department picker, defined once.
 *
 * For most people it is an ordinary choice. For a department editor it is
 * fixed to their own department and cannot be changed — otherwise they could
 * file something under another department, where they would then be unable to
 * see or correct it.
 *
 * The lock here is only the visible half. The value is forced again when the
 * record is saved (see AppServiceProvider), so it holds regardless of what a
 * request claims.
 */
class DepartmentField
{
    public static function make(string $name = 'department_id'): Select
    {
        return Select::make($name)
            ->label('Department')
            ->relationship('department', 'name')
            ->searchable()
            ->preload()
            ->default(fn () => auth()->user()?->isDepartmentEditor() ? auth()->user()->department_id : null)
            ->disabled(fn () => (bool) auth()->user()?->isDepartmentEditor())
            // A disabled field is normally dropped on save; keep it so the
            // department is still written when a department editor adds a record.
            ->dehydrated(true)
            ->helperText(fn () => auth()->user()?->isDepartmentEditor()
                ? 'Fixed to your own department.'
                : null);
    }
}
