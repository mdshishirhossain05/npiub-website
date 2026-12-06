<?php

namespace App\Filament\Resources\Users\Schemas;

use App\Filament\Support\RoleLabels;
use App\Models\User;
use App\Support\RoleHierarchy;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\HtmlString;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Account')
                    ->description('The person’s sign-in details for this admin panel.')
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('email')
                            ->label('Email address')
                            ->email()
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->validationMessages([
                                // "The Email address has already been taken"
                                // reads as though the address were a username
                                // somebody grabbed. What it means is that this
                                // person already has an account, which is a
                                // different thing to do about.
                                'unique' => 'Somebody already has an account with this email address. Look for them in Users — if they are listed as inactive, switching them back on is what you want rather than a second account.',
                            ])
                            ->maxLength(255),
                        // No password field, on purpose. A password typed here
                        // would have to be passed on somehow — spoken, texted,
                        // emailed — and would then exist somewhere it can be
                        // read later. Instead the person sets their own, once,
                        // through a link that expires.
                        Placeholder::make('password_note')
                            ->hiddenLabel()
                            ->columnSpanFull()
                            ->content(fn (string $operation, ?User $record) => match (true) {
                                $operation === 'create' => new HtmlString('<strong>They choose their own password.</strong> Saving this form emails them a link to set one — you never need to know it, and no password is ever sent by email.'),
                                (bool) $record?->is(auth()->user()) => new HtmlString('To change your own password, use <strong>your name in the top-right corner → Profile</strong>.'),
                                default => new HtmlString('You cannot see or set someone else’s password. If they are locked out, use <strong>Send sign-in link</strong> on the user list.'),
                            }),
                    ]),

                Section::make('Role')
                    ->description('What this person may do here. You can only appoint roles below your own — everything above yours is hidden.')
                    ->schema([
                        Radio::make('role')
                            ->hiddenLabel()
                            ->options(fn (?User $record) => self::roleOptions($record))
                            ->descriptions(RoleLabels::DESCRIPTIONS)
                            ->required()
                            // Nobody edits their own role: promoting yourself is
                            // exactly what the ladder exists to prevent, and
                            // demoting yourself locks you out of this screen.
                            ->disabled(fn (?User $record) => self::roleIsLocked($record))
                            ->helperText(fn (?User $record) => self::roleNote($record))
                            // Saved through the page's syncRoles() call, not as a
                            // column, so the value never reaches mass assignment.
                            ->dehydrated(false),
                    ]),

                Section::make('Status')
                    ->description('Turn off Active to block sign-in without deleting the account — useful when someone leaves.')
                    ->columns(2)
                    ->schema([
                        Select::make('department_id')
                            ->label('Department')
                            ->relationship('department', 'name')
                            ->searchable()
                            ->preload()
                            ->required(fn (callable $get) => $get('role') === 'department_admin')
                            ->helperText('Required for a department editor — it is the department they will be limited to. Optional for everyone else.'),
                        Toggle::make('is_active')
                            ->label('Active')
                            ->default(true)
                            ->disabled(fn (?User $record) => ($record?->isOwner() ?? false) || $record?->is(auth()->user()))
                            ->dehydrated(fn (?User $record) => ! ($record?->isOwner() ?? false) && ! $record?->is(auth()->user()))
                            ->helperText(fn (?User $record) => match (true) {
                                (bool) $record?->isOwner() => 'The owner account stays active and cannot be deleted — this is what prevents anyone locking you out.',
                                (bool) $record?->is(auth()->user()) => 'You cannot deactivate your own account.',
                                default => 'Inactive users cannot log into the admin panel.',
                            }),
                    ]),
            ]);
    }

    /**
     * The roles the signed-in person may choose from: everything below their
     * own rank, plus — when editing — the role the account already holds, so an
     * existing choice is never silently blanked out of the form.
     *
     * @return array<string, string>
     */
    protected static function roleOptions(?User $record): array
    {
        $names = auth()->user()?->grantableRoles() ?? [];

        if ($current = $record?->roleName()) {
            $names[] = $current;
        }

        return collect(RoleHierarchy::RANKS)
            ->only(array_unique($names))
            ->map(fn (int $rank, string $name) => RoleLabels::label($name))
            ->all();
    }

    /** The owner's role and your own role are both fixed. */
    protected static function roleIsLocked(?User $record): bool
    {
        return (bool) $record?->isOwner() || (bool) $record?->is(auth()->user());
    }

    protected static function roleNote(?User $record): ?string
    {
        return match (true) {
            (bool) $record?->isOwner() => 'The owner’s role is fixed — it is what keeps the account protected.',
            (bool) $record?->is(auth()->user()) => 'You cannot change your own role. Ask someone above you to change it.',
            default => null,
        };
    }
}
