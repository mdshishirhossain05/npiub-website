<?php

namespace App\Filament\Resources\Advisers\Pages;

use App\Filament\Resources\Advisers\AdviserResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditAdviser extends EditRecord
{
    protected static string $resource = AdviserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
