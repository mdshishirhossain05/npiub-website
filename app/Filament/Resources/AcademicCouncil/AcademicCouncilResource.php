<?php

namespace App\Filament\Resources\AcademicCouncil;

use App\Filament\Resources\AcademicCouncil\Pages\CreateAcademicCouncilMember;
use App\Filament\Resources\AcademicCouncil\Pages\EditAcademicCouncilMember;
use App\Filament\Resources\AcademicCouncil\Pages\ListAcademicCouncilMembers;
use App\Filament\Resources\People\BasePersonResource;
use App\Models\Person;
use BackedEnum;
use Filament\Support\Icons\Heroicon;

/**
 * The Academic Council.
 *
 * The statutory body that decides what the university teaches and how it is
 * examined. It was named on the home page — "governed by a distinguished Board
 * of Trustees and Academic Council" — and named nowhere else: there was no
 * list of who is on it and no profile for any of them.
 *
 * Its own list rather than a line in Faculty Members, for the same reason the
 * advisers got one. Most of the council are professors, so filed there they
 * would be indistinguishable from the teaching directory, and the fact the
 * page exists to state — that these particular people decide the academic
 * business of the university — would be the one thing it could not say.
 *
 * They get the ordinary person profile at /faculties/{slug}, because a
 * council member is a person with a career and that page already prints one.
 */
class AcademicCouncilResource extends BasePersonResource
{
    protected static ?string $recordTitleAttribute = 'name';

    // Distinct from the other five: the mortar board is Faculty Members, the
    // briefcase Officers & Staff, the library Offices, the group of figures
    // the Board of Trustees, the lamp the Advisers.
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedScale;

    protected static ?string $navigationLabel = 'Academic Council';

    protected static ?string $modelLabel = 'Academic Council member';

    protected static ?string $pluralModelLabel = 'Academic Council members';

    /** Between the advisers and the Board of Trustees, as on the site. */
    protected static ?int $navigationSort = 4;

    protected static ?string $slug = 'academic-council';

    public static function personType(): string
    {
        return Person::TYPE_ACADEMIC_COUNCIL;
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAcademicCouncilMembers::route('/'),
            'create' => CreateAcademicCouncilMember::route('/create'),
            'edit' => EditAcademicCouncilMember::route('/{record}/edit'),
        ];
    }
}
