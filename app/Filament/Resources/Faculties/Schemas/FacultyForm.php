<?php

namespace App\Filament\Resources\Faculties\Schemas;

use App\Models\Faculty;
use App\Rules\WebAddressIsFree;
use App\Support\ImageGuidance;
use App\Support\MediaDisk;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class FacultyForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Faculty')
                    ->description('The faculty’s name and the dean who leads it.')
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')
                            ->required()
                            ->live(onBlur: true)
                            ->afterStateUpdated(fn (string $operation, $state, callable $set) => $operation === 'create' ? $set('slug', Str::slug($state)) : null)
                            ->helperText('e.g. Faculty of Engineering.'),
                        TextInput::make('slug')
                            ->label('Web address')
                            ->required()
                            ->rules(WebAddressIsFree::rulesFor(Faculty::class, 'Faculties'))
                            ->hint(WebAddressIsFree::hintFor(Faculty::class))
                            ->hintColor('danger')
                            ->helperText(WebAddressIsFree::noticeFor(Faculty::class, 'Faculties', 'Auto-filled from the name, and it is what appears in the link people share. It stays put if you rename later, so old links keep working — change it only to tidy up the address.')),
                        TextInput::make('short_name')
                            ->helperText('e.g. Engineering.'),
                        ColorPicker::make('accent_color')
                            ->label('Faculty colour')
                            ->helperText('The colour that themes this faculty and every department inside it — so a reader learns three colours for the whole site rather than one per department. A department can still set its own if it genuinely needs to differ. The three in the crest are a safe set: green #0f5a34, navy #1c2a63, red #8f2b1f.'),
                        Select::make('dean_person_id')
                            ->label('Dean')
                            ->relationship('dean', 'name')
                            ->searchable()
                            ->preload()
                            ->helperText('The person who leads this faculty.'),
                        ImageGuidance::apply(
                            SpatieMediaLibraryFileUpload::make('cover'),
                            ImageGuidance::BANNER,
                            'Landscape — this is the banner across the top of the faculty page.',
                        )
                            ->disk(MediaDisk::name())
                            ->collection('cover')
                            ->image()
                            ->imageEditor()
                            ->columnSpanFull(),
                        Textarea::make('summary')
                            ->rows(2)
                            ->columnSpanFull()
                            ->helperText('A one or two line introduction.'),
                    ]),

                Section::make('About the faculty')
                    ->description('Shown on the faculty’s pages. The dean’s quote appears on the Deans card; the message on the dean’s profile.')
                    ->schema([
                        RichEditor::make('vision')
                            ->fileAttachmentsDisk(MediaDisk::name())
                            ->helperText('The faculty\'s vision statement.'),
                        RichEditor::make('mission')
                            ->fileAttachmentsDisk(MediaDisk::name())
                            ->helperText('The faculty\'s mission statement.'),
                        Textarea::make('dean_quote')
                            ->label("Dean's highlighted quote")
                            ->rows(2)
                            ->maxLength(300)
                            ->helperText('A short, dignified line (2–3 lines) shown on the Deans card. The full message below appears on the dean’s profile.'),
                        RichEditor::make('dean_message')
                            ->fileAttachmentsDisk(MediaDisk::name())
                            ->label("Dean's message"),
                    ]),

                Section::make('Visibility & SEO')
                    ->description('Controls whether this appears on the website, and how it looks in search results.')
                    ->columns(2)
                    ->schema([
                        Toggle::make('is_active')
                            ->label('Published')
                            ->default(true),
                        TextInput::make('meta_title')
                            ->helperText('Optional — overrides the browser/search title.'),
                        Textarea::make('meta_description')
                            ->rows(2)
                            ->columnSpanFull()
                            ->helperText('Optional — a short summary for search engines.'),
                    ]),
            ]);
    }
}
