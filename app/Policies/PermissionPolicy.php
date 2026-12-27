<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Maps the standard abilities to "module.action" permissions.
 */
abstract class PermissionPolicy
{
    protected string $module;

    public function viewAny(User $user): bool
    {
        return $user->can("{$this->module}.view");
    }

    public function view(User $user, Model $model): bool
    {
        return $user->can("{$this->module}.view");
    }

    public function create(User $user): bool
    {
        return $user->can("{$this->module}.create");
    }

    public function update(User $user, Model $model): bool
    {
        return $user->can("{$this->module}.edit");
    }

    public function delete(User $user, Model $model): bool
    {
        return $user->can("{$this->module}.delete");
    }
}
