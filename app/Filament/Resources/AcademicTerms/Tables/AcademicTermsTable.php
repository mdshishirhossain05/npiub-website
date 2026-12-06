<?php

namespace App\Filament\Resources\AcademicTerms\Tables;

use App\Filament\Support\ReorderHint;
use App\Models\AcademicTerm;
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

class AcademicTermsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('sort')
            ->reorderable('sort')
            ->reorderRecordsTriggerAction(ReorderHint::action())
            ->emptyStateHeading('No academic terms yet')
            ->emptyStateDescription('Add each semester with its key dates — they appear on the Academic Calendar page.')
            ->columns([
                IconColumn::make('is_current')
                    ->label('')
                    ->boolean()
                    ->trueIcon('heroicon-s-check-circle')
                    ->falseIcon('')
                    ->trueColor('success'),
                TextColumn::make('title')
                    ->label('Term')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),
                TextColumn::make('session')
                    ->label('Session')
                    ->color('gray'),
                TextColumn::make('dates_count')
                    ->label('Dates')
                    ->badge()
                    ->color('gray')
                    ->state(fn ($record) => count($record->events ?? []).' dates'),
            ])
            ->filters([
                SelectFilter::make('session')
                    ->options(fn () => AcademicTerm::query()->whereNotNull('session')->distinct()->orderBy('session')->pluck('session', 'session')->all()),
                TernaryFilter::make('is_current')
                    ->label('Current term'),
                TrashedFilter::make(),
            ])
            ->recordActions([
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
