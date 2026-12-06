<?php

namespace App\Filament\Resources\Notices\Tables;

use App\Filament\Support\DateRangeFilter;
use App\Filament\Support\ViewOnSite;
use App\Models\Notice;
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

class NoticesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('notice_date', 'desc')
            ->emptyStateHeading('No notices yet')
            ->emptyStateDescription('Post a notice to list it on the Notices page and the home page.')
            ->columns([
                IconColumn::make('is_important')
                    ->label('')
                    ->boolean()
                    ->trueIcon('heroicon-s-star')
                    ->falseIcon('')
                    ->trueColor('warning'),
                TextColumn::make('title')
                    ->searchable()
                    ->sortable()
                    ->weight('bold')
                    ->limit(60),
                TextColumn::make('category')
                    ->badge()
                    ->color('gray')
                    ->searchable(),
                TextColumn::make('department.name')
                    ->label('Department')
                    ->placeholder('University-wide')
                    ->toggleable(),
                TextColumn::make('notice_date')
                    ->label('Date')
                    ->date()
                    ->sortable(),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (?string $state) => $state === 'published' ? 'success' : 'gray'),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options(['published' => 'Published', 'draft' => 'Draft']),
                SelectFilter::make('category')
                    ->multiple()
                    ->options(fn () => Notice::query()->whereNotNull('category')->distinct()->orderBy('category')->pluck('category', 'category')->all()),
                SelectFilter::make('department')
                    ->relationship('department', 'name')
                    ->searchable()
                    ->preload()
                    ->label('Department')
                    // A department editor only ever sees their own, so the
                    // filter would be a list of one.
                    ->visible(fn () => ! auth()->user()?->isDepartmentEditor()),
                TernaryFilter::make('is_important')
                    ->label('Important only'),
                DateRangeFilter::make('notice_date', 'Notice date'),
                TrashedFilter::make(),
            ])
            ->recordActions([
                ViewOnSite::make(fn ($record) => url('/notices/'.$record->slug)),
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
