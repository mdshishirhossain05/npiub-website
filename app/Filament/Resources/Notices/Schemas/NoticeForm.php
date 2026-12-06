<?php

namespace App\Filament\Resources\Notices\Schemas;

use App\Filament\Support\DepartmentField;
use App\Models\Notice;
use App\Rules\WebAddressIsFree;
use App\Support\MediaDisk;
use App\Support\UploadLimit;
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

class NoticeForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Notice')
                    ->description('The notice text and any attachment people need to download.')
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
                            ->rules(WebAddressIsFree::rulesFor(Notice::class, 'Notices'))
                            ->hint(WebAddressIsFree::hintFor(Notice::class))
                            ->hintColor('danger')
                            ->helperText(WebAddressIsFree::noticeFor(Notice::class, 'Notices', 'Auto-filled from the name, and it is what appears in the link people share. It stays put if you rename later, so old links keep working — change it only to tidy up the address.')),
                        DepartmentField::make()
                            ->helperText('Optional. Leave blank for a university-wide notice; choose a department to file it under that department.'),
                        TextInput::make('category')
                            ->required()
                            ->default('general')
                            ->datalist(['Admission', 'Exam', 'Academic', 'Result', 'Scholarship', 'Event', 'General'])
                            ->helperText('Type a new one or pick a suggestion.'),
                        RichEditor::make('description')
                            ->fileAttachmentsDisk(MediaDisk::name())
                            ->required()
                            ->columnSpanFull()
                            ->helperText('The full notice text.'),
                        SpatieMediaLibraryFileUpload::make('attachment')
                            ->maxSize(UploadLimit::kilobytes())
                            ->disk(MediaDisk::name())
                            ->collection('attachment')
                            ->downloadable()
                            ->helperText('Optional PDF or document attachment.')
                            ->columnSpanFull(),
                    ]),

                Section::make('Publishing')
                    ->description('When it goes live. Only published notices appear on the website.')
                    ->columns(2)
                    ->schema([
                        DatePicker::make('notice_date')
                            ->label('Notice date')
                            ->required()
                            ->default(now()),
                        TextInput::make('published_by')
                            ->label('Issued by')
                            ->helperText('e.g. Registrar, Controller of Examinations.'),
                        Select::make('status')
                            ->options(['draft' => 'Draft', 'published' => 'Published'])
                            ->default('published')
                            ->required(),
                        DatePicker::make('pin_until')->label('Last day to highlight this notice'),
                        Toggle::make('is_important')
                            ->label('Mark as important')
                            ->helperText('Important notices are highlighted and shown first.'),
                    ]),

                Section::make('SEO')
                    ->description('Optional — overrides the title and summary used by search engines.')
                    ->collapsed()
                    ->schema([
                        TextInput::make('meta_title')
                            ->helperText('Optional — overrides the browser/search title.'),
                        Textarea::make('meta_description')
                            ->rows(2)
                            ->helperText('Optional — a short summary for search engines.'),
                    ]),
            ]);
    }
}
