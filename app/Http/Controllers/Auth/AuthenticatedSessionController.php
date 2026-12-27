<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();
        $request->session()->regenerate();

        $home = $request->user()->homeRoute();
        $area = Str::before($home, '.');
        $intended = $request->session()->pull('url.intended');

        // Follow the intended URL only inside the user's own area, otherwise they would hit a 403.
        if ($intended && Str::startsWith(ltrim((string) parse_url($intended, PHP_URL_PATH), '/'), $area.'/')) {
            return redirect()->to($intended);
        }

        return redirect()->route($home);
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
