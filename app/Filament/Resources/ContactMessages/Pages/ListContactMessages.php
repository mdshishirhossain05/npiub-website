<?php

namespace App\Filament\Resources\ContactMessages\Pages;

use App\Filament\Resources\ContactMessages\ContactMessageResource;
use App\Models\ContactMessage;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListContactMessages extends ListRecords
{
    protected static string $resource = ContactMessageResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }

    public function getTabs(): array
    {
        return [
            'all' => Tab::make('All')
                ->badge(ContactMessage::query()->count()),
            'new' => Tab::make('New')
                ->badge(ContactMessage::query()->where('status', 'new')->count())
                ->badgeColor('warning')
                ->modifyQueryUsing(fn (Builder $q) => $q->where('status', 'new')),
            'replied' => Tab::make('Replied')
                ->badge(ContactMessage::query()->where('status', 'replied')->count())
                ->modifyQueryUsing(fn (Builder $q) => $q->where('status', 'replied')),
            'archived' => Tab::make('Archived')
                ->badge(ContactMessage::query()->where('status', 'archived')->count())
                ->modifyQueryUsing(fn (Builder $q) => $q->where('status', 'archived')),
        ];
    }
}
