<?php

namespace App\Filament\Resources\People\Tables;

use App\Filament\Support\MoveToList;
use App\Filament\Support\ReorderHint;
use App\Filament\Support\ViewOnSite;
use App\Models\Person;
use App\Support\Crest;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\SpatieMediaLibraryImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;

class PeopleTable
{
    /** Build the table for a single, fixed person type. */
    public static function for(Table $table, string $type): Table
    {
        $isFaculty = $type === Person::TYPE_FACULTY;
        $hasOffice = in_array($type, [Person::TYPE_OFFICER, Person::TYPE_LEADERSHIP], true);

        $columns = [
            SpatieMediaLibraryImageColumn::make('photo')
                ->defaultImageUrl(fn () => Crest::at(40))
                ->collection('photo')
                ->circular()
                ->label(''),
            TextColumn::make('name')
                ->searchable()
                ->sortable()
                ->weight('bold')
                ->description(fn (Person $record) => $record->position),
        ];

        if ($isFaculty) {
            $columns[] = TextColumn::make('department.name')
                ->label('Department')
                ->placeholder('—')
                ->searchable()
                ->toggleable();
        }

        if ($hasOffice) {
            // Which office someone serves in is the first thing you want to
            // know about them, and the list never said.
            $columns[] = TextColumn::make('officePage.title')
                ->label('Office')
                ->placeholder('Not assigned')
                ->badge()
                ->color(fn (Person $record) => $record->is_office_head ? 'success' : 'gray')
                ->description(fn (Person $record) => $record->is_office_head ? 'Office holder' : null)
                ->sortable()
                ->toggleable();
        }

        // The order they stand in on Officers & Administration, so it can be
        // read off the list rather than by opening every person in turn. The
        // ones nobody has set show the number their job title gives them, in
        // grey, because that is what the page is using.
        if (in_array($type, Person::ADMINISTRATION_TYPES, true)) {
            $columns[] = TextColumn::make('rank_override')
                ->label('Order')
                ->state(fn (Person $record): int => $record->rank())
                ->color(fn (Person $record): ?string => $record->rank_override === null ? 'gray' : null)
                ->tooltip(fn (Person $record): ?string => $record->rank_override === null
                    ? 'From the job title. Set a number on this person to change it.'
                    : null)
                ->sortable(query: fn ($query, string $direction) => $query->orderByRaw(
                    'COALESCE(rank_override, 9999) '.$direction
                ))
                ->alignEnd()
                ->toggleable();
        }

        $columns[] = TextColumn::make('email')
            ->label('Email')
            ->searchable()
            ->toggleable()
            ->toggledHiddenByDefault();
        $columns[] = IconColumn::make('is_active')
            ->label('Published')
            ->boolean();

        $filters = [];
        if ($isFaculty) {
            $filters[] = SelectFilter::make('department')
                ->relationship('department', 'name')
                ->searchable()
                ->preload();
            $filters[] = SelectFilter::make('designation')
                ->label('Rank')
                ->multiple()
                ->options(fn () => Person::query()->where('type', Person::TYPE_FACULTY)
                    ->whereNotNull('designation')
                    ->distinct()->orderBy('designation')
                    ->pluck('designation', 'designation')->all());
        }

        if ($hasOffice) {
            $filters[] = SelectFilter::make('office_page_id')
                ->label('Office')
                ->multiple()
                ->relationship('officePage', 'title', fn ($query) => $query->where('menu_group', 'offices')->orderBy('sort_order'))
                ->searchable()
                ->preload();
            // Two questions worth asking of this list on their own: who leads
            // an office, and who has been left out of one entirely.
            $filters[] = TernaryFilter::make('is_office_head')
                ->label('Office holders');
            // Named apart from the select above it: two filters sharing a name
            // do not collide loudly, the second simply replaces the first.
            $filters[] = TernaryFilter::make('has_office')
                ->label('Assigned to an office')
                ->attribute('office_page_id')
                ->nullable();
        }

        $filters[] = TernaryFilter::make('is_active')->label('Published');
        $filters[] = TrashedFilter::make();

        return $table
            ->reorderable('priority')
            ->reorderRecordsTriggerAction(ReorderHint::action())
            ->defaultSort('priority')
            ->emptyStateHeading('No people yet')
            ->emptyStateDescription('Add a person to show them in the directory and on department pages.')
            ->columns($columns)
            ->filters($filters)
            ->recordActions([
                ViewOnSite::make(fn ($record) => url('/faculties/'.$record->slug)),
                EditAction::make(),
                MoveToList::make($type),
                // Restoring was a bulk action only: tick a checkbox, open a
                // menu, choose Restore. The slug rule now tells an editor to
                // come here and bring somebody back, so bringing them back has
                // to be the obvious thing on their row. It shows only on a
                // deleted person, which is to say only when the filter is set
                // to Deleted or All.
                RestoreAction::make(),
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
