<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View|RedirectResponse
    {
        if (Auth::guard('organizer')->check()) {
            return redirect()->route('admin.events.index');
        }

        return view('admin.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = [
            'email' => (string) $request->input('email', ''),
            'password' => (string) $request->input('password', ''),
        ];

        if (Auth::guard('organizer')->attempt($credentials)) {
            $request->session()->regenerate();

            return redirect()->route('admin.events.index');
        }

        return back()
            ->withInput($request->only('email'))
            ->with('error', 'Email or password not correct');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('organizer')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
