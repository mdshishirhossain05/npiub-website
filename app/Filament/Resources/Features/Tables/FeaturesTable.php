<?php

namespace App\Filament\Resources\Features\Tables;

use App\Filament\Support\ReorderHint;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class FeaturesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->reorderable('sort_order')
            ->reorderRecordsTriggerAction(ReorderHint::action())
            ->defaultSort('sort_order')
            ->emptyStateHeading('No highlights yet')
            ->emptyStateDescription('Highlights are the short selling points shown on the home page.')
            ->columns([
                TextColumn::make('title')
                    ->label('Heading')
                    ->searchable(),
                TextColumn::make('description')
                    ->limit(60)
                    ->color('gray'),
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
