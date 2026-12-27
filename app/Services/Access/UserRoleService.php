<?php

namespace App\Services\Access;

use App\Enums\RoleName;
use App\Models\RoleChangeLog;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;

/**
 * The way to change a user's roles: authorizes, protects the last super admin and records who did it.
 */
class UserRoleService
{
    /**
     * @throws AuthorizationException
     */
    public function assign(User $actor, User $target, RoleName $role): void
    {
        Gate::forUser($actor)->authorize('assignRoles', $target);

        DB::transaction(function () use ($actor, $target, $role): void {
            $target = User::whereKey($target->id)->lockForUpdate()->firstOrFail();

            if ($target->hasRole($role->value)) {
                return;
            }

            $target->assignRole($role->value);
            $this->record($actor, $target, $role, 'assigned');
        });
    }

    /**
     * @throws AuthorizationException
     */
    public function remove(User $actor, User $target, RoleName $role): void
    {
        Gate::forUser($actor)->authorize('assignRoles', $target);

        DB::transaction(function () use ($actor, $target, $role): void {
            if ($role === RoleName::SuperAdmin) {
                // Serializes concurrent removals so two cannot each see "one other admin left".
                Role::where('name', $role->value)->lockForUpdate()->first();
            }

            $target = User::whereKey($target->id)->lockForUpdate()->firstOrFail();

            if (! $target->hasRole($role->value)) {
                return;
            }

            if ($role === RoleName::SuperAdmin && User::role($role->value)->count() <= 1) {
                throw ValidationException::withMessages(['role' => 'The last super admin cannot be removed.']);
            }

            $target->removeRole($role->value);
            $this->record($actor, $target, $role, 'removed');
        });
    }

    private function record(User $actor, User $target, RoleName $role, string $action): void
    {
        RoleChangeLog::create(['actor_id' => $actor->id, 'user_id' => $target->id, 'role' => $role->value, 'action' => $action]);
    }
}
