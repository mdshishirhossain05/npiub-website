<?php

namespace App\Filament\Resources\Activities\Pages;

use App\Filament\Resources\Activities\ActivityResource;
use Filament\Resources\Pages\ListRecords;

class ListActivities extends ListRecords
{
    protected static string $resource = ActivityResource::class;

    public function getSubheading(): ?string
    {
        return 'Every change made in this panel, newest first. Entries are kept for '
            .config('activitylog.delete_records_older_than_days').' days, then removed automatically.';
    }
}
