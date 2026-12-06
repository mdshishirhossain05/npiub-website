<?php

namespace App\Filament\Resources\Departments;

use App\Filament\Concerns\HasPanelAccess;
use App\Filament\Concerns\ScopedToDepartment;
use App\Filament\Resources\Departments\Pages\CreateDepartment;
use App\Filament\Resources\Departments\Pages\EditDepartment;
use App\Filament\Resources\Departments\Pages\ListDepartments;
use App\Filament\Resources\Departments\Schemas\DepartmentForm;
use App\Filament\Resources\Departments\Tables\DepartmentsTable;
use App\Models\Department;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class DepartmentResource extends Resource
{
    use HasPanelAccess;
    use ScopedToDepartment;

    /** A department editor reaches exactly one row: their own department. */
    protected static function departmentColumn(): string
    {
        return 'id';
    }

    /**
     * They may keep their own department's page up to date, but the list of
     * departments is the shape of the university — adding to it or removing
     * from it belongs a tier up.
     */
    public static function canCreate(): bool
    {
        return parent::canCreate() && ! auth()->user()?->isDepartmentEditor();
    }

    public static function canDelete(Model $record): bool
    {
        return parent::canDelete($record) && ! auth()->user()?->isDepartmentEditor();
    }

    public static function canDeleteAny(): bool
    {
        return parent::canDeleteAny() && ! auth()->user()?->isDepartmentEditor();
    }

    protected static ?string $model = Department::class;

    protected static ?string $recordTitleAttribute = 'name';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice2;

    protected static ?string $navigationLabel = 'Departments';

    protected static string|\UnitEnum|null $navigationGroup = 'Academics';

    protected static ?int $navigationSort = 2;

    protected static ?string $accessPermission = 'manage_content';

    public static function form(Schema $schema): Schema
    {
        return DepartmentForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return DepartmentsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListDepartments::route('/'),
            'create' => CreateDepartment::route('/create'),
            'edit' => EditDepartment::route('/{record}/edit'),
        ];
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
    }

    /** @return array<string> */
    public static function getGloballySearchableAttributes(): array
    {
        return ['name', 'short_name'];
    }

    /** @return array<string, string|null> */
    public static function getGlobalSearchResultDetails(Model $record): array
    {
        /** @var Department $record */
        return array_filter(['Faculty' => $record->faculty?->name]);
    }
}
