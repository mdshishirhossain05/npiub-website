<?php

namespace App\Filament\Resources\AdmissionInquiries\Pages;

use App\Filament\Resources\AdmissionInquiries\AdmissionInquiryResource;
use App\Models\AdmissionInquiry;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListAdmissionInquiries extends ListRecords
{
    protected static string $resource = AdmissionInquiryResource::class;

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
                ->badge(AdmissionInquiry::query()->count()),
            'new' => Tab::make('New')
                ->badge(AdmissionInquiry::query()->where('status', 'new')->count())
                ->badgeColor('warning')
                ->modifyQueryUsing(fn (Builder $q) => $q->where('status', 'new')),
            'contacted' => Tab::make('Contacted')
                ->badge(AdmissionInquiry::query()->where('status', 'contacted')->count())
                ->modifyQueryUsing(fn (Builder $q) => $q->where('status', 'contacted')),
            'enrolled' => Tab::make('Enrolled')
                ->badge(AdmissionInquiry::query()->where('status', 'enrolled')->count())
                ->modifyQueryUsing(fn (Builder $q) => $q->where('status', 'enrolled')),
        ];
    }
}
