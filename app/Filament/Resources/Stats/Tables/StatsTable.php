<?php

namespace App\Filament\Resources\Stats\Tables;

use App\Filament\Support\ReorderHint;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class StatsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->reorderable('sort_order')
            ->reorderRecordsTriggerAction(ReorderHint::action())
            ->defaultSort('sort_order')
            ->emptyStateHeading('No statistics yet')
            ->emptyStateDescription('Statistics are the counters shown on the home page, e.g. students, departments.')
            ->columns([
                TextColumn::make('label')
                    ->searchable(),
                TextColumn::make('value_display')
                    ->label('Shows')
                    ->state(fn ($record) => $record->resolvedValue().($record->suffix ?? '')),
                TextColumn::make('source')
                    ->label('Source')
                    ->badge()
                    ->formatStateUsing(fn ($state) => $state ? ucfirst($state).' (live)' : 'Manual')
                    ->color(fn ($state) => $state ? 'success' : 'gray'),
                IconColumn::make('animate')
                    ->boolean(),
                IconColumn::make('is_active')
                    ->label('On home page')
                    ->boolean(),
            ])
            ->filters([
                TernaryFilter::make('is_active')
                    ->label('On home page'),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
