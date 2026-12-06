<?php

namespace App\Filament\Pages\Auth;

use App\Filament\Support\RoleLabels;
use App\Models\User;
use App\Support\MediaDisk;
use App\Support\UploadLimit;
use Filament\Auth\Pages\EditProfile as BaseEditProfile;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\HtmlString;

/**
 * Everyone's own account page, reachable from their name in the top corner.
 *
 * Filament already handles the delicate parts — changing an email address is
 * confirmed at the new address before it takes effect, and changing a password
 * requires the current one. What is added here is a photo, and a plain
 * statement of what this person may do, because "what am I allowed to do?" is
 * the question people otherwise ask an administrator.
 *
 * Deliberately not editable here: your own role, and whether your account is
 * active. Both belong to whoever is above you on the ladder.
 */
class EditProfile extends BaseEditProfile
{
    protected static ?string $title = 'Your account';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Your details')
                    ->description('How you appear to other people using this panel.')
                    ->icon(Heroicon::OutlinedUserCircle)
                    ->schema([
                        SpatieMediaLibraryFileUpload::make('avatar')
                            ->maxSize(UploadLimit::kilobytes())
                            ->disk(MediaDisk::name())
                            ->label('Photo')
                            ->collection('avatar')
                            ->image()
                            ->avatar()
                            ->imageEditor()
                            ->circleCropper()
                            ->helperText('Optional. A square photo works best — about 400 × 400 pixels. Leave it empty and your initials are shown instead.'),
                        $this->getNameFormComponent(),
                        $this->getEmailFormComponent(),
                    ]),

                Section::make('Password')
                    ->description('Leave both boxes empty unless you want to change it.')
                    ->icon(Heroicon::OutlinedLockClosed)
                    ->schema([
                        $this->getPasswordFormComponent(),
                        $this->getPasswordConfirmationFormComponent(),
                        $this->getCurrentPasswordFormComponent(),
                    ]),

                Section::make('What you can do here')
                    // Nobody appointed the owner, so do not tell them to ask.
                    ->description(fn () => $this->getUser()->isOwner()
                        ? 'You own this site. Nobody else can change this, or take it from you.'
                        : 'Set by whoever appointed you. To change it, ask them.')
                    ->icon(Heroicon::OutlinedShieldCheck)
                    ->schema([
                        Placeholder::make('role_summary')
                            ->hiddenLabel()
                            ->content(fn () => new HtmlString($this->roleSummary())),
                    ]),
            ]);
    }

    /**
     * What this person may do, in the same words the user list uses.
     *
     * Owner and role are listed separately because they are separate things:
     * being the owner is a standing that protects the account and lets it
     * appoint chief administrators, while the role is what the account can
     * reach day to day. The owner holds both, and showing only the first would
     * hide what they actually do here.
     */
    protected function roleSummary(): string
    {
        /** @var User $user */
        $user = $this->getUser();

        $lines = [];

        if ($user->isOwner()) {
            $lines[] = '<strong>'.e(RoleLabels::OWNER_LABEL).'</strong> — '.e(RoleLabels::OWNER_DESCRIPTION);
        }

        if ($role = $user->roleName()) {
            $lines[] = '<strong>'.e(RoleLabels::label($role)).'</strong> — '.e(RoleLabels::description($role));
        }

        if ($lines === []) {
            return 'No role has been set on your account yet, so there is nothing you can reach. Ask whoever invited you.';
        }

        if ($user->department) {
            $lines[] = 'Limited to the <strong>'.e($user->department->name).'</strong> department.';
        }

        return '<div style="display:flex;flex-direction:column;gap:0.45rem">'
            .implode('', array_map(fn (string $line) => '<p>'.$line.'</p>', $lines))
            .'</div>';
    }
}
