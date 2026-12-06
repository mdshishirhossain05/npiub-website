<?php

namespace App\Filament\Resources\Trustees;

use App\Filament\Resources\People\BasePersonResource;
use App\Filament\Resources\Trustees\Pages\CreateTrustee;
use App\Filament\Resources\Trustees\Pages\EditTrustee;
use App\Filament\Resources\Trustees\Pages\ListTrustees;
use App\Models\Person;
use BackedEnum;
use Filament\Support\Icons\Heroicon;

class TrusteeResource extends BasePersonResource
{
    protected static ?string $recordTitleAttribute = 'name';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static ?string $navigationLabel = 'Board of Trustees';

    protected static ?string $modelLabel = 'trustee';

    protected static ?int $navigationSort = 5;

    protected static ?string $slug = 'trustees';

    public static function personType(): string
    {
        return Person::TYPE_TRUSTEE;
    }

    public static function getPages(): array
    {
        return [
            'index' => ListTrustees::route('/'),
            'create' => CreateTrustee::route('/create'),
            'edit' => EditTrustee::route('/{record}/edit'),
        ];
    }
}
