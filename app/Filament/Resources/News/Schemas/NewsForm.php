<?php

namespace App\Filament\Resources\News\Schemas;

use App\Models\News;
use App\Rules\WebAddressIsFree;
use App\Support\ImageGuidance;
use App\Support\MediaDisk;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class NewsForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Article')
                    ->description('The story itself. The title and cover appear on the News page and the home page.')
                    ->columns(2)
                    ->schema([
                        TextInput::make('title')
                            ->required()
                            ->live(onBlur: true)
                            ->afterStateUpdated(fn (string $operation, $state, callable $set) => $operation === 'create' ? $set('slug', Str::slug($state)) : null),
                        TextInput::make('slug')
                            ->label('Web address')
                            ->required()
                            ->rules(WebAddressIsFree::rulesFor(News::class, 'News'))
                            ->hint(WebAddressIsFree::hintFor(News::class))
                            ->hintColor('danger')
                            ->helperText(WebAddressIsFree::noticeFor(News::class, 'News', 'Auto-filled from the name, and it is what appears in the link people share. It stays put if you rename later, so old links keep working — change it only to tidy up the address.')),
                        ImageGuidance::apply(
                            SpatieMediaLibraryFileUpload::make('cover'),
                            ImageGuidance::COVER,
                            'Shown on the News page and on the home page. Landscape works best. If blank, the university crest is shown instead. A photograph of the event beats a poster: the headline is already printed beside it, so a poster prints it twice.',
                        )
                            ->disk(MediaDisk::name())
                            ->collection('cover')
                            ->image()
                            ->imageEditor()
                            ->columnSpanFull(),
                        Textarea::make('excerpt')
                            ->rows(2)
                            ->maxLength(300)
                            ->columnSpanFull(),
                        RichEditor::make('content')
                            ->fileAttachmentsDisk(MediaDisk::name())
                            ->required()
                            ->columnSpanFull(),
                    ]),

                Section::make('Author & publishing')
                    ->description('Who wrote it and when it goes live. Only published articles appear on the website.')
                    ->columns(2)
                    ->schema([
                        TextInput::make('author_name')
                            ->helperText('Who wrote or issued this, e.g. Public Relations.'),
                        TextInput::make('author_info')
                            ->label('Author role')
                            ->helperText('Optional, e.g. PRO, NPIUB.'),
                        ImageGuidance::apply(
                            SpatieMediaLibraryFileUpload::make('author'),
                            ImageGuidance::PORTRAIT,
                        )
                            ->disk(MediaDisk::name())
                            ->label('Author photo')
                            ->collection('author')
                            ->image()
                            ->avatar()
                            ->columnSpanFull(),
                        TextInput::make('category')
                            ->required()
                            ->default('general')
                            ->datalist(['Campus', 'Academic', 'Achievement', 'Event', 'Research', 'Sports', 'General'])
                            ->helperText('Type a new one or pick a suggestion.'),
                        DatePicker::make('published_at')->required()->default(now()),
                        Select::make('status')
                            ->options(['draft' => 'Draft', 'published' => 'Published'])
                            ->default('published')
                            ->required(),
                        Toggle::make('is_featured')
                            ->label('Feature on home page')
                            ->helperText('Show this article in the large tile on the home page. Only the newest featured one is used.')
                            ->default(false),
                    ]),

                Section::make('SEO')
                    ->description('Optional — overrides the title and summary used by search engines.')
                    ->columns(1)
                    ->collapsed()
                    ->schema([
                        TextInput::make('meta_title'),
                        Textarea::make('meta_description')->rows(2),
                    ]),
            ]);
    }
}
