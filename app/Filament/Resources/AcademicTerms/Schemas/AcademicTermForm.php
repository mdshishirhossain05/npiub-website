<?php

namespace App\Filament\Resources\AcademicTerms\Schemas;

use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class AcademicTermForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Term')
                    ->description('One semester of the academic calendar, e.g. Spring 2026.')
                    ->columns(2)
                    ->schema([
                        TextInput::make('title')
                            ->label('Term name')
                            ->required()
                            ->placeholder('e.g. Spring 2026')
                            ->columnSpanFull(),
                        TextInput::make('session')
                            ->label('Session (optional)')
                            ->placeholder('e.g. 2025–2026')
                            ->helperText('A small sub-label shown under the term name. Leave blank if not needed.'),
                        TextInput::make('sort')
                            ->label('Order')
                            ->numeric()
                            ->default(0)
                            ->helperText('Lower numbers appear first.'),
                        Toggle::make('is_current')
                            ->label('This is the current semester')
                            ->helperText('Highlights this term and shows it first.')
                            ->columnSpanFull(),
                    ]),

                Section::make('Dates & events')
                    ->description('Add each key date — registration, classes begin, mid-terms, finals, holidays. Drag to reorder.')
                    ->schema([
                        Repeater::make('events')
                            ->label('')
                            ->schema([
                                TextInput::make('event')
                                    ->label('Event')
                                    ->required()
                                    ->placeholder('e.g. Classes begin')
                                    ->columnSpan(2),
                                TextInput::make('date')
                                    ->label('Date')
                                    ->required()
                                    ->placeholder('e.g. 12 January 2026')
                                    ->columnSpan(2),
                                TextInput::make('note')
                                    ->label('Note (optional)')
                                    ->placeholder('e.g. Late fee applies after this date')
                                    ->columnSpanFull(),
                            ])
                            ->columns(4)
                            ->itemLabel(fn (array $state): ?string => trim(($state['event'] ?? '').' — '.($state['date'] ?? ''), ' —') ?: 'New date')
                            ->collapsed()
                            ->reorderableWithButtons()
                            ->addActionLabel('Add date')
                            ->defaultItems(0),
                    ]),
            ]);
    }
}
