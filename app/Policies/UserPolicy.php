<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('users.view');
    }

    public function view(User $user, User $target): bool
    {
        return $user->can('users.view');
    }

    /**
     * Nobody changes their own roles, and only holders of permissions.assign change anyone's.
     */
    public function assignRoles(User $user, User $target): bool
    {
        return $user->can('permissions.assign') && ! $user->is($target);
    }
}
