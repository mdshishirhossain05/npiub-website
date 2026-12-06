<?php

namespace App\Filament\Resources\Advisers;

use App\Filament\Resources\Advisers\Pages\CreateAdviser;
use App\Filament\Resources\Advisers\Pages\EditAdviser;
use App\Filament\Resources\Advisers\Pages\ListAdvisers;
use App\Filament\Resources\People\BasePersonResource;
use App\Models\Person;
use BackedEnum;
use Filament\Support\Icons\Heroicon;

/**
 * The advisers to the university.
 *
 * They had nowhere to go. Not Faculty Members — an adviser is not a teacher,
 * and filed there they join the teaching directory and stand among the
 * lecturers, which is where the university found one of their own. Not
 * Officers & Staff or Offices — an adviser advises the university rather than
 * running one of its offices, and attached to an office they appear beneath
 * that office's head, listed as its staff. Not the Board of Trustees.
 *
 * So all six went in with no office, and the administration page gathers
 * everybody without an office into a section at the bottom called "Other
 * Officers". Six advisers to the university sat there, below the Admission
 * Office, because the site had no word for what they are.
 */
class AdviserResource extends BasePersonResource
{
    protected static ?string $recordTitleAttribute = 'name';

    // Distinct from the other four: the mortar board is Faculty Members, the
    // briefcase Officers & Staff, the library Offices, the group of figures
    // the Board of Trustees.
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedLightBulb;

    protected static ?string $navigationLabel = 'Advisers';

    protected static ?string $modelLabel = 'adviser';

    protected static ?string $pluralModelLabel = 'advisers';

    /** Above the Board of Trustees, below the people who run the university. */
    protected static ?int $navigationSort = 4;

    protected static ?string $slug = 'advisers';

    public static function personType(): string
    {
        return Person::TYPE_ADVISER;
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAdvisers::route('/'),
            'create' => CreateAdviser::route('/create'),
            'edit' => EditAdviser::route('/{record}/edit'),
        ];
    }
}
