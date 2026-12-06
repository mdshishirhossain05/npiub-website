<?php

namespace App\Filament\Resources\ContactMessages\Tables;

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

class ContactMessagesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->emptyStateHeading('No messages yet')
            ->emptyStateDescription('Messages sent through the Contact page will appear here.')
            ->columns([
                TextColumn::make('name')
                    ->searchable()
                    ->sortable()
                    ->weight(fn ($record) => $record->status === 'new' ? 'bold' : null)
                    ->description(fn ($record) => $record->email),
                TextColumn::make('subject')
                    ->placeholder('—')
                    ->searchable()
                    ->limit(50),
                TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn (?string $state) => ucfirst($state ?? 'new'))
                    ->color(fn (?string $state) => match ($state) {
                        'new' => 'warning',
                        'replied' => 'success',
                        'archived' => 'gray',
                        default => 'info',
                    }),
                TextColumn::make('created_at')
                    ->label('Received')
                    ->dateTime()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options(['new' => 'New', 'read' => 'Read', 'replied' => 'Replied', 'archived' => 'Archived']),
            ])
            ->recordActions([
                // Opens the staff member's own email client with a reply
                // pre-filled, and marks the message as replied.
                Action::make('reply')
                    ->label('Reply')
                    ->icon(Heroicon::OutlinedEnvelope)
                    ->color('primary')
                    ->action(function ($record, $livewire) {
                        if (in_array($record->status, ['new', 'read', null], true)) {
                            $record->update(['status' => 'replied']);
                        }

                        $subject = $record->subject
                            ? 'Re: '.$record->subject.' — NPI University of Bangladesh'
                            : 'Re: Your message — NPI University of Bangladesh';
                        $body = "Dear {$record->name},\n\n"
                            ."Thank you for contacting NPI University of Bangladesh.\n\n\n\n"
                            ."Warm regards,\nNPI University of Bangladesh";
                        $mailto = 'mailto:'.$record->email.'?subject='.rawurlencode($subject).'&body='.rawurlencode($body);

                        $livewire->js('window.location.href = '.Js::from($mailto).';');

                        Notification::make()->title('Opening your email — marked as replied')->success()->send();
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
