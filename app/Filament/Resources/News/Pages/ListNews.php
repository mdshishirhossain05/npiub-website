<?php

namespace App\Filament\Resources\News\Pages;

use App\Filament\Resources\News\NewsResource;
use App\Models\News;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListNews extends ListRecords
{
    protected static string $resource = NewsResource::class;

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
                ->badge(News::query()->count()),
            'published' => Tab::make('Published')
                ->badge(News::query()->where('status', 'published')->count())
                ->modifyQueryUsing(fn (Builder $q) => $q->where('status', 'published')),
            'draft' => Tab::make('Draft')
                ->badge(News::query()->where('status', 'draft')->count())
                ->modifyQueryUsing(fn (Builder $q) => $q->where('status', 'draft')),
            'featured' => Tab::make('Featured')
                ->badge(News::query()->where('is_featured', true)->count())
                ->badgeColor('warning')
                ->modifyQueryUsing(fn (Builder $q) => $q->where('is_featured', true)),
        ];
    }
}
