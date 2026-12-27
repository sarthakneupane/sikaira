<?php

namespace App\Http\Controllers\Admin;

use App\Enums\RoleName;
use App\Http\Controllers\Controller;
use App\Models\RoleChangeLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $type = $request->query('type');

        $users = User::with('roles')
            ->when($type === 'students', fn (Builder $query) => $query->whereRelation('roles', 'name', RoleName::Student->value))
            ->when($type === 'administrators', fn (Builder $query) => $query->whereRelation('roles', 'name', '!=', RoleName::Student->value))
            ->orderBy('name')
            ->paginate(20);

        $title = match ($type) {
            'students' => 'Students',
            'administrators' => 'Administrators',
            default => 'Users',
        };

        return view('admin.users.index', ['users' => $users, 'title' => $title]);
    }

    public function show(User $user): View
    {
        return view('admin.users.show', [
            'user' => $user->load('roles'),
            'availableRoles' => array_filter(RoleName::cases(), fn (RoleName $role): bool => ! $user->hasRole($role->value)),
            'changes' => RoleChangeLog::with('actor')->whereBelongsTo($user)->latest('id')->limit(20)->get(),
        ]);
    }
}
