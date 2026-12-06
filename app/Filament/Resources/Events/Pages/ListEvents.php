<?php

namespace App\Filament\Resources\Events\Pages;

use App\Filament\Resources\Events\EventResource;
use App\Models\Event;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListEvents extends ListRecords
{
    protected static string $resource = EventResource::class;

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
                ->badge(Event::query()->count()),
            'upcoming' => Tab::make('Upcoming')
                ->badge(Event::query()->where('starts_at', '>=', now())->count())
                ->modifyQueryUsing(fn (Builder $q) => $q->where('starts_at', '>=', now())),
            'past' => Tab::make('Past')
                ->badge(Event::query()->where('starts_at', '<', now())->count())
                ->modifyQueryUsing(fn (Builder $q) => $q->where('starts_at', '<', now())),
        ];
    }
}
