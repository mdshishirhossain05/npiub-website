<?php

namespace App\Policies;

use App\Models\User;

/**
 * Who may do what to a staff account.
 *
 * These rules are the real protection — hiding a button in the panel is not.
 * Every check here runs on the server, so a crafted request cannot delete the
 * owner or quietly promote someone to super administrator.
 *
 * Everything below rests on one rule: you may only act on an account that
 * ranks *strictly below* your own (App\Support\RoleHierarchy). That single
 * comparison is what stops a super administrator appointing a peer, editing
 * the owner, or promoting themselves.
 *
 * Note: super_admin normally short-circuits every gate via Gate::before in
 * AppServiceProvider. That bypass is deliberately switched off for User
 * abilities, so the rules below always apply.
 */
class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('manage_users');
    }

    public function view(User $user, User $target): bool
    {
        return $user->can('manage_users');
    }

    /**
     * There is no point offering "New user" to someone who has nobody they are
     * allowed to appoint, so the button disappears for them entirely.
     */
    public function create(User $user): bool
    {
        return $user->can('manage_users') && $user->grantableRoles() !== [];
    }

    /**
     * Anyone with the permission may correct their own row; beyond that you may
     * only edit accounts below your own rank. That keeps the owner editable by
     * the owner alone, and stops administrators rewriting each other.
     */
    public function update(User $user, User $target): bool
    {
        if (! $user->can('manage_users')) {
            return false;
        }

        return $user->is($target) || $user->outranks($target);
    }

    /**
     * Nobody may delete the owner, and nobody may delete themselves — losing
     * your own access by accident is not a recoverable mistake from here.
     */
    public function delete(User $user, User $target): bool
    {
        if ($target->isOwner() || $user->is($target)) {
            return false;
        }

        if (! $user->can('manage_users')) {
            return false;
        }

        return $user->outranks($target);
    }

    public function restore(User $user, User $target): bool
    {
        return $this->update($user, $target);
    }

    public function forceDelete(User $user, User $target): bool
    {
        return $this->delete($user, $target);
    }

    /**
     * Handing the site over. Only the current owner may do this, and only to an
     * existing super administrator — so ownership can never land on an account
     * that was not already trusted with full access.
     */
    public function transferOwnership(User $user, User $target): bool
    {
        return $user->isOwner()
            && ! $target->isOwner()
            && $target->isSuperAdmin()
            && $target->is_active;
    }
}
