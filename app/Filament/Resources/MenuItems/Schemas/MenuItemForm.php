<?php

namespace App\Filament\Resources\MenuItems\Schemas;

use App\Models\MenuItem;
use App\Models\Page;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class MenuItemForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Menu item')
                    ->description('The label visitors see and where it points.')
                    ->columns(2)
                    ->schema([
                        Select::make('menu_id')
                            ->label('Which bar')
                            ->relationship('menu', 'name')
                            ->required()
                            ->live()
                            ->helperText('Main navigation is the primary menu; the top strip is the thin bar above it.'),

                        Select::make('parent_id')
                            ->label('Show under')
                            ->placeholder('— Top level (a main menu button) —')
                            ->options(fn (Get $get) => MenuItem::query()
                                ->where('menu_id', $get('menu_id'))
                                ->whereNull('parent_id')
                                ->orderBy('sort_order')
                                ->pluck('label', 'id')
                                ->all())
                            ->searchable()
                            ->helperText('Leave empty for a top-level button, or pick a menu to nest this item inside its dropdown.'),

                        Select::make('type')
                            ->label('Item type')
                            ->options(MenuItem::typeOptions())
                            ->default(MenuItem::TYPE_LINK)
                            ->required()
                            ->live()
                            ->columnSpanFull()
                            ->helperText('“Auto list” items fill themselves from your pages / departments — you don’t type the links.'),

                        TextInput::make('label')
                            ->label('Label')
                            ->maxLength(100)
                            ->required(fn (Get $get) => $get('type') !== MenuItem::TYPE_DIVIDER)
                            ->visible(fn (Get $get) => $get('type') !== MenuItem::TYPE_DIVIDER)
                            ->helperText('The text shown in the menu.'),

                        TextInput::make('url')
                            ->label('Address')
                            ->maxLength(255)
                            ->visible(fn (Get $get) => in_array($get('type'), [MenuItem::TYPE_LINK], true))
                            ->helperText('An internal path like /notices, an anchor like /contact#location, or a full https:// address.'),

                        Select::make('dynamic_source')
                            ->label('Section to list')
                            ->options(Page::menuGroups())
                            ->visible(fn (Get $get) => $get('type') === MenuItem::TYPE_PAGE_GROUP)
                            ->required(fn (Get $get) => $get('type') === MenuItem::TYPE_PAGE_GROUP)
                            ->helperText('Every published page in this section appears here automatically.'),
                    ]),

                Section::make('Behaviour')
                    ->description('How this item behaves — a plain link, a section that lists itself, or a divider.')
                    ->columns(2)
                    ->schema([
                        Toggle::make('target')
                            ->label('Open in a new tab')
                            ->formatStateUsing(fn ($state) => $state === '_blank')
                            ->dehydrateStateUsing(fn ($state) => $state ? '_blank' : null)
                            ->visible(fn (Get $get) => in_array($get('type'), [MenuItem::TYPE_LINK], true))
                            ->helperText('Recommended for links to other websites (e.g. the student portal).'),

                        Toggle::make('is_active')
                            ->label('Visible')
                            ->default(true)
                            ->helperText('Turn off to hide this item without deleting it.'),
                    ]),
            ]);
    }
}
