<?php

namespace App\Filament\Resources\GalleryAlbums\Schemas;

use App\Filament\Support\DepartmentField;
use App\Models\GalleryAlbum;
use App\Rules\WebAddressIsFree;
use App\Support\ImageGuidance;
use App\Support\MediaDisk;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class GalleryAlbumForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Album')
                    ->description('The album title and cover. Photos are added after saving.')
                    ->columns(2)
                    ->schema([
                        TextInput::make('title')
                            ->required()
                            ->live(onBlur: true)
                            ->afterStateUpdated(fn (string $operation, $state, callable $set) => $operation === 'create' ? $set('slug', Str::slug($state)) : null),
                        TextInput::make('slug')
                            ->label('Web address')
                            ->required()
                            ->rules(WebAddressIsFree::rulesFor(GalleryAlbum::class, 'Gallery'))
                            ->hint(WebAddressIsFree::hintFor(GalleryAlbum::class))
                            ->hintColor('danger')
                            ->helperText(WebAddressIsFree::noticeFor(GalleryAlbum::class, 'Gallery', 'Used in the album URL.')),
                        ImageGuidance::apply(
                            SpatieMediaLibraryFileUpload::make('cover'),
                            ImageGuidance::COVER,
                            'Landscape. Add the individual photos after saving.',
                        )
                            ->disk(MediaDisk::name())
                            ->collection('cover')
                            ->image()
                            ->imageEditor()
                            ->columnSpanFull(),
                        Textarea::make('description')
                            ->rows(2)
                            ->columnSpanFull(),
                    ]),

                Section::make('Event details')
                    ->description('Optional — when and where these photos were taken.')
                    ->columns(2)
                    ->schema([
                        DatePicker::make('event_date')
                            ->label('Event date')
                            ->helperText('When the photos were taken.'),
                        TextInput::make('location')
                            ->helperText('Where the event took place.'),
                        DepartmentField::make()
                            ->helperText('Optional — link the album to a department.'),
                    ]),

                Section::make('Visibility')
                    ->description('Controls whether this album appears on the Gallery page.')
                    ->columns(2)
                    ->schema([
                        Toggle::make('is_active')
                            ->label('Published')
                            ->default(true),
                    ]),
            ]);
    }
}
