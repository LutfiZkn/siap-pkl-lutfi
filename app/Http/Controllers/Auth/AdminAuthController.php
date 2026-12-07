<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use App\Models\User;
use App\Models\AuditLog;

class AdminAuthController extends Controller
{
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'username' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('username', $credentials['username'])->first();

        // 1. Periksa username dan password
        if (!$user || !Hash::check($credentials['password'], $user->password)) {
            return back()
                ->withErrors(['username' => 'Username atau Password salah.'])
                ->onlyInput('username');
        }

        // 2. Periksa role
        if (!in_array($user->role, ['admin_instansi', 'super_admin'])) {
            return back()
                ->withErrors(['username' => 'Akun tidak memiliki akses admin.'])
                ->onlyInput('username');
        }

        // 3. Periksa status akun
        if (!$user->is_active) {
            return back()
                ->withErrors(['username' => 'Akun Anda sedang dinonaktifkan. Hubungi Super Admin.'])
                ->onlyInput('username');
        }

        Auth::login($user);
        $request->session()->regenerate();

        AuditLog::record(
            'admin_login',
            'Login berhasil sebagai ' . $user->role
        );

        return redirect()->intended(route('admin.dashboard'));
    }

    public function logout(Request $request)
    {
        AuditLog::record(
            'admin_logout',
            'Logout dari akun admin'
        );

        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}
