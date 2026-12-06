<?php

namespace App\Filament\Resources\Alumni\Schemas;

use App\Filament\Support\DepartmentField;
use App\Models\Alumnus;
use App\Rules\WebAddressIsFree;
use App\Support\ImageGuidance;
use App\Support\MediaDisk;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class AlumnusForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Alumnus')
                    ->description('The graduate’s name and portrait.')
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')
                            ->required()
                            ->live(onBlur: true)
                            ->afterStateUpdated(fn (string $operation, $state, callable $set) => $operation === 'create' ? $set('slug', Str::slug($state)) : null),
                        TextInput::make('slug')
                            ->label('Web address')
                            ->required()
                            ->rules(WebAddressIsFree::rulesFor(Alumnus::class, 'Alumni'))
                            ->hint(WebAddressIsFree::hintFor(Alumnus::class))
                            ->hintColor('danger')
                            ->helperText(WebAddressIsFree::noticeFor(Alumnus::class, 'Alumni', 'Auto-filled from the name, and it is what appears in the link people share. It stays put if you rename later, so old links keep working — change it only to tidy up the address.')),
                        ImageGuidance::apply(
                            SpatieMediaLibraryFileUpload::make('photo'),
                            ImageGuidance::PORTRAIT,
                            'Head and shoulders, square works best. If blank, the person’s initials are shown.',
                        )
                            ->disk(MediaDisk::name())
                            ->collection('photo')
                            ->image()
                            ->avatar()
                            ->columnSpanFull(),
                    ]),

                Section::make('Study & graduation')
                    ->description('What and when they studied here.')
                    ->columns(2)
                    ->schema([
                        DepartmentField::make(),
                        TextInput::make('department_label')
                            ->label('Department (free text)')
                            ->helperText('Use only if the department is not in the list above.'),
                        TextInput::make('batch')
                            ->helperText('e.g. 5th, 2019 batch.'),
                        TextInput::make('graduation_year')
                            ->numeric()
                            ->helperText('Year of graduation, e.g. 2019.'),
                    ]),

                Section::make('Career')
                    ->description('Where this graduate is now — shown on the alumni cards.')
                    ->columns(2)
                    ->schema([
                        TextInput::make('designation')
                            ->label('Job title')
                            ->helperText('e.g. Software Engineer.'),
                        TextInput::make('company')
                            ->label('Company / organisation')
                            ->helperText('e.g. Google.'),
                        TextInput::make('current_position')
                            ->label('Position (combined)')
                            ->columnSpanFull()
                            ->helperText('Optional — shown as-is, e.g. "Software Engineer, Google". Leave blank to build it from the two fields above.'),
                    ]),

                Section::make('Story')
                    ->description('Their testimonial and biography, shown on their profile.')
                    ->schema([
                        Textarea::make('testimonial')
                            ->label('Homepage quote')
                            ->rows(3)
                            ->maxLength(160)
                            ->helperText('A short quote shown on the Alumni Spotlight card. Keep it under 160 characters so the whole quote fits neatly.'),
                        RichEditor::make('bio')
                            ->fileAttachmentsDisk(MediaDisk::name())
                            ->helperText('A fuller biography.'),
                        RichEditor::make('achievements')
                            ->fileAttachmentsDisk(MediaDisk::name())
                            ->helperText('Awards, milestones and notable work.'),
                    ]),

                Section::make('Contact & visibility')
                    ->columns(2)
                    ->schema([
                        TextInput::make('email')->label('Email address')->email(),
                        // This number is published. It becomes a click-to-chat
                        // link on the alumnus's public profile, where a search
                        // engine can index it, so it is somebody's personal
                        // mobile number on an open page. The field said none of
                        // that — it had no label and no note — and an editor
                        // filling in a form headed "Contact & visibility" had
                        // no way to know the difference between this and the
                        // fields that stay in the office.
                        TextInput::make('whatsapp')
                            ->label('WhatsApp number')
                            ->helperText('Shown publicly as a WhatsApp chat link on this person’s profile page. Leave it empty unless they have agreed to that.'),
                        TextInput::make('facebook')->url(),
                        TextInput::make('linkedin')->url(),
                        Toggle::make('is_featured')
                            ->label('Feature on home page')
                            ->helperText('Show this alumnus in the Notable Alumni section.'),
                        Toggle::make('is_active')
                            ->label('Published')
                            ->default(true),
                    ]),
            ]);
    }
}
