<?php

namespace App\Filament\Resources\AdmissionInquiries\Schemas;

use App\Support\MediaDisk;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class AdmissionInquiryForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                // Submitted by a prospective student — details are read-only;
                // staff only update the follow-up status.
                Section::make('Inquiry')
                    ->description('Submitted by a prospective student through the Admissions page.')
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')->disabled(),
                        TextInput::make('email')->label('Email address')->disabled(),
                        TextInput::make('phone')->disabled(),
                        TextInput::make('program_label')->label('Programme of interest')->disabled(),
                        Textarea::make('message')->disabled()->rows(4)->columnSpanFull(),
                    ]),

                Section::make('Handling')
                    ->description('Track what you have done with this inquiry.')
                    ->columns(2)
                    ->schema([
                        Select::make('status')
                            ->options(['new' => 'New', 'contacted' => 'Contacted', 'enrolled' => 'Enrolled', 'closed' => 'Closed'])
                            ->default('new')
                            ->required(),
                        DateTimePicker::make('handled_at'),
                        // The one staff field that never reaches the site, so
                        // nothing downstream can be broken by formatting it —
                        // and the one place somebody keeps a running list:
                        // called, brochure sent, waiting on a transcript.
                        RichEditor::make('notes')
                            ->label('Internal notes')
                            ->fileAttachmentsDisk(MediaDisk::name())
                            ->columnSpanFull()
                            ->helperText('Staff-only — never shown to the applicant. A checklist works well here.'),
                    ]),
            ]);
    }
}
