<?php

namespace App\Support;

/**
 * The single rule that governs who may appoint whom.
 *
 * Every role carries a rank. A person may only create, edit or remove an
 * account that sits *strictly below* their own rank, and may only hand out
 * roles below their own rank. That one rule replaces a pile of special cases:
 *
 *   - nobody can promote themselves (their own rank is never below itself);
 *   - a super administrator cannot appoint another super administrator, so the
 *     top of the ladder stays in the owner's hands;
 *   - the owner outranks everyone and can never be edited or deleted by anyone
 *     else, because no other rank is above OWNER.
 *
 * The gaps between the numbers are deliberate: a new tier can be slotted in
 * later without renumbering the existing ones.
 */
class RoleHierarchy
{
    /**
     * The owner is not a role — it is a flag on the account — but it takes part
     * in the same ladder, one step above every role that can be granted.
     */
    public const OWNER = 100;

    /** @var array<string, int> role name => rank */
    public const RANKS = [
        'super_admin' => 80,
        'admin' => 60,
        // An editor and a department administrator are peers: the same work,
        // one of them fenced to a single department. Equal ranks mean neither
        // can appoint or edit the other, which is exactly right.
        'editor' => 40,
        'department_admin' => 40,
    ];

    public static function rankOf(?string $role): int
    {
        return self::RANKS[$role] ?? 0;
    }

    /**
     * The role names someone of this rank is allowed to grant.
     *
     * @return array<int, string>
     */
    public static function grantableBelow(int $rank): array
    {
        return array_keys(array_filter(
            self::RANKS,
            fn (int $roleRank) => $roleRank < $rank
        ));
    }
}
