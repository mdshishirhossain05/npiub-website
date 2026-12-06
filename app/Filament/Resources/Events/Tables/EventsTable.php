<?php

namespace App\Filament\Resources\Events\Tables;

use App\Filament\Support\DateRangeFilter;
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
use Illuminate\Database\Eloquent\Builder;

class EventsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('starts_at', 'desc')
            ->emptyStateHeading('No events yet')
            ->emptyStateDescription('Add an event to list it on the Events page and the home page.')
            ->columns([
                TextColumn::make('title')
                    ->searchable()
                    ->sortable()
                    ->weight('bold')
                    ->limit(60),
                TextColumn::make('starts_at')
                    ->label('Starts')
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('venue')
                    ->placeholder('—')
                    ->searchable()
                    ->toggleable(),
                IconColumn::make('is_featured')
                    ->label('Featured')
                    ->boolean(),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (?string $state) => $state === 'published' ? 'success' : 'gray'),
            ])
            ->filters([
                TernaryFilter::make('is_featured')
                    ->label('Featured'),
                SelectFilter::make('status')
                    ->options(['published' => 'Published', 'draft' => 'Draft']),
                // The question actually asked of an events list: what is still
                // to come, and what has already happened.
                SelectFilter::make('when')
                    ->label('When')
                    ->options(['upcoming' => 'Still to come', 'past' => 'Already happened'])
                    ->query(fn (Builder $query, array $data): Builder => $query
                        ->when($data['value'] === 'upcoming', fn (Builder $q) => $q->where('starts_at', '>=', now()))
                        ->when($data['value'] === 'past', fn (Builder $q) => $q->where('starts_at', '<', now()))),
                TernaryFilter::make('is_online')
                    ->label('Online events'),
                DateRangeFilter::make('starts_at', 'Starts'),
                TrashedFilter::make(),
            ])
            ->recordActions([
                ViewOnSite::make(fn ($record) => url('/events/'.$record->slug)),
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
