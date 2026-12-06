<?php

namespace App\Filament\Resources\MenuItems\Tables;

use App\Filament\Support\ReorderHint;
use App\Models\MenuItem;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;

class MenuItemsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['menu', 'parent']))
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->reorderRecordsTriggerAction(ReorderHint::action())
            ->groups([
                Group::make('parent.label')
                    ->label('Under')
                    ->getTitleFromRecordUsing(fn (MenuItem $r) => $r->parent?->label
                        ? $r->parent->label.' — dropdown'
                        // menu_id is required and cascades on delete, so an item
                        // cannot outlive its menu — no null check is needed here.
                        : ucfirst($r->menu->location ?? 'menu').' — top level')
                    ->orderQueryUsing(fn ($query) => $query),
            ])
            ->defaultGroup('parent.label')
            ->emptyStateHeading('No menu items yet')
            ->emptyStateDescription('Add items to build the navigation menu of the website.')
            ->columns([
                TextColumn::make('label')
                    ->label('Item')
                    ->searchable()
                    ->weight('bold')
                    ->description(fn (MenuItem $r) => match ($r->type) {
                        MenuItem::TYPE_PAGE_GROUP => 'Auto-lists the “'.($r->dynamic_source ?? '').'” section',
                        MenuItem::TYPE_ACADEMIC => 'Auto-lists faculties & departments',
                        MenuItem::TYPE_DIVIDER => 'Divider line',
                        MenuItem::TYPE_HEADING => 'Section heading',
                        default => $r->url,
                    })
                    ->placeholder('— divider —'),
                TextColumn::make('type')
                    ->badge()
                    ->formatStateUsing(fn (string $state) => match ($state) {
                        MenuItem::TYPE_PAGE_GROUP => 'Auto: pages',
                        MenuItem::TYPE_ACADEMIC => 'Auto: academic',
                        MenuItem::TYPE_HEADING => 'Heading',
                        MenuItem::TYPE_DIVIDER => 'Divider',
                        default => 'Link',
                    })
                    ->color(fn (string $state) => in_array($state, [MenuItem::TYPE_PAGE_GROUP, MenuItem::TYPE_ACADEMIC], true) ? 'info' : 'gray'),
                TextColumn::make('menu.name')
                    ->label('Bar')
                    ->badge()
                    ->color('gray'),
                IconColumn::make('is_active')
                    ->label('Visible')
                    ->boolean(),
            ])
            ->filters([
                SelectFilter::make('menu_id')
                    ->label('Bar')
                    ->relationship('menu', 'name'),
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
