<?php

namespace App\Filament\Resources\Programs\Schemas;

use App\Filament\Support\DepartmentField;
use App\Models\Program;
use App\Rules\WebAddressIsFree;
use App\Support\MediaDisk;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class ProgramForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Programme')
                    ->description('The basic identity of the programme.')
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')
                            ->required()
                            ->live(onBlur: true)
                            ->afterStateUpdated(fn (string $operation, $state, callable $set) => $operation === 'create' ? $set('slug', Str::slug($state)) : null)
                            ->helperText('Full name, e.g. Bachelor of Science in Computer Science & Engineering.'),
                        TextInput::make('slug')
                            ->label('Web address')
                            ->required()
                            ->rules(WebAddressIsFree::rulesFor(Program::class, 'Programmes'))
                            ->hint(WebAddressIsFree::hintFor(Program::class))
                            ->hintColor('danger')
                            ->helperText(WebAddressIsFree::noticeFor(Program::class, 'Programmes', 'Auto-filled from the name, and it is what appears in the link people share. It stays put if you rename later, so old links keep working — change it only to tidy up the address.')),
                        TextInput::make('degree')
                            ->label('Degree awarded')
                            ->helperText('e.g. B.Sc., BBA, M.Sc.'),
                        TextInput::make('code')
                            ->label('Programme code')
                            ->helperText('e.g. BSC-CSE, MBA'),
                        DepartmentField::make()
                            ->helperText('The department that runs this programme.'),
                        Select::make('level')
                            ->required()
                            ->options([
                                'undergraduate' => 'Undergraduate',
                                'graduate' => 'Graduate',
                                'postgraduate' => 'Postgraduate',
                                'diploma' => 'Diploma',
                                'certificate' => 'Certificate',
                            ])
                            ->default('undergraduate'),
                    ]),

                Section::make('Duration & credits')
                    ->columns(3)
                    ->schema([
                        TextInput::make('duration')
                            ->helperText('Human-readable, e.g. "4 years".'),
                        TextInput::make('duration_years')
                            ->label('Duration (years)')
                            ->numeric()
                            ->step(0.5),
                        TextInput::make('credit_hours')
                            ->label('Credit hours')
                            ->numeric(),
                    ]),

                Section::make('Entry routes')
                    ->description('Enter the approved duration and credits for each prior qualification.')
                    ->schema([
                        Repeater::make('entry_routes')
                            ->defaultItems(0)
                            ->columns(3)
                            ->schema([
                                TextInput::make('qualification')->required()->maxLength(160),
                                TextInput::make('duration')->required()->maxLength(100),
                                TextInput::make('credits')->required()->numeric()->minValue(0)->step(0.01),
                            ]),
                    ]),

                Section::make('Description')
                    ->description('The prospectus-style content shown on the programme page.')
                    ->schema([
                        RichEditor::make('overview')
                            ->fileAttachmentsDisk(MediaDisk::name())
                            ->helperText('A few paragraphs introducing the programme.'),
                        RichEditor::make('curriculum')
                            ->fileAttachmentsDisk(MediaDisk::name())
                            ->helperText('Course structure, semesters or key subjects.'),
                        RichEditor::make('career_prospects')
                            ->fileAttachmentsDisk(MediaDisk::name())
                            ->label('Career prospects')
                            ->helperText('Careers and industries graduates go into.'),
                        RichEditor::make('admission_requirements')
                            ->fileAttachmentsDisk(MediaDisk::name())
                            ->label('Admission requirements')
                            ->helperText('Eligibility and entry requirements.'),
                        RichEditor::make('fees')
                            ->fileAttachmentsDisk(MediaDisk::name())
                            ->label('Fees & funding')
                            ->helperText('Tuition, other fees and any scholarships.'),
                    ]),

                Section::make('Admission')
                    ->description('Intake details shown to prospective students.')
                    ->columns(3)
                    ->schema([
                        Toggle::make('is_admission_open')
                            ->label('Admission open')
                            ->helperText('Shows an "Admission open" badge.'),
                        TextInput::make('seats')
                            ->label('Seats / intake')
                            ->numeric()
                            ->helperText('Number of seats available.'),
                        DatePicker::make('application_deadline')
                            ->label('Application deadline'),
                    ]),

                Section::make('Visibility & SEO')
                    ->columns(2)
                    ->schema([
                        Toggle::make('is_active')
                            ->label('Published')
                            ->default(true),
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
