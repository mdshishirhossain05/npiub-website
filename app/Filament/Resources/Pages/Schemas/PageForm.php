<?php

namespace App\Filament\Resources\Pages\Schemas;

use App\Models\Page;
use App\Models\Person;
use App\Rules\WebAddressIsFree;
use App\Support\IconChoices;
use App\Support\MediaDisk;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class PageForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Content')
                    ->columns(2)
                    ->schema([
                        TextInput::make('title')
                            ->required()
                            ->live(onBlur: true)
                            ->afterStateUpdated(fn ($state, callable $set, ?Page $record) => $record ? null : $set('slug', Str::slug($state))),
                        TextInput::make('slug')
                            ->label('Web address')
                            ->required()
                            ->rules(WebAddressIsFree::rulesFor(Page::class, 'Pages'))
                            ->hint(WebAddressIsFree::hintFor(Page::class))
                            ->hintColor('danger')
                            ->helperText(WebAddressIsFree::noticeFor(Page::class, 'Pages', 'Appears in the page URL: /slug')),
                        TextInput::make('eyebrow')
                            ->label('Line above the title')
                            ->maxLength(60)
                            ->helperText('The small line printed above the heading, e.g. “Our Graduates” above “Alumni”. Leave blank to show none.'),
                        Textarea::make('excerpt')
                            ->rows(2)
                            ->columnSpanFull()
                            ->helperText('Short summary shown in menus, section cards and as the paragraph under the page heading.'),
                        RichEditor::make('content')
                            ->label('Main content')
                            ->fileAttachmentsDisk(MediaDisk::name())
                            ->columnSpanFull()
                            ->helperText('The body of the page — everything below the heading. On an office page this is the description of the office; the holder’s message is written on their own message page, not here.'),
                    ]),

                Section::make('Navigation & hierarchy')
                    ->columns(2)
                    ->schema([
                        Select::make('parent_id')
                            ->label('Parent page')
                            ->relationship('parent', 'title', fn ($query, ?Page $record) => $record ? $query->whereKeyNot($record->getKey()) : $query)
                            ->searchable()
                            ->preload()
                            ->helperText('Nest this page under a section, e.g. About.'),
                        Select::make('menu_group')
                            ->label('Menu group')
                            ->options(Page::menuGroups())
                            ->helperText('Which masthead dropdown this page appears under.'),
                        Select::make('icon')
                            ->label('Icon')
                            ->options(IconChoices::options())
                            ->allowHtml()
                            ->native(false)
                            ->searchable()
                            ->placeholder('No icon')
                            ->helperText('Optional — pick an icon for this page.'),
                        Toggle::make('show_in_menu')
                            ->label('Show in navigation menu')
                            ->default(false),
                        Toggle::make('is_published')
                            ->label('Published')
                            ->default(true)
                            ->helperText('Turn off to hide this page from the website without deleting it.'),
                    ]),

                Section::make('Page layout')
                    ->description('Choose a special layout for this page. The message layout shows a portrait of the chosen person beside their message (for a Vice-Chancellor’s or Chairman’s message).')
                    ->columns(2)
                    ->collapsed()
                    ->schema([
                        Select::make('template')
                            ->label('Layout')
                            ->options([
                                'default' => 'Standard page',
                                'leadership-message' => 'Message with portrait (VC / Chairman)',
                            ])
                            ->default('default')
                            ->native(false)
                            ->live(),
                        // Shown on every page, not only the message layout. It
                        // was hidden behind that layout, which made it
                        // unreachable on Advisor & Dean — a standard page that
                        // uses this same field for the card above the deans.
                        // A field that exists but cannot be found is a field
                        // that does not exist.
                        Select::make('feature_person_id')
                            ->label('Featured person')
                            ->relationship('featurePerson', 'name')
                            ->searchable()
                            ->preload()
                            ->helperText(fn ($get) => $get('template') === 'leadership-message'
                                ? 'The photo, name, role, contacts AND the message text all come from this person — edit the message under People → this person → Leadership message. (The content box above is ignored for this layout.)'
                                : 'The one person this page puts above the rest — the Adviser on Advisor & Dean, whose card stands centred above the deans. Leave blank and no card is drawn. Add the person first under People.'),
                        Select::make('message_page_id')
                            ->label('Also show this message on the page')
                            ->relationship(
                                'messagePage',
                                'title',
                                fn ($query) => $query->where('template', 'leadership-message'),
                            )
                            ->searchable()
                            ->preload()
                            ->helperText('For an office page: the message written by whoever holds it. The Vice-Chancellor’s message shows on the Office of the Vice-Chancellor this way, under the card for the office holder. Leave blank for none.'),
                    ]),

                Section::make('People roster')
                    ->description('Office holders & staff are managed from each person: open People, add or edit a person, and pick their Office. This section is only for pages that show a whole group as a card grid (e.g. the Board of Trustees).')
                    ->collapsed()
                    ->schema([
                        Select::make('roster_type')
                            ->label('Show a people roster')
                            ->options([
                                Person::TYPE_TRUSTEE => 'Board of Trustees',
                                Person::TYPE_SYNDICATE => 'Syndicate',
                                Person::TYPE_ACADEMIC_COUNCIL => 'Academic Council',
                                Person::TYPE_ADVISER => 'Advisers to the university',
                                Person::TYPE_LEADERSHIP => 'Office holders / leadership',
                                Person::TYPE_OFFICER => 'Officers & staff',
                                Person::TYPE_FACULTY => 'Faculty members',
                            ])
                            ->native(false)
                            ->helperText('Optional. Shows every active person of this type as a card grid. Leave blank for ordinary pages.'),
                    ]),

                Section::make('SEO')
                    ->collapsed()
                    ->schema([
                        TextInput::make('meta_title'),
                        Textarea::make('meta_description')->rows(2),
                    ]),
            ]);
    }
}
