<?php

namespace App\Filament\Resources\People;

use App\Filament\Concerns\HasPanelAccess;
use App\Filament\Resources\People\Schemas\PersonForm;
use App\Filament\Resources\People\Tables\PeopleTable;
use App\Models\Person;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

/**
 * Shared base for the four people resources (Faculty, Officers, Offices,
 * Board of Trustees). Each is a separate sidebar item scoped to one person
 * "type", so an editor manages each group on its own clean screen instead of
 * one mixed list.
 */
abstract class BasePersonResource extends Resource
{
    use HasPanelAccess;

    protected static ?string $model = Person::class;

    protected static ?string $recordTitleAttribute = 'name';

    protected static string|\UnitEnum|null $navigationGroup = 'People';

    protected static ?string $accessPermission = 'manage_content';

    /** The person type this resource manages. */
    abstract public static function personType(): string;

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('type', static::personType());
    }

    public static function form(Schema $schema): Schema
    {
        return PersonForm::for($schema, static::personType());
    }

    public static function table(Table $table): Table
    {
        return PeopleTable::for($table, static::personType());
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()
            ->withoutGlobalScopes([SoftDeletingScope::class]);
    }
}
