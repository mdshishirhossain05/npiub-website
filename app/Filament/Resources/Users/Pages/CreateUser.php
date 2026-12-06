<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\Pages\Concerns\SavesRole;
use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use App\Support\StaffInvitation;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;

class CreateUser extends CreateRecord
{
    use SavesRole;

    protected static string $resource = UserResource::class;

    /**
     * The account is created with a secret nobody holds. Until the person
     * follows their invitation and chooses a password, there is nothing to
     * sign in with — so an invitation that goes astray leaves no way in.
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['password'] = StaffInvitation::unusablePassword();

        return $data;
    }

    protected function afterCreate(): void
    {
        /** @var User $user */
        $user = $this->record;

        $this->syncChosenRole($user);

        // The account exists and is perfectly usable either way. What differs
        // is whether the person can be told about it, so say which happened
        // rather than reporting a success the email never had.
        match (StaffInvitation::send($user, auth()->user())) {
            StaffInvitation::SENT => Notification::make()
                ->success()
                ->title('Invitation sent')
                ->body($user->name.' has been emailed a link to set their password. It expires in 24 hours.')
                ->send(),

            StaffInvitation::NOT_CONFIGURED => Notification::make()
                ->warning()
                ->persistent()
                ->title('Account created — but this site cannot send email yet')
                ->body('No invitation was emailed to '.$user->email.'. Use “Copy sign-in link” on their row and pass the link on yourself.')
                ->send(),

            default => Notification::make()
                ->warning()
                ->persistent()
                ->title('Account created, but the email could not be sent')
                ->body('The mail server refused the message. Use “Copy sign-in link” on their row and pass the link on yourself.')
                ->send(),
        };
    }
}
