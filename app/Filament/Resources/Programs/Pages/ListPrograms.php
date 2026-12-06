<?php

namespace App\Filament\Resources\Programs\Pages;

use App\Filament\Resources\Programs\ProgramResource;
use App\Models\Program;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListPrograms extends ListRecords
{
    protected static string $resource = ProgramResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }

    public function getTabs(): array
    {
        return [
            'all' => Tab::make('All programmes')
                ->badge(Program::query()->count()),
            'undergraduate' => Tab::make('Undergraduate')
                ->badge(Program::query()->where('level', 'undergraduate')->count())
                ->modifyQueryUsing(fn (Builder $q) => $q->where('level', 'undergraduate')),
            'graduate' => Tab::make('Graduate')
                ->badge(Program::query()->where('level', 'graduate')->count())
                ->modifyQueryUsing(fn (Builder $q) => $q->where('level', 'graduate')),
        ];
    }
}
