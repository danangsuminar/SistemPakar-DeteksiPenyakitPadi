<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    /**
     * Menampilkan halaman login untuk Admin (Pakar) dan Developer.
     */
    public function showLoginForm()
    {
        return view('auth.login');
    }

    /**
     * Memproses autentikasi berdasarkan username, password, dan role yang diizinkan.
     */
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'username' => 'required|string',
            'password' => 'required|string',
        ]);

        $authenticated = Auth::attempt([
            'username' => trim($credentials['username']),
            'password' => $credentials['password'],
            fn ($query) => $query->whereIn('role', ['admin', 'developer']),
        ]);

        if (! $authenticated) {
            return back()
                ->withInput($request->only('username'))
                ->withErrors([
                    'username' => 'Username atau password salah, atau akun tidak memiliki akses login.',
                ]);
        }

        $request->session()->regenerate();

        return redirect()->intended(route('admin.knowledge-base.index'))
            ->with('success', 'Berhasil masuk sebagai ' . Auth::user()->nama . ' (' . ucfirst(Auth::user()->role) . ').');
    }

    /**
     * Mengakhiri sesi login pengguna.
     */
    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')
            ->with('success', 'Anda telah berhasil keluar dari sistem.');
    }
}
