<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Models\Concerns\RecordsActivity;
use App\Support\RoleHierarchy;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Models\Contracts\HasAvatar;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Collection;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements FilamentUser, HasAvatar, HasMedia
{
    /** @use HasFactory<UserFactory> */
    use HasFactory;

    use HasRoles;
    use InteractsWithMedia;
    use Notifiable;
    use RecordsActivity;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'department_id',
        'is_active',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /** @return BelongsTo<Department, $this> */
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    /**
     * The picture shown beside this person's name in the panel. Filament falls
     * back to generated initials when there is none, so an account without a
     * photo still looks deliberate rather than broken.
     */
    public function getFilamentAvatarUrl(): ?string
    {
        return $this->getFirstMediaUrl('avatar', 'thumb') ?: null;
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('avatar')->singleFile();
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        $this->addMediaConversion('thumb')->width(200)->height(200)->format('webp')->nonQueued();
    }

    /**
     * Control who may access the Filament admin panel. RBAC is refined in
     * Phase 3; for now any active user with a back-office role may enter.
     */
    public function canAccessPanel(Panel $panel): bool
    {
        return $this->is_active && $this->roles()->exists();
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'is_owner' => 'boolean',
            'last_login_at' => 'datetime',
            'invited_at' => 'datetime',
        ];
    }

    /**
     * The owner is the single protected account — normally the person who
     * commissioned the site. It cannot be deleted, deactivated, or granted to
     * anyone else from the panel; see UserPolicy for the rules.
     */
    public function isOwner(): bool
    {
        return (bool) $this->is_owner;
    }

    public function isSuperAdmin(): bool
    {
        return $this->hasRole('super_admin');
    }

    /**
     * A department editor works inside one department and sees nothing outside
     * it. The fence is applied in App\Filament\Concerns\ScopedToDepartment and
     * enforced again when records are saved, so it holds for a crafted request
     * as well as for a click.
     */
    public function isDepartmentEditor(): bool
    {
        return $this->hasRole('department_admin');
    }

    /**
     * Where this account sits on the appointment ladder. The owner is above
     * every role; anyone without a role sits at the bottom and can appoint
     * nobody. See App\Support\RoleHierarchy for the ranks themselves.
     */
    public function rank(): int
    {
        if ($this->isOwner()) {
            return RoleHierarchy::OWNER;
        }

        return (int) $this->roleNames()
            ->map(fn (string $name) => RoleHierarchy::rankOf($name))
            ->max();
    }

    /**
     * The names of the roles this account holds.
     *
     * @return Collection<int, string>
     */
    public function roleNames(): Collection
    {
        return $this->roles->pluck('name')->map(fn ($name) => (string) $name);
    }

    /** The one role this account holds. Accounts are given a single role. */
    public function roleName(): ?string
    {
        return $this->roleNames()->first();
    }

    /** True when this account may appoint, edit or remove the given one. */
    public function outranks(User $other): bool
    {
        return $this->rank() > $other->rank();
    }

    /**
     * The roles this account may hand out — everything strictly below its own
     * rank. Used both to build the role picker and to validate what was
     * actually submitted, so the list cannot be bypassed with a crafted request.
     *
     * @return array<int, string>
     */
    public function grantableRoles(): array
    {
        return RoleHierarchy::grantableBelow($this->rank());
    }
}
