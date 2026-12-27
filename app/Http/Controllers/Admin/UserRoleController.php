<?php

namespace App\Http\Controllers\Admin;

use App\Enums\RoleName;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Access\UserRoleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class UserRoleController extends Controller
{
    public function __construct(private UserRoleService $roles) {}

    public function store(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate(['role' => ['required', Rule::enum(RoleName::class)]]);

        $this->roles->assign($request->user(), $user, RoleName::from($data['role']));

        return redirect()->route('admin.users.show', $user)->with('status', 'Role assigned.');
    }

    public function destroy(Request $request, User $user, RoleName $role): RedirectResponse
    {
        $this->roles->remove($request->user(), $user, $role);

        return redirect()->route('admin.users.show', $user)->with('status', 'Role removed.');
    }
}
