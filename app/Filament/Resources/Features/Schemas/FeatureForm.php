<?php

namespace App\Filament\Resources\Features\Schemas;

use App\Support\IconChoices;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class FeatureForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make()
                    ->columns(2)
                    ->schema([
                        TextInput::make('title')
                            ->label('Heading')
                            ->required()
                            ->maxLength(80)
                            ->helperText('The bold heading, e.g. Rigorous Academics.'),
                        Select::make('icon')
                            ->label('Icon')
                            ->options(IconChoices::options())
                            ->allowHtml()
                            ->native(false)
                            ->searchable()
                            ->placeholder('No icon')
                            ->helperText('Pick an icon to show above the heading.'),
                        Textarea::make('description')
                            ->label('Description')
                            ->required()
                            ->rows(3)
                            ->maxLength(200)
                            ->columnSpanFull()
                            ->helperText('A single supporting sentence shown under the heading.'),
                        Toggle::make('is_active')
                            ->label('Show on home page')
                            ->default(true),
                    ]),
            ]);
    }
}
