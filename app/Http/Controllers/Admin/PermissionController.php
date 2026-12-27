<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\View\View;
use Spatie\Permission\Models\Permission;

class PermissionController extends Controller
{
    public function __invoke(): View
    {
        return view('admin.permissions.index', ['permissions' => Permission::with('roles')->orderBy('name')->get()]);
    }
}
