<?php

namespace App\Filament\Resources\Downloads\Schemas;

use App\Models\Download;
use App\Rules\WebAddressIsFree;
use App\Support\MediaDisk;
use App\Support\UploadLimit;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class DownloadForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Download')
                    ->description('The file people download from the Forms & Downloads page.')
                    ->columns(2)
                    ->schema([
                        TextInput::make('title')
                            ->required()
                            ->live(onBlur: true)
                            ->afterStateUpdated(fn (string $operation, $state, callable $set) => $operation === 'create' ? $set('slug', Str::slug($state)) : null),
                        TextInput::make('slug')
                            ->label('Web address')
                            ->required()
                            ->rules(WebAddressIsFree::rulesFor(Download::class, 'Downloads'))
                            ->hint(WebAddressIsFree::hintFor(Download::class))
                            ->hintColor('danger')
                            ->helperText(WebAddressIsFree::noticeFor(Download::class, 'Downloads', 'Used in the download URL.')),
                        TextInput::make('category')
                            ->datalist(['Forms', 'Syllabus', 'Routine', 'Results', 'Prospectus', 'Policy', 'Notice'])
                            ->helperText('Type a new one or pick a suggestion.'),
                        SpatieMediaLibraryFileUpload::make('file')
                            ->maxSize(UploadLimit::kilobytes())
                            ->disk(MediaDisk::name())
                            ->collection('file')
                            ->downloadable()
                            ->required()
                            ->columnSpanFull()
                            ->helperText('The file people will download (PDF, DOCX, etc.).'),
                        Textarea::make('description')
                            ->rows(2)
                            ->columnSpanFull()
                            ->helperText('Optional — a short description shown next to the file.'),
                        Toggle::make('is_active')
                            ->label('Published')
                            ->default(true),
                    ]),
            ]);
    }
}
