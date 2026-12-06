<?php

namespace App\Filament\Resources\Users\Tables;

use App\Filament\Support\RoleLabels;
use App\Models\User;
use App\Support\StaffInvitation;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\DB;

class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->emptyStateHeading('No users yet')
            ->emptyStateDescription('Users are the staff accounts that can sign in to this admin panel.')
            ->defaultSort('name')
            ->columns([
                ImageColumn::make('avatar')
                    ->label('')
                    ->circular()
                    ->state(fn (User $record) => Filament::getUserAvatarUrl($record)),
                TextColumn::make('name')
                    ->searchable()
                    ->weight('bold')
                    ->description(fn (User $record) => $record->is(auth()->user()) ? 'This is you' : null),
                // The badge marks the one protected account. It is built from
                // the record rather than formatted from the column, because
                // formatting runs for every row — false included — and would
                // label everybody the owner.
                TextColumn::make('is_owner')
                    ->label('')
                    ->badge()
                    ->color('warning')
                    ->state(fn (User $record) => $record->isOwner() ? 'Owner' : null)
                    ->visible(fn () => User::where('is_owner', true)->exists())
                    ->placeholder(''),
                TextColumn::make('email')
                    ->label('Email address')
                    ->searchable(),
                TextColumn::make('roles.name')
                    ->badge()
                    ->label('Role')
                    ->formatStateUsing(fn (string $state) => RoleLabels::label($state))
                    // Rank at a glance: the higher the role, the warmer the badge.
                    ->color(fn (string $state) => match ($state) {
                        'super_admin' => 'danger',
                        'admin' => 'warning',
                        'editor' => 'info',
                        default => 'gray',
                    }),
                TextColumn::make('department.name')
                    ->label('Department')
                    ->searchable()
                    ->placeholder('—'),
                // One column answering the question actually being asked: is
                // this person in, still waiting on an invitation, or shut out?
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->state(fn (User $record) => self::status($record))
                    ->color(fn (string $state) => match ($state) {
                        'Active' => 'success',
                        'Invitation pending' => 'warning',
                        'Suspended' => 'danger',
                        default => 'gray',
                    }),
                TextColumn::make('last_login_at')
                    ->label('Last signed in')
                    ->since()
                    ->placeholder('Never')
                    ->sortable(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('roles')
                    ->relationship('roles', 'name')
                    ->getOptionLabelFromRecordUsing(fn ($record) => RoleLabels::label($record->name))
                    ->preload()
                    ->label('Role'),
                SelectFilter::make('department')
                    ->relationship('department', 'name')
                    ->searchable()
                    ->preload()
                    ->label('Department'),
                TernaryFilter::make('is_active')
                    ->label('Active'),
                TernaryFilter::make('last_login_at')
                    ->label('Has signed in')
                    ->placeholder('Everyone')
                    ->trueLabel('Has signed in at least once')
                    ->falseLabel('Never signed in')
                    ->queries(
                        true: fn ($query) => $query->whereNotNull('last_login_at'),
                        false: fn ($query) => $query->whereNull('last_login_at'),
                        blank: fn ($query) => $query,
                    ),
                Filter::make('invitation_pending')
                    ->label('Invitation still unopened')
                    ->query(fn ($query) => $query->whereNotNull('invited_at')->whereNull('last_login_at')),
            ])
            ->recordActions([
                EditAction::make(),
                // Somebody who has never signed in still needs their link, and
                // when this site cannot send email that link is the only way
                // in — so it sits on the row rather than behind a menu.
                // Named apart from the copy in the menu below. Filament finds
                // an action by its name, and two actions sharing one name on
                // the same table are one action as far as that lookup is
                // concerned — so clicking this button could resolve the other
                // one, whose visibility is the exact opposite, and Filament
                // will not mount an action it considers hidden. It declines
                // quietly: a spinner, no modal, nothing in the log.
                self::copySignInLink('copySignInLinkOnRow')
                    ->button()
                    ->outlined()
                    ->visible(fn (User $record) => $record->last_login_at === null
                        && (auth()->user()?->can('update', $record) ?? false)),
                // Everything else lives behind the ⋮ menu: occasional actions,
                // two of them irreversible.
                ActionGroup::make([
                    self::sendSignInLink(),
                    self::copySignInLink()
                        ->visible(fn (User $record) => $record->last_login_at !== null
                            && (auth()->user()?->can('update', $record) ?? false)),
                    self::transferOwnership(),
                    DeleteAction::make()
                        ->visible(fn (User $record) => auth()->user()?->can('delete', $record))
                        ->tooltip(fn (User $record) => $record->isOwner() ? 'The owner account cannot be deleted' : null),
                ]),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    // Bulk delete silently skips anything the policy protects,
                    // so the owner can never be removed by a select-all.
                    DeleteBulkAction::make()
                        ->authorizeIndividualRecords('delete'),
                ]),
            ]);
    }

    /** Where this account stands, in the words an administrator would use. */
    protected static function status(User $record): string
    {
        return match (true) {
            ! $record->is_active => 'Suspended',
            $record->last_login_at !== null => 'Active',
            $record->invited_at !== null => 'Invitation pending',
            default => 'Never signed in',
        };
    }

    /**
     * Re-issue the link. This covers both cases that come up in practice: an
     * invitation that never arrived, and someone who has locked themselves out
     * — the same link sets a password either way, so there is one thing to
     * explain rather than two.
     */
    protected static function sendSignInLink(): Action
    {
        return Action::make('sendSignInLink')
            ->label(fn (User $record) => $record->last_login_at ? 'Send password reset' : 'Resend invitation')
            ->icon(Heroicon::OutlinedEnvelope)
            ->visible(fn (User $record) => StaffInvitation::canDeliverEmail()
                && (auth()->user()?->can('update', $record) ?? false))
            ->requiresConfirmation()
            ->modalHeading(fn (User $record) => 'Email a sign-in link to '.$record->name.'?')
            ->modalDescription(fn (User $record) => 'A fresh link will be sent to '.$record->email.'. It expires in 24 hours, and any link sent earlier stops working.')
            ->modalSubmitActionLabel('Send it')
            ->action(function (User $record) {
                match (StaffInvitation::send($record, auth()->user())) {
                    StaffInvitation::SENT => Notification::make()
                        ->success()
                        ->title('Link sent to '.$record->email)
                        ->send(),

                    default => Notification::make()
                        ->warning()
                        ->persistent()
                        ->title('The email could not be sent')
                        ->body('Check the site’s email settings, or use “Copy sign-in link” to pass the link on yourself.')
                        ->send(),
                };
            });
    }

    /**
     * The way round a broken mail server. Whoever can edit the account can read
     * the link and hand it over in person — which is no weaker than being able
     * to change the account's email address, which they can already do.
     */
    protected static function copySignInLink(string $name = 'copySignInLink'): Action
    {
        // Shaped as closely as possible on sendSignInLink above, whose modal
        // demonstrably opens on this same screen. Two earlier attempts guessed
        // at why this one did not — first that it needed an action(), then that
        // it needed a schema — and the server log stayed empty through both,
        // which means nothing was failing: Filament was deciding there was no
        // modal to open. requiresConfirmation() is the flag the working action
        // carries and this one did not, so it is the difference being removed.
        return Action::make($name)
            ->label('Copy sign-in link')
            ->icon(Heroicon::OutlinedLink)
            ->color('gray')
            ->visible(fn (User $record) => auth()->user()?->can('update', $record) ?? false)
            ->requiresConfirmation()
            ->modalIcon(Heroicon::OutlinedLink)
            ->modalHeading(fn (User $record) => 'Sign-in link for '.$record->name)
            ->modalContent(fn (User $record) => view('filament.resources.users.sign-in-link', [
                'link' => StaffInvitation::link($record),
                'user' => $record,
            ]))
            ->modalSubmitActionLabel('Done')
            // Nothing to save: the modal exists to be read from.
            ->action(fn () => null);
    }

    /**
     * Handing the site over to its new owner — the moment a project changes
     * hands. Only the current owner sees this, only chief administrators can
     * receive it, and it asks for the owner's own password first, because it is
     * the one action on this screen that cannot be undone by the person doing it.
     */
    protected static function transferOwnership(): Action
    {
        return Action::make('transferOwnership')
            ->label('Make owner')
            ->icon(Heroicon::OutlinedKey)
            ->color('warning')
            ->visible(fn (User $record) => auth()->user()?->can('transferOwnership', $record) ?? false)
            ->modalHeading(fn (User $record) => 'Make '.$record->name.' the owner?')
            ->modalDescription('Ownership moves to this person immediately. You stay a chief administrator, but from then on only they can appoint chief administrators, and only they can take ownership back. Confirm with your password.')
            ->modalSubmitActionLabel('Transfer ownership')
            ->schema([
                TextInput::make('password')
                    ->label('Your password')
                    ->password()
                    ->revealable()
                    ->required()
                    ->currentPassword(),
            ])
            ->action(function (User $record) {
                DB::transaction(function () use ($record) {
                    User::where('is_owner', true)->update(['is_owner' => false]);
                    $record->forceFill(['is_owner' => true, 'is_active' => true])->save();
                });

                activity()
                    ->performedOn($record)
                    ->causedBy(auth()->user())
                    ->withProperties(['attributes' => ['owner' => $record->name]])
                    ->log('updated');

                Notification::make()
                    ->success()
                    ->title($record->name.' is now the owner')
                    ->body('Their account is now protected from deletion, and yours is not.')
                    ->send();
            });
    }
}
