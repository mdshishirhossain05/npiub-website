<?php

namespace App\Filament\Resources\Advisers\Pages;

use App\Filament\Resources\Advisers\AdviserResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListAdvisers extends ListRecords
{
    protected static string $resource = AdviserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
