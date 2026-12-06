<?php

namespace App\Filament\Resources\Activities\Tables;

use App\Models\User;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Spatie\Activitylog\Models\Activity;

/**
 * The history, written the way a person would say it: who, what they did, to
 * which thing, and when. The raw column names live behind the "Details"
 * button; the list itself has to be readable at a glance or it will not be read.
 */
class ActivitiesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->emptyStateHeading('Nothing recorded yet')
            ->emptyStateDescription('Changes made in this panel will be listed here as they happen.')
            ->columns([
                TextColumn::make('created_at')
                    ->label('When')
                    ->dateTime('j M Y, g:i a')
                    ->description(fn (Activity $record) => $record->created_at?->diffForHumans())
                    ->sortable(),
                TextColumn::make('causer.name')
                    ->label('Who')
                    ->placeholder('System')
                    ->weight('bold')
                    ->searchable(),
                TextColumn::make('description')
                    ->label('Did')
                    ->badge()
                    ->color(fn (string $state) => match ($state) {
                        'created' => 'success',
                        'deleted' => 'danger',
                        default => 'info',
                    }),
                TextColumn::make('subject_type')
                    ->label('To')
                    ->formatStateUsing(fn (?string $state) => self::thing($state))
                    ->description(fn (Activity $record) => self::title($record)),
                TextColumn::make('properties')
                    ->label('Changed')
                    ->formatStateUsing(fn (Activity $record) => self::changedSummary($record))
                    ->wrap()
                    ->color('gray')
                    ->size('sm'),
            ])
            ->filters([
                SelectFilter::make('causer_id')
                    ->label('Who')
                    ->options(fn () => User::query()->orderBy('name')->pluck('name', 'id')->all())
                    ->searchable(),
                SelectFilter::make('description')
                    ->label('Action')
                    ->options([
                        'created' => 'Added',
                        'updated' => 'Changed',
                        'deleted' => 'Removed',
                    ]),
                SelectFilter::make('subject_type')
                    ->label('Kind of thing')
                    ->options(fn () => Activity::query()
                        ->select('subject_type')
                        ->distinct()
                        ->orderBy('subject_type')
                        ->pluck('subject_type')
                        ->filter()
                        ->mapWithKeys(fn (string $type) => [$type => self::thing($type)])
                        ->all()),
                Filter::make('when')
                    ->schema([
                        DatePicker::make('from')->label('From'),
                        DatePicker::make('until')->label('Until'),
                    ])
                    ->query(fn ($query, array $data) => $query
                        ->when($data['from'] ?? null, fn ($q, $date) => $q->whereDate('created_at', '>=', $date))
                        ->when($data['until'] ?? null, fn ($q, $date) => $q->whereDate('created_at', '<=', $date))),
            ])
            ->recordActions([
                Action::make('details')
                    ->label('Details')
                    ->icon('heroicon-o-eye')
                    ->color('gray')
                    ->modalHeading(fn (Activity $record) => self::sentence($record))
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Close')
                    ->modalContent(fn (Activity $record) => view('filament.resources.activities.details', [
                        'activity' => $record,
                        'changes' => self::changes($record),
                    ])),
            ])
            ->toolbarActions([]);
    }

    /** "App\Models\GalleryAlbum" reads as "Gallery album". */
    public static function thing(?string $type): string
    {
        if (blank($type)) {
            return '—';
        }

        return Str::of(class_basename($type))
            ->snake(' ')
            ->replace('_', ' ')
            ->ucfirst()
            ->toString();
    }

    /**
     * What the thing was called. Read from the record when it still exists, and
     * otherwise from the entry itself — the name of something deleted is
     * exactly when you most want to know it.
     */
    public static function title(Activity $record): ?string
    {
        /** @var Model|null $subject */
        $subject = $record->subject;

        foreach (['name', 'title', 'label', 'email'] as $attribute) {
            $value = $subject?->getAttribute($attribute);

            if (filled($value)) {
                return (string) $value;
            }
        }

        $properties = $record->properties->toArray();

        foreach (['attributes', 'old'] as $side) {
            foreach (['name', 'title', 'label', 'email'] as $attribute) {
                if (filled($properties[$side][$attribute] ?? null)) {
                    return $properties[$side][$attribute];
                }
            }
        }

        return $record->subject_id ? '#'.$record->subject_id : null;
    }

    /** One line summarising the whole entry, for the details heading. */
    public static function sentence(Activity $record): string
    {
        /** @var Model|null $causer */
        $causer = $record->causer;
        $who = filled($causer?->getAttribute('name')) ? (string) $causer->getAttribute('name') : 'The system';
        $did = match ($record->description) {
            'created' => 'added',
            'deleted' => 'removed',
            'updated' => 'changed',
            default => $record->description,
        };

        return trim($who.' '.$did.' '.Str::lower(self::thing($record->subject_type)).' “'.(self::title($record) ?? '—').'”');
    }

    /**
     * Field-by-field before and after.
     *
     * @return array<int, array{field: string, from: ?string, to: ?string}>
     */
    public static function changes(Activity $record): array
    {
        $properties = $record->properties->toArray();
        $new = $properties['attributes'] ?? [];
        $old = $properties['old'] ?? [];

        return collect(array_keys($new + $old))
            ->map(fn (string $field) => [
                'field' => Str::of($field)->replace('_id', '')->snake(' ')->replace('_', ' ')->ucfirst()->toString(),
                'from' => self::readable($old[$field] ?? null),
                'to' => self::readable($new[$field] ?? null),
            ])
            ->all();
    }

    /** The short "Changed" cell: the field names, and how many there were. */
    public static function changedSummary(Activity $record): string
    {
        if ($record->description !== 'updated') {
            return '—';
        }

        $fields = collect(self::changes($record))->pluck('field');

        if ($fields->isEmpty()) {
            return '—';
        }

        return $fields->take(3)->join(', ')
            .($fields->count() > 3 ? ' and '.($fields->count() - 3).' more' : '');
    }

    /** Values as a person reads them, not as the database stores them. */
    protected static function readable(mixed $value): string
    {
        return match (true) {
            $value === null || $value === '' => 'empty',
            is_bool($value) => $value ? 'yes' : 'no',
            is_array($value) => json_encode($value),
            default => Str::limit((string) $value, 120),
        };
    }
}
