<?php

namespace App\Filament\Resources\Users\Pages\Concerns;

use App\Filament\Support\RoleLabels;
use App\Models\User;
use Filament\Notifications\Notification;
use Illuminate\Validation\ValidationException;

/**
 * Applies the chosen role to the saved account.
 *
 * The role picker in the form only *offers* roles below the signed-in person's
 * rank. This re-checks the submitted value on the server, because a hidden
 * option in a form is a convenience, not a protection — a crafted request could
 * post any role name at all. Anything the person is not entitled to grant is
 * rejected outright rather than quietly ignored, so nobody is left believing an
 * appointment succeeded when it did not.
 */
trait SavesRole
{
    protected function syncChosenRole(User $record): void
    {
        $role = $this->data['role'] ?? null;

        if (blank($role)) {
            return;
        }

        // The owner's role is fixed, and nobody edits their own.
        if ($record->isOwner() || $record->is(auth()->user())) {
            return;
        }

        if (! in_array($role, auth()->user()->grantableRoles(), true)) {
            Notification::make()
                ->danger()
                ->title('That role is above your own')
                ->body('You can only appoint roles below yours. Nothing was changed.')
                ->send();

            throw ValidationException::withMessages([
                'data.role' => 'You are not allowed to grant this role.',
            ]);
        }

        $was = $record->roleName();

        $record->syncRoles([$role]);

        if ($was === $role) {
            return;
        }

        // Roles live in a pivot table, so a change to one is invisible to the
        // model's own attribute log. It is also the single most consequential
        // thing anyone does on this screen, so it is recorded by hand.
        activity()
            ->performedOn($record)
            ->causedBy(auth()->user())
            ->withProperties([
                'attributes' => ['role' => RoleLabels::label($role)],
                'old' => ['role' => $was ? RoleLabels::label($was) : null],
            ])
            ->log('updated');
    }
}
