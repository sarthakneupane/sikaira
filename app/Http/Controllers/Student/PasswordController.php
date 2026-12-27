<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Http\Requests\Student\UpdatePasswordRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class PasswordController extends Controller
{
    public function __invoke(UpdatePasswordRequest $request): RedirectResponse
    {
        $password = $request->validated('password');

        $request->user()->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();

        // Other sessions still hold the old password hash, so "auth.session" signs them out.
        Auth::logoutOtherDevices($password);
        $request->session()->regenerate();

        return redirect()->route('student.profile.edit')->with('status', 'Password changed.');
    }
}
