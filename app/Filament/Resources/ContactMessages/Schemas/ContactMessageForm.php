<?php

namespace App\Filament\Resources\ContactMessages\Schemas;

use App\Support\MediaDisk;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ContactMessageForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                // A message submitted by a visitor — the content is read-only;
                // staff only update how it has been handled.
                Section::make('Message')
                    ->description('Sent by a visitor through the Contact page. These fields are read-only.')
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')->disabled(),
                        TextInput::make('email')->label('Email address')->disabled(),
                        TextInput::make('phone')->disabled(),
                        TextInput::make('subject')->disabled(),
                        Textarea::make('message')->disabled()->rows(5)->columnSpanFull(),
                    ]),

                Section::make('Handling')
                    ->description('Track what you have done with this message.')
                    ->columns(3)
                    ->schema([
                        Select::make('status')
                            ->options(['new' => 'New', 'read' => 'Read', 'replied' => 'Replied', 'archived' => 'Archived'])
                            ->default('new')
                            ->required(),
                        DateTimePicker::make('read_at'),
                        DateTimePicker::make('handled_at'),
                        // The one staff field that never reaches the site, so
                        // nothing downstream can be broken by formatting it —
                        // and the one place somebody keeps a running list:
                        // called, brochure sent, waiting on a transcript.
                        RichEditor::make('notes')
                            ->label('Internal notes')
                            ->fileAttachmentsDisk(MediaDisk::name())
                            ->columnSpanFull()
                            ->helperText('Staff-only — never shown to the visitor. A checklist works well here.'),
                    ]),
            ]);
    }
}
