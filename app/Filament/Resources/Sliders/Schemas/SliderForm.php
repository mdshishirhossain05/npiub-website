<?php

namespace App\Filament\Resources\Sliders\Schemas;

use App\Support\ImageGuidance;
use App\Support\Masthead;
use App\Support\MediaDisk;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class SliderForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Slide image')
                    ->description('The one photograph on the site that fills a whole screen. Everything else on the front page can be fixed from here; a small photograph cannot.')
                    ->schema([
                        ImageGuidance::apply(
                            SpatieMediaLibraryFileUpload::make('image'),
                            ImageGuidance::BANNER,
                            'Landscape, and wider than it is tall by a good margin — roughly 16:9.',
                        )
                            ->disk(MediaDisk::name())
                            ->collection('image')
                            ->image()
                            ->imageEditor()
                            ->required()
                            ->columnSpanFull(),
                        Select::make('focal')
                            ->label('Which part of the photo to keep')
                            ->options(Masthead::FOCUS)
                            ->default('center')
                            ->native(false)
                            ->helperText('The banner runs the full width of the screen, so it is trimmed to fit and the trimming is not the same on a phone as on a desktop. Tell it which end matters and that end is never cut.')
                            ->columnSpanFull(),
                    ]),

                Section::make('Text & button')
                    ->description('Optional. Leave the text empty to show the default university headline over the image.')
                    ->columns(2)
                    ->schema([
                        TextInput::make('kicker')
                            ->label('Short name')
                            ->maxLength(26)
                            ->placeholder('e.g. Admissions 2026')
                            ->columnSpanFull()
                            ->helperText('Two or three words naming this slide — not a sentence. Some banner arrangements list every slide by this name beside the picture, so a reader can see what else is there and go straight to it. Leave it empty and the start of the headline is used instead.'),
                        TextInput::make('title')
                            ->label('Headline')
                            ->maxLength(62)
                            ->columnSpanFull()
                            ->helperText('About eight or nine words. Every slide is given the same amount of room — two lines on a computer, three on a phone — so that the words below do not jump as the slides turn. This limit is the length that fits in it; it is not a length that gets cut off.'),
                        TextInput::make('subtitle')
                            ->label('Sub-text')
                            ->maxLength(140)
                            ->columnSpanFull()
                            ->helperText('One sentence, and this limit fits it. Given the same room on every slide for the same reason as the headline — two lines in most banner arrangements, three in the one with the column down the side.'),
                        TextInput::make('cta_label')
                            ->label('Button label')
                            ->placeholder('e.g. Explore Admissions'),
                        TextInput::make('cta_url')
                            ->label('Button link')
                            ->url()
                            ->placeholder('https://…'),
                    ]),

                Section::make('Display')
                    ->columns(2)
                    ->schema([
                        Toggle::make('is_active')
                            ->label('Show on home page')
                            ->default(true),
                    ]),
            ]);
    }
}
