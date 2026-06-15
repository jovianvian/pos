<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Services\ActivityLogger;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request, ActivityLogger $activityLogger)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (!Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()->withErrors(['email' => 'Email atau password salah.'])->withInput();
        }

        if (!Auth::user()->is_active) {
            Auth::logout();

            return back()->withErrors(['email' => 'Akun tidak aktif. Hubungi owner/admin.'])->withInput();
        }

        $request->session()->regenerate();
        Auth::user()->forceFill(['last_login_at' => now()])->save();
        $activityLogger->log('auth.login', ['email' => $credentials['email']], $request);

        return redirect()->route('dashboard');
    }

    public function logout(Request $request, ActivityLogger $activityLogger)
    {
        $activityLogger->log('auth.logout', [], $request);
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
