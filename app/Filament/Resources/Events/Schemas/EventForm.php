<?php

namespace App\Filament\Resources\Events\Schemas;

use App\Models\Event;
use App\Rules\WebAddressIsFree;
use App\Support\ImageGuidance;
use App\Support\MediaDisk;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class EventForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Event')
                    ->description('What the event is. The title and description appear on the Events page.')
                    ->columns(2)
                    ->schema([
                        TextInput::make('title')
                            ->required()
                            ->live(onBlur: true)
                            ->afterStateUpdated(fn (string $operation, $state, callable $set) => $operation === 'create' ? $set('slug', Str::slug($state)) : null)
                            ->columnSpanFull(),
                        TextInput::make('slug')
                            ->label('Web address')
                            ->required()
                            ->rules(WebAddressIsFree::rulesFor(Event::class, 'Events'))
                            ->hint(WebAddressIsFree::hintFor(Event::class))
                            ->hintColor('danger')
                            ->helperText(WebAddressIsFree::noticeFor(Event::class, 'Events', 'Auto-filled from the name, and it is what appears in the link people share. It stays put if you rename later, so old links keep working — change it only to tidy up the address.')),
                        Select::make('status')
                            ->options(['draft' => 'Draft', 'published' => 'Published'])
                            ->default('published')
                            ->required(),
                        ImageGuidance::apply(
                            SpatieMediaLibraryFileUpload::make('cover'),
                            ImageGuidance::COVER,
                            'Landscape works best. If blank, the university crest is shown instead.',
                        )
                            ->disk(MediaDisk::name())
                            ->collection('cover')
                            ->image()
                            ->imageEditor()
                            ->columnSpanFull(),
                        RichEditor::make('description')
                            ->fileAttachmentsDisk(MediaDisk::name())
                            ->columnSpanFull()
                            ->helperText('Full details of the event — agenda, speakers, etc.'),
                    ]),

                Section::make('When & where')
                    ->description('Dates and venue. Upcoming events are listed by date on the website.')
                    ->columns(2)
                    ->schema([
                        DateTimePicker::make('starts_at')
                            ->label('Starts')
                            ->required(),
                        DateTimePicker::make('ends_at')
                            ->label('Ends'),
                        Toggle::make('is_online')
                            ->label('Online event')
                            ->live(),
                        TextInput::make('venue')
                            ->helperText('Location / hall, or the platform for online events.'),
                        TextInput::make('organizer')
                            ->label('Organised by')
                            ->helperText('Department or office hosting the event.'),
                    ]),

                Section::make('Registration')
                    ->description('Optional — add a link if people must register to attend.')
                    ->columns(2)
                    ->schema([
                        TextInput::make('registration_url')
                            ->label('Registration link')
                            ->url()
                            ->helperText('Optional — link to register or join.'),
                        TextInput::make('capacity')
                            ->numeric()
                            ->helperText('Optional — maximum attendees.'),
                    ]),

                Section::make('Visibility & SEO')
                    ->description('Controls whether this appears on the website, and how it looks in search results.')
                    ->columns(2)
                    ->schema([
                        Toggle::make('is_featured')
                            ->label('Feature on home page'),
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
