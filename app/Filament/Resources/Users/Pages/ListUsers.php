<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use App\Filament\Resources\Users\Widgets\EmailNotConfigured;
use App\Filament\Resources\Users\Widgets\RoleLadder;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListUsers extends ListRecords
{
    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('New user'),
        ];
    }

    /** The tier explanation belongs on the screen where tiers are handed out. */
    protected function getHeaderWidgets(): array
    {
        return [
            EmailNotConfigured::class,
            RoleLadder::class,
        ];
    }
}
