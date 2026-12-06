<?php

namespace App\Filament\Resources\Research\Schemas;

use App\Models\Research;
use App\Rules\WebAddressIsFree;
use App\Support\ImageGuidance;
use App\Support\MediaDisk;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class ResearchForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Publication')
                    ->description('The paper or project, as it appears on the Research page.')
                    ->columns(2)
                    ->schema([
                        TextInput::make('title')
                            ->required()
                            ->live(onBlur: true)
                            ->afterStateUpdated(fn (string $operation, $state, callable $set) => $operation === 'create' ? $set('slug', Str::slug($state)) : null),
                        TextInput::make('slug')
                            ->label('Web address')
                            ->required()
                            ->rules(WebAddressIsFree::rulesFor(Research::class, 'Research'))
                            ->hint(WebAddressIsFree::hintFor(Research::class))
                            ->hintColor('danger')
                            ->helperText(WebAddressIsFree::noticeFor(Research::class, 'Research', 'Auto-filled from the name, and it is what appears in the link people share. It stays put if you rename later, so old links keep working — change it only to tidy up the address.')),
                        ImageGuidance::apply(
                            SpatieMediaLibraryFileUpload::make('cover'),
                            ImageGuidance::COVER,
                            'Shown on the Research page. Landscape works best. If blank, the university crest is shown instead.',
                        )
                            ->disk(MediaDisk::name())
                            ->collection('cover')
                            ->image()
                            ->imageEditor()
                            ->columnSpanFull(),
                        Textarea::make('excerpt')->rows(2)->maxLength(300)->columnSpanFull(),
                        RichEditor::make('content')
                            ->fileAttachmentsDisk(MediaDisk::name())
                            ->required()
                            ->columnSpanFull(),
                    ]),

                Section::make('Author & publishing')
                    ->description('Who produced it and when it goes live.')
                    ->columns(2)
                    ->schema([
                        TextInput::make('author_name')
                            ->helperText('Lead author or research group.'),
                        TextInput::make('author_info')
                            ->label('Author role / affiliation'),
                        TextInput::make('category')
                            ->required()
                            ->default('research')
                            ->datalist(['Research', 'Publication', 'Journal', 'Conference', 'Patent', 'Project'])
                            ->helperText('Type a new one or pick a suggestion.'),
                        DatePicker::make('published_at')->required()->default(now()),
                        Select::make('status')
                            ->options(['draft' => 'Draft', 'published' => 'Published'])
                            ->default('published')
                            ->required(),
                    ]),

                Section::make('SEO')
                    ->description('Optional — overrides the title and summary used by search engines.')
                    ->collapsed()
                    ->schema([
                        TextInput::make('meta_title'),
                        Textarea::make('meta_description')->rows(2),
                    ]),
            ]);
    }
}
