<?php

namespace App\Filament\Resources\Pages\Tables;

use App\Filament\Support\ReorderHint;
use App\Filament\Support\ViewOnSite;
use App\Models\Page;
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

class PagesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->reorderRecordsTriggerAction(ReorderHint::action())
            ->emptyStateHeading('No pages yet')
            ->emptyStateDescription('Pages build the About, Offices, Admission and Research sections.')
            ->columns([
                TextColumn::make('title')
                    ->description(fn ($record) => $record->parent?->title ? '↳ under '.$record->parent->title : null)
                    ->searchable(),
                TextColumn::make('slug')
                    ->label('Web address')
                    ->searchable(),
                TextColumn::make('menu_group')
                    ->label('Menu')
                    ->badge()
                    ->formatStateUsing(fn ($state) => Page::menuGroups()[$state] ?? $state)
                    ->sortable(),
                IconColumn::make('show_in_menu')
                    ->label('In menu')
                    ->boolean(),
                IconColumn::make('is_published')
                    ->label('Published')
                    ->boolean(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('deleted_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('menu_group')
                    ->label('Section')
                    ->options(fn () => Page::query()->whereNotNull('menu_group')->distinct()->orderBy('menu_group')->pluck('menu_group', 'menu_group')->all()),
                TernaryFilter::make('is_published')
                    ->label('Published'),
                TernaryFilter::make('show_in_menu')
                    ->label('In menu'),
                SelectFilter::make('parent_id')
                    ->label('Inside page')
                    ->relationship('parent', 'title')
                    ->searchable()
                    ->preload(),
                TrashedFilter::make(),
            ])
            ->recordActions([
                ViewOnSite::make(fn ($record) => url('/'.$record->slug)),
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
