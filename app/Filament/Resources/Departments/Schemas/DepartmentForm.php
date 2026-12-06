<?php

namespace App\Filament\Resources\Departments\Schemas;

use App\Models\Department;
use App\Rules\WebAddressIsFree;
use App\Support\IconChoices;
use App\Support\ImageGuidance;
use App\Support\Masthead;
use App\Support\MediaDisk;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class DepartmentForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Department')
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')
                            ->required()
                            ->live(onBlur: true)
                            ->afterStateUpdated(fn (string $operation, $state, callable $set) => $operation === 'create' ? $set('slug', Str::slug($state)) : null),
                        TextInput::make('slug')
                            ->label('Web address')
                            ->required()
                            ->rules(WebAddressIsFree::rulesFor(Department::class, 'Departments'))
                            ->hint(WebAddressIsFree::hintFor(Department::class))
                            ->hintColor('danger')
                            ->helperText(WebAddressIsFree::noticeFor(Department::class, 'Departments', 'Auto-filled from the name, and it is what appears in the link people share. It stays put if you rename later, so old links keep working — change it only to tidy up the address.')),
                        TextInput::make('short_name')
                            ->helperText('e.g. CSE, EEE.'),
                        TextInput::make('established_year')
                            ->numeric()
                            ->helperText('Year the department was founded.'),
                        Select::make('faculty_id')
                            ->label('Faculty')
                            ->relationship('faculty', 'name')
                            ->searchable()
                            ->preload()
                            ->helperText('The faculty this department belongs to.'),
                        Select::make('head_person_id')
                            ->label('Head of Department')
                            ->relationship('head', 'name')
                            ->searchable()
                            ->preload(),
                    ]),

                Section::make('Theme & identity')
                    ->description('Give this department its own look. The accent colour, tagline, icon and hero banner make the page instantly recognisable.')
                    ->columns(2)
                    ->schema([
                        ColorPicker::make('accent_color')
                            ->label('Accent colour')
                            // Blank is the useful default now: the department
                            // takes its faculty's colour, so the three
                            // faculties carry the whole site and nobody has to
                            // keep five hues in agreement by hand.
                            ->placeholder('Inherited from the faculty')
                            ->helperText('Leave this empty and the department uses its faculty\'s colour, which is usually what you want — three colours across the site read as a system, five read as five colours. Set one only where this department genuinely needs to differ.'),
                        Select::make('icon')
                            ->label('Subject icon')
                            // The same picker as every other icon field. This
                            // one listed technical names as plain text, so the
                            // one dropdown that most needed showing an icon was
                            // the only one that did not.
                            ->options(IconChoices::options())
                            ->allowHtml()
                            ->searchable()
                            ->native(false)
                            ->placeholder('No icon')
                            ->helperText('A small icon representing the subject.'),
                        TextInput::make('tagline')
                            ->columnSpanFull()
                            ->helperText('A short line shown under the department name in the hero, e.g. “Building the software of tomorrow.”'),
                        ImageGuidance::apply(
                            SpatieMediaLibraryFileUpload::make('hero'),
                            ImageGuidance::BANNER,
                            'Landscape, roughly 16:9. If blank, the accent colour and the crest are used.',
                        )
                            ->disk(MediaDisk::name())
                            ->label('Hero banner image')
                            ->collection('hero')
                            ->image()
                            ->imageEditor()
                            ->columnSpanFull(),
                        Select::make('hero_focal')
                            ->label('Which part of the hero photo to keep')
                            ->options(Masthead::FOCUS)
                            ->default('center')
                            ->native(false)
                            ->columnSpanFull()
                            ->helperText('The banner runs the full width of the screen, so it is trimmed to fit and the trimming is not the same on a phone as on a desktop. Tell it which end matters and that end is never cut.'),
                        ImageGuidance::apply(
                            SpatieMediaLibraryFileUpload::make('image'),
                            ImageGuidance::COVER,
                            'The photo on this department’s card in the home page “Faculties & Programmes” section — upright, not landscape. If blank, the hero image is used.',
                        )
                            ->disk(MediaDisk::name())
                            ->label('Home page card image')
                            ->collection('image')
                            ->image()
                            ->imageEditor()
                            ->columnSpanFull(),
                    ]),

                Section::make('About the department')
                    ->schema([
                        Textarea::make('summary')
                            ->rows(2)
                            ->helperText('The lead line — shown large at the top of the Overview section. One or two sentences.'),
                        RichEditor::make('overview')
                            ->fileAttachmentsDisk(MediaDisk::name())
                            ->helperText('The fuller description, shown below the lead in the Overview section.'),
                        RichEditor::make('head_message')
                            ->fileAttachmentsDisk(MediaDisk::name())
                            ->label("Head's message")
                            ->helperText('Shown as the quote in “Message from the Head”. Pick the Head of Department above; their photo comes from that person’s profile.'),
                        // The Dean's message is the faculty's, written on the
                        // faculty's own form and shown on every department page
                        // under it. Without this, a department editor saw a
                        // block on their page with no field behind it anywhere
                        // in this form, and no way to take it down.
                        Toggle::make('show_dean_message')
                            ->label("Show the Dean's message")
                            ->default(true)
                            ->helperText('The “Message from the Dean” block on this department’s page. The message itself belongs to the faculty and is written under Faculties → this department’s faculty → Dean’s message; this only decides whether it appears here.'),
                    ]),

                Section::make('Facilities & hero facts')
                    ->description('Labs/facilities, and the small “meta line” shown under the department name in the hero.')
                    ->collapsed()
                    ->schema([
                        Repeater::make('facilities')
                            ->label('Facilities & labs')
                            ->schema([
                                TextInput::make('title')->required()->placeholder('e.g. AI & Data Science Lab'),
                                RichEditor::make('description')
                                    ->fileAttachmentsDisk(MediaDisk::name())
                                    ->helperText('What the facility is and what it is used for.'),
                            ])
                            ->itemLabel(fn (array $state): ?string => $state['title'] ?? 'New facility')
                            ->collapsed()
                            ->reorderableWithButtons()
                            ->addActionLabel('Add facility')
                            ->defaultItems(0),
                        Repeater::make('extra_stats')
                            ->label('Hero meta facts')
                            ->helperText('The line under the department name, e.g. “620+ Students · 18 Faculty”. Leave empty to auto-show Established, Programmes, Faculty and Head.')
                            ->schema([
                                TextInput::make('value')->required()->placeholder('e.g. 620'),
                                TextInput::make('suffix')->placeholder('e.g. +')->helperText('Optional, e.g. + or %.'),
                                TextInput::make('label')->required()->placeholder('e.g. Students'),
                            ])
                            ->columns(3)
                            ->itemLabel(fn (array $state): ?string => trim(($state['value'] ?? '').($state['suffix'] ?? '').' '.($state['label'] ?? '')) ?: 'New fact')
                            ->collapsed()
                            ->reorderableWithButtons()
                            ->addActionLabel('Add fact')
                            ->defaultItems(0),
                    ]),

                Section::make('Admission')
                    ->description('Shown on the department page under “Admission Information”. Fill only the parts you need — empty parts are hidden.')
                    ->collapsed()
                    ->schema([
                        RichEditor::make('admission_info')
                            ->fileAttachmentsDisk(MediaDisk::name())
                            ->label('Introduction & semester system')
                            ->helperText('A short introduction and how the semester system works.'),
                        RichEditor::make('eligibility')
                            ->fileAttachmentsDisk(MediaDisk::name())
                            ->label('Eligibility requirements')
                            ->helperText('Use a bulleted list for the requirements.'),
                        TextInput::make('fee_intake')
                            ->label('Approved fee schedule intake')
                            ->maxLength(100)
                            ->helperText('After Finance confirms the amounts, enter their effective intake to publish. Clear this field to withdraw the schedule.'),
                        Repeater::make('fee_items')
                            ->label('Cost breakdown')
                            ->helperText('Add each fee as a row — the cost table is built for you.')
                            ->schema([
                                TextInput::make('description')->placeholder('e.g. Admission Fee')->required(),
                                TextInput::make('amount')->placeholder('e.g. 8,000')->required(),
                            ])
                            ->columns(2)
                            ->itemLabel(fn (array $state): ?string => trim(($state['description'] ?? '').' — '.($state['amount'] ?? '')) ?: 'New row')
                            ->collapsed()
                            ->collapsible()
                            ->reorderableWithButtons()
                            ->addActionLabel('Add fee row')
                            ->defaultItems(0),
                        RichEditor::make('fee_structure')
                            ->fileAttachmentsDisk(MediaDisk::name())
                            ->label('Fee notes')
                            ->helperText('Totals, reduced fees and any notes shown below the cost table.'),
                        Repeater::make('scholarship_groups')
                            ->label('Scholarships')
                            ->helperText('Each group becomes its own table, e.g. “Based on HSC result”.')
                            ->schema([
                                TextInput::make('title')->label('Group title')->placeholder('e.g. Based on HSC result')->required(),
                                Repeater::make('rows')
                                    ->hiddenLabel()
                                    ->schema([
                                        TextInput::make('label')->placeholder('e.g. GPA 5.00')->required(),
                                        TextInput::make('value')->label('Waiver')->placeholder('e.g. 100%')->required(),
                                    ])
                                    ->columns(2)
                                    ->addActionLabel('Add row')
                                    ->reorderableWithButtons()
                                    ->defaultItems(0),
                            ])
                            ->itemLabel(fn (array $state): ?string => $state['title'] ?? 'New group')
                            ->collapsed()
                            ->collapsible()
                            ->reorderableWithButtons()
                            ->addActionLabel('Add scholarship group')
                            ->defaultItems(0),
                        RichEditor::make('scholarship_info')
                            ->fileAttachmentsDisk(MediaDisk::name())
                            ->label('Scholarship notes')
                            ->helperText('Optional notes shown below the scholarship tables.'),
                        Repeater::make('admission_contacts')
                            ->label('Admission enquiry contacts')
                            ->schema([
                                TextInput::make('name')->required(),
                                TextInput::make('role')->placeholder('e.g. Admission Officer, NPIUB'),
                                TextInput::make('phone')->placeholder('e.g. 01703-444111'),
                            ])
                            ->columns(3)
                            ->itemLabel(fn (array $state): ?string => $state['name'] ?? 'New contact')
                            ->collapsed()
                            ->collapsible()
                            ->reorderableWithButtons()
                            ->addActionLabel('Add contact')
                            ->defaultItems(0),
                    ]),

                Section::make('Contact')
                    ->columns(2)
                    ->collapsed()
                    ->schema([
                        TextInput::make('contact_phone')->label('Phone'),
                        TextInput::make('contact_email')->label('Email')->email(),
                    ]),

                Section::make('Visibility & SEO')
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
