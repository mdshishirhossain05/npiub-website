<?php

namespace App\Filament\Resources\Syndicate\Pages;

use App\Filament\Resources\Syndicate\SyndicateResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditSyndicateMember extends EditRecord
{
    protected static string $resource = SyndicateResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
