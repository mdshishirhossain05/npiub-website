<?php

namespace App\Filament\Resources\News\Tables;

use App\Filament\Support\DateRangeFilter;
use App\Filament\Support\ViewOnSite;
use App\Models\News;
use App\Support\Crest;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\SpatieMediaLibraryImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;

class NewsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('published_at', 'desc')
            ->emptyStateHeading('No news yet')
            ->emptyStateDescription('Publish a story to show it on the News page and the home page.')
            ->columns([
                SpatieMediaLibraryImageColumn::make('cover')
                    ->defaultImageUrl(fn () => Crest::at(40))
                    ->collection('cover')
                    ->label('')
                    ->height(40),
                IconColumn::make('is_featured')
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
                TextColumn::make('published_at')
                    ->label('Published')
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
                    ->options(fn () => News::query()->whereNotNull('category')->distinct()->orderBy('category')->pluck('category', 'category')->all()),
                TernaryFilter::make('is_featured')
                    ->label('On the homepage'),
                DateRangeFilter::make('published_at', 'Published'),
                TrashedFilter::make(),
            ])
            ->recordActions([
                ViewOnSite::make(fn ($record) => url('/news/'.$record->slug)),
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
