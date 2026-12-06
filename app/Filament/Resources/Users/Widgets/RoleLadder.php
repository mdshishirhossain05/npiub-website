<?php

namespace App\Filament\Resources\Users\Widgets;

use App\Filament\Support\RoleLabels;
use App\Models\User;
use Filament\Widgets\Widget;

/**
 * The five tiers, printed above the user list.
 *
 * Five roles is more than anyone will hold in their head, and guessing wrong
 * about who can do what is exactly the kind of thing that gets discovered too
 * late. So the ladder is stated on the screen where it matters, and it is
 * generated from the same ranks the server enforces — it cannot drift out of
 * date the way a written manual would.
 *
 * It starts collapsed: useful the first few times, out of the way after that.
 */
class RoleLadder extends Widget
{
    protected string $view = 'filament.resources.users.widgets.role-ladder';

    protected int|string|array $columnSpan = 'full';

    // Static text with no query behind it, so there is nothing to wait for —
    // rendering it inline avoids a placeholder flashing above the list.
    protected static bool $isLazy = false;

    /**
     * How many people hold the top tier.
     *
     * Chief administrators cannot remove one another — that is what stops them
     * fighting over the site — so each one added is someone only the owner can
     * take back out. Worth stating plainly rather than leaving to be counted.
     */
    public function chiefCount(): int
    {
        return User::role('super_admin')->where('is_owner', false)->count();
    }

    /**
     * @return array<int, array{label: string, description: string, appoints: string, isMine: bool, canAppoint: bool}>
     */
    public function rows(): array
    {
        /** @var User $viewer */
        $viewer = auth()->user();
        $grantable = $viewer->grantableRoles();
        $mine = $viewer->isOwner() ? null : $viewer->roleName();

        return collect(RoleLabels::ladder())
            ->map(fn (array $row) => [
                ...$row,
                'isMine' => $viewer->isOwner()
                    ? $row['name'] === null
                    : $row['name'] === $mine,
                'canAppoint' => $row['name'] !== null && in_array($row['name'], $grantable, true),
            ])
            ->all();
    }
}
