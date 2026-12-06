<?php

namespace App\Filament\Resources\Offices;

use App\Filament\Resources\Offices\Pages\CreateOffice;
use App\Filament\Resources\Offices\Pages\EditOffice;
use App\Filament\Resources\Offices\Pages\ListOffices;
use App\Filament\Resources\People\BasePersonResource;
use App\Models\Person;
use BackedEnum;
use Filament\Support\Icons\Heroicon;

/**
 * The people of the university's offices.
 *
 * Briefly renamed "University Leadership", on the reasoning that the offices
 * themselves are pages while this list holds people. The reasoning was right
 * and the name was wrong: this does not hold only the Vice-Chancellor and the
 * Registrar, it also holds the officers and staff attached to each office — the
 * Deputy Librarian listed under Central Library sits here. "Leadership" was a
 * promotion none of them asked for, so the plainer name is back.
 *
 * This list and Officers & Staff overlap, and no name fixes that. One list of
 * everybody attached to an office, with a column saying which one, is the
 * repair; that is a change to the data rather than to a label.
 */
class OfficeResource extends BasePersonResource
{
    protected static ?string $recordTitleAttribute = 'name';

    // Distinct from the other three people lists: the mortar board is Faculty
    // Members, the briefcase Officers & Staff, the group of figures the Board
    // of Trustees.
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingLibrary;

    protected static ?string $navigationLabel = 'Offices';

    protected static ?string $modelLabel = 'office holder';

    protected static ?string $pluralModelLabel = 'office holders';

    protected static ?int $navigationSort = 3;

    protected static ?string $slug = 'offices';

    public static function personType(): string
    {
        return Person::TYPE_LEADERSHIP;
    }

    public static function getPages(): array
    {
        return [
            'index' => ListOffices::route('/'),
            'create' => CreateOffice::route('/create'),
            'edit' => EditOffice::route('/{record}/edit'),
        ];
    }
}
