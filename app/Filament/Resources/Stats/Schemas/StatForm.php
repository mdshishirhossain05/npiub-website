<?php

namespace App\Filament\Resources\Stats\Schemas;

use App\Models\Stat;
use App\Support\IconChoices;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class StatForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make()
                    ->columns(2)
                    ->schema([
                        TextInput::make('label')
                            ->required()
                            ->helperText('The caption shown under the number, e.g. Students.'),
                        Select::make('source')
                            ->label('Value source')
                            ->options(['' => 'Manual number'] + Stat::sources())
                            ->default('')
                            ->live()
                            ->helperText('Pick a live count, or “Manual number” to type your own figure.'),
                        TextInput::make('value')
                            ->label('Number')
                            ->helperText('The figure to show — used only for a manual number.')
                            ->visible(fn ($get) => blank($get('source'))),
                        TextInput::make('suffix')
                            ->maxLength(4)
                            ->placeholder('+')
                            ->helperText('Optional, shown after the number (e.g. +, %).'),
                        Select::make('icon')
                            ->label('Icon')
                            ->options(IconChoices::options())
                            ->allowHtml()
                            ->native(false)
                            ->searchable()
                            ->placeholder('No icon')
                            ->helperText('Pick an icon to show above the number.'),
                        Toggle::make('animate')
                            ->label('Count-up animation')
                            ->default(true),
                        Toggle::make('is_active')
                            ->label('Show on home page')
                            ->default(true),
                    ]),
            ]);
    }
}
