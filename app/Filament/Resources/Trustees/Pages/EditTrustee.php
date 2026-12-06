<?php

namespace App\Filament\Resources\Trustees\Pages;

use App\Filament\Resources\Trustees\TrusteeResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditTrustee extends EditRecord
{
    protected static string $resource = TrusteeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
