<?php

namespace App\Filament\Resources\FacultyMembers;

use App\Filament\Concerns\ScopedToDepartment;
use App\Filament\Resources\FacultyMembers\Pages\CreateFacultyMember;
use App\Filament\Resources\FacultyMembers\Pages\EditFacultyMember;
use App\Filament\Resources\FacultyMembers\Pages\ListFacultyMembers;
use App\Filament\Resources\People\BasePersonResource;
use App\Models\Person;
use BackedEnum;
use Filament\Support\Icons\Heroicon;

class FacultyMemberResource extends BasePersonResource
{
    use ScopedToDepartment;

    protected static ?string $recordTitleAttribute = 'name';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAcademicCap;

    protected static ?string $navigationLabel = 'Faculty Members';

    protected static ?string $modelLabel = 'faculty member';

    protected static ?int $navigationSort = 1;

    protected static ?string $slug = 'faculty';

    public static function personType(): string
    {
        return Person::TYPE_FACULTY;
    }

    public static function getPages(): array
    {
        return [
            'index' => ListFacultyMembers::route('/'),
            'create' => CreateFacultyMember::route('/create'),
            'edit' => EditFacultyMember::route('/{record}/edit'),
        ];
    }
}
