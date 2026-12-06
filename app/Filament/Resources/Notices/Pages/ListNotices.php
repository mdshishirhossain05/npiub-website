<?php

namespace App\Filament\Resources\Notices\Pages;

use App\Filament\Resources\Notices\NoticeResource;
use App\Models\Notice;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListNotices extends ListRecords
{
    protected static string $resource = NoticeResource::class;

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
                ->badge(Notice::query()->count()),
            'published' => Tab::make('Published')
                ->badge(Notice::query()->where('status', 'published')->count())
                ->modifyQueryUsing(fn (Builder $q) => $q->where('status', 'published')),
            'draft' => Tab::make('Draft')
                ->badge(Notice::query()->where('status', 'draft')->count())
                ->modifyQueryUsing(fn (Builder $q) => $q->where('status', 'draft')),
            'important' => Tab::make('Important')
                ->badge(Notice::query()->where('is_important', true)->count())
                ->modifyQueryUsing(fn (Builder $q) => $q->where('is_important', true)),
        ];
    }
}
