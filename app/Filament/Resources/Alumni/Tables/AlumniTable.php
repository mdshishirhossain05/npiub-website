<?php

namespace App\Filament\Resources\Alumni\Tables;

use App\Filament\Support\ViewOnSite;
use App\Models\Alumnus;
use App\Support\Crest;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\SpatieMediaLibraryImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;

class AlumniTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->emptyStateHeading('No alumni yet')
            ->emptyStateDescription('Add graduates here to build the Alumni page and the home page spotlight.')
            ->columns([
                SpatieMediaLibraryImageColumn::make('photo')
                    ->defaultImageUrl(fn () => Crest::at(40))
                    ->collection('photo')
                    ->circular()
                    ->label(''),
                TextColumn::make('name')
                    ->searchable()
                    ->sortable()
                    ->weight('bold')
                    ->description(fn ($record) => $record->current_position),
                TextColumn::make('department.name')
                    ->label('Department')
                    ->placeholder(fn ($record) => $record->department_label ?: '—')
                    ->searchable(),
                TextColumn::make('batch')
                    ->placeholder('—')
                    ->searchable(),
                TextColumn::make('graduation_year')
                    ->label('Graduated')
                    ->numeric()
                    ->sortable(),
                IconColumn::make('has_quote')
                    ->label('Quote')
                    ->boolean()
                    ->getStateUsing(fn ($record) => filled($record->testimonial))
                    ->trueColor('success')
                    ->tooltip('Has a homepage quote'),
                ToggleColumn::make('is_featured')
                    ->label('On homepage')
                    ->tooltip('Show this graduate in the Alumni Spotlight'),
                IconColumn::make('is_active')
                    ->label('Published')
                    ->boolean(),
            ])
            ->filters([
                SelectFilter::make('department')
                    ->relationship('department', 'name')
                    ->searchable()
                    ->preload(),
                SelectFilter::make('graduation_year')
                    ->label('Graduated')
                    ->multiple()
                    ->options(fn () => Alumnus::query()->whereNotNull('graduation_year')
                        ->distinct()->orderByDesc('graduation_year')
                        ->pluck('graduation_year', 'graduation_year')->all()),
                SelectFilter::make('batch')
                    ->multiple()
                    ->options(fn () => Alumnus::query()->whereNotNull('batch')
                        ->distinct()->orderBy('batch')->pluck('batch', 'batch')->all()),
                TernaryFilter::make('is_featured')
                    ->label('On homepage'),
                TernaryFilter::make('is_active')
                    ->label('Published'),
                TrashedFilter::make(),
            ])
            ->recordActions([
                ViewOnSite::make(fn ($record) => url('/alumni/'.$record->slug)),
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
