<?php

namespace App\Filament\Resources\Departments\Tables;

use App\Filament\Support\ReorderHint;
use App\Filament\Support\ViewOnSite;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;

class DepartmentsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->reorderable('priority')
            ->reorderRecordsTriggerAction(ReorderHint::action())
            ->defaultSort('priority')
            ->modifyQueryUsing(fn ($query) => $query->withCount(['programs', 'people']))
            ->emptyStateHeading('No departments yet')
            ->emptyStateDescription('Add a department to give it its own page under Academics.')
            ->columns([
                TextColumn::make('name')
                    ->searchable()
                    ->sortable()
                    ->weight('bold')
                    ->description(fn ($record) => $record->short_name),
                TextColumn::make('faculty.name')
                    ->label('Faculty')
                    ->badge()
                    ->color('gray')
                    ->placeholder('—')
                    ->sortable(),
                TextColumn::make('programs_count')
                    ->label('Programmes')
                    ->badge()
                    ->color('info'),
                TextColumn::make('people_count')
                    ->label('People')
                    ->badge()
                    ->color('info'),
                IconColumn::make('is_active')
                    ->label('Published')
                    ->boolean(),
            ])
            ->filters([
                SelectFilter::make('faculty')
                    ->relationship('faculty', 'name')
                    ->searchable()
                    ->preload(),
                TernaryFilter::make('is_active')
                    ->label('Published'),
                TrashedFilter::make(),
            ])
            ->recordActions([
                ViewOnSite::make(fn ($record) => url('/departments/'.$record->slug)),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                ]),
            ]);
    }
}
