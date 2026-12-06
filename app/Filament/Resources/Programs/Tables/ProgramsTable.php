<?php

namespace App\Filament\Resources\Programs\Tables;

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

class ProgramsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->reorderable('priority')
            ->reorderRecordsTriggerAction(ReorderHint::action())
            ->defaultSort('priority')
            ->emptyStateHeading('No programmes yet')
            ->emptyStateDescription('Add a degree programme to list it under its department and in Admissions.')
            ->columns([
                TextColumn::make('name')
                    ->searchable()
                    ->sortable()
                    ->weight('bold')
                    ->description(fn ($record) => $record->degree),
                TextColumn::make('department.name')
                    ->label('Department')
                    ->badge()
                    ->color('gray')
                    ->searchable(),
                TextColumn::make('level')
                    ->badge()
                    ->formatStateUsing(fn (?string $state) => $state ? ucfirst($state) : '—')
                    ->color(fn (?string $state) => $state === 'graduate' ? 'warning' : 'info'),
                TextColumn::make('duration')
                    ->toggleable(),
                IconColumn::make('is_active')
                    ->label('Published')
                    ->boolean(),
            ])
            ->filters([
                SelectFilter::make('department')
                    ->relationship('department', 'name')
                    ->searchable()
                    ->preload(),
                SelectFilter::make('level')
                    ->options([
                        'undergraduate' => 'Undergraduate',
                        'graduate' => 'Graduate',
                    ]),
                TernaryFilter::make('is_active')
                    ->label('Published'),
                TernaryFilter::make('is_featured')
                    ->label('On the homepage'),
                TernaryFilter::make('is_admission_open')
                    ->label('Admissions open'),
                TrashedFilter::make(),
            ])
            ->recordActions([
                ViewOnSite::make(fn ($record) => url('/programmes/'.$record->slug)),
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
