<?php

namespace App\Filament\Resources\Officers;

use App\Filament\Concerns\ScopedToDepartment;
use App\Filament\Resources\Officers\Pages\CreateOfficer;
use App\Filament\Resources\Officers\Pages\EditOfficer;
use App\Filament\Resources\Officers\Pages\ListOfficers;
use App\Filament\Resources\People\BasePersonResource;
use App\Models\Person;
use BackedEnum;
use Filament\Support\Icons\Heroicon;

class OfficerResource extends BasePersonResource
{
    use ScopedToDepartment;

    protected static ?string $recordTitleAttribute = 'name';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBriefcase;

    protected static ?string $navigationLabel = 'Officers & Staff';

    protected static ?string $modelLabel = 'officer';

    protected static ?int $navigationSort = 2;

    protected static ?string $slug = 'officers';

    public static function personType(): string
    {
        return Person::TYPE_OFFICER;
    }

    public static function getPages(): array
    {
        return [
            'index' => ListOfficers::route('/'),
            'create' => CreateOfficer::route('/create'),
            'edit' => EditOfficer::route('/{record}/edit'),
        ];
    }
}
