<?php

namespace App\Filament\Resources\Activities;

use App\Filament\Concerns\HasPanelAccess;
use App\Filament\Resources\Activities\Pages\ListActivities;
use App\Filament\Resources\Activities\Tables\ActivitiesTable;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Models\Activity;

/**
 * The record of who changed what.
 *
 * Read-only by construction: there is no create, edit or delete page, so the
 * history cannot be tidied up by the people it describes. Old entries are
 * removed on a schedule instead (see routes/console.php).
 *
 * Reserved to chief administrators and the owner. An administrator can appoint
 * and remove staff, so letting them read — or worse, edit — the record of their
 * own actions would defeat the point of keeping one.
 */
class ActivityResource extends Resource
{
    use HasPanelAccess;

    protected static ?string $model = Activity::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClock;

    protected static ?string $navigationLabel = 'Activity';

    protected static ?string $modelLabel = 'activity entry';

    protected static ?string $pluralModelLabel = 'activity';

    protected static string|\UnitEnum|null $navigationGroup = 'Administration';

    protected static ?int $navigationSort = 3;

    protected static ?string $accessPermission = 'view_activity';

    /** Its rows are history, not things to jump to — keep them out of search. */
    protected static bool $isGloballySearchable = false;

    public static function table(Table $table): Table
    {
        return ActivitiesTable::configure($table);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return [
            'index' => ListActivities::route('/'),
        ];
    }
}
