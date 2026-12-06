<?php

namespace App\Filament\Resources\Alumni;

use App\Filament\Concerns\HasPanelAccess;
use App\Filament\Concerns\ScopedToDepartment;
use App\Filament\Resources\Alumni\Pages\CreateAlumnus;
use App\Filament\Resources\Alumni\Pages\EditAlumnus;
use App\Filament\Resources\Alumni\Pages\ListAlumni;
use App\Filament\Resources\Alumni\Schemas\AlumnusForm;
use App\Filament\Resources\Alumni\Tables\AlumniTable;
use App\Models\Alumnus;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class AlumnusResource extends Resource
{
    use HasPanelAccess;
    use ScopedToDepartment;

    protected static ?string $model = Alumnus::class;

    protected static ?string $recordTitleAttribute = 'name';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedIdentification;

    protected static ?string $navigationLabel = 'Alumni';

    protected static string|\UnitEnum|null $navigationGroup = 'News & Media';

    protected static ?int $navigationSort = 5;

    protected static ?string $accessPermission = 'manage_content';

    public static function form(Schema $schema): Schema
    {
        return AlumnusForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return AlumniTable::configure($table);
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
            'index' => ListAlumni::route('/'),
            'create' => CreateAlumnus::route('/create'),
            'edit' => EditAlumnus::route('/{record}/edit'),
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
        return ['name', 'company', 'current_position'];
    }

    /** @return array<string, string|null> */
    public static function getGlobalSearchResultDetails(Model $record): array
    {
        /** @var Alumnus $record */
        return array_filter(['Now' => $record->current_position]);
    }
}
