<?php

namespace App\Filament\Resources\AcademicCouncil\Pages;

use App\Filament\Resources\AcademicCouncil\AcademicCouncilResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditAcademicCouncilMember extends EditRecord
{
    protected static string $resource = AcademicCouncilResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
