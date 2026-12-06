<?php

namespace App\Filament\Resources\AcademicTerms;

use App\Filament\Concerns\HasPanelAccess;
use App\Filament\Resources\AcademicTerms\Pages\CreateAcademicTerm;
use App\Filament\Resources\AcademicTerms\Pages\EditAcademicTerm;
use App\Filament\Resources\AcademicTerms\Pages\ListAcademicTerms;
use App\Filament\Resources\AcademicTerms\Schemas\AcademicTermForm;
use App\Filament\Resources\AcademicTerms\Tables\AcademicTermsTable;
use App\Models\AcademicTerm;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class AcademicTermResource extends Resource
{
    use HasPanelAccess;

    protected static ?string $model = AcademicTerm::class;

    protected static ?string $recordTitleAttribute = 'title';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static string|\UnitEnum|null $navigationGroup = 'Academics';

    protected static ?int $navigationSort = 4;

    protected static ?string $navigationLabel = 'Academic Calendar';

    protected static ?string $modelLabel = 'academic term';

    protected static ?string $pluralModelLabel = 'academic calendar';

    protected static ?string $accessPermission = 'manage_content';

    public static function form(Schema $schema): Schema
    {
        return AcademicTermForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return AcademicTermsTable::configure($table);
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
            'index' => ListAcademicTerms::route('/'),
            'create' => CreateAcademicTerm::route('/create'),
            'edit' => EditAcademicTerm::route('/{record}/edit'),
        ];
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
    }
}
