<?php

namespace App\Filament\Resources\AdmissionInquiries\Tables;

use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Js;

class AdmissionInquiriesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->emptyStateHeading('No admission inquiries yet')
            ->emptyStateDescription('Inquiries submitted through the Admissions page will appear here.')
            ->columns([
                TextColumn::make('name')
                    ->searchable()
                    ->sortable()
                    ->weight(fn ($record) => $record->status === 'new' ? 'bold' : null)
                    ->description(fn ($record) => $record->email),
                TextColumn::make('phone')
                    ->placeholder('—')
                    ->searchable(),
                TextColumn::make('program.name')
                    ->label('Programme')
                    ->placeholder(fn ($record) => $record->program_label ?: '—')
                    ->searchable(),
                TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn (?string $state) => ucfirst($state ?? 'new'))
                    ->color(fn (?string $state) => match ($state) {
                        'new' => 'warning',
                        'enrolled' => 'success',
                        'closed' => 'gray',
                        default => 'info',
                    }),
                TextColumn::make('created_at')
                    ->label('Received')
                    ->dateTime()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options(['new' => 'New', 'contacted' => 'Contacted', 'enrolled' => 'Enrolled', 'closed' => 'Closed']),
                SelectFilter::make('program')
                    ->relationship('program', 'name')
                    ->searchable()
                    ->preload(),
            ])
            ->recordActions([
                // Opens the staff member's own email client with a professional
                // reply pre-filled, and marks the inquiry as contacted. Using
                // the staff mailbox keeps replies reliable and out of spam.
                Action::make('reply')
                    ->label('Reply')
                    ->icon(Heroicon::OutlinedEnvelope)
                    ->color('primary')
                    ->action(function ($record, $livewire) {
                        if ($record->status === 'new') {
                            $record->update(['status' => 'contacted', 'handled_at' => now()]);
                        }

                        $subject = 'Re: Your admission inquiry — NPI University of Bangladesh';
                        $about = $record->program_label ? ' regarding '.$record->program_label : '';
                        $body = "Dear {$record->name},\n\n"
                            ."Thank you for your inquiry{$about} at NPI University of Bangladesh.\n\n\n\n"
                            ."Warm regards,\nAdmission Office\nNPI University of Bangladesh";
                        $mailto = 'mailto:'.$record->email.'?subject='.rawurlencode($subject).'&body='.rawurlencode($body);

                        $livewire->js('window.location.href = '.Js::from($mailto).';');

                        Notification::make()->title('Opening your email — marked as contacted')->success()->send();
                    }),
                Action::make('call')
                    ->label('Call')
                    ->icon(Heroicon::OutlinedPhone)
                    ->color('gray')
                    ->url(fn ($record) => 'tel:'.preg_replace('/[^0-9+]/', '', (string) $record->phone))
                    ->visible(fn ($record) => filled($record->phone)),
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
