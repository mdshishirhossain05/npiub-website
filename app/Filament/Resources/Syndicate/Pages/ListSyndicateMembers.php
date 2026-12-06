<?php

namespace App\Filament\Resources\Syndicate\Pages;

use App\Filament\Resources\Syndicate\SyndicateResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListSyndicateMembers extends ListRecords
{
    protected static string $resource = SyndicateResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
