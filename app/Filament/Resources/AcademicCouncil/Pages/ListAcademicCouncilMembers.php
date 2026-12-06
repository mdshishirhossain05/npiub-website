<?php

namespace App\Filament\Resources\AcademicCouncil\Pages;

use App\Filament\Resources\AcademicCouncil\AcademicCouncilResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListAcademicCouncilMembers extends ListRecords
{
    protected static string $resource = AcademicCouncilResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
