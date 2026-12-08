<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    // Menampilkan halaman form login
    public function showLogin()
    {
        // kalau sudah login, tidak perlu lihat form lagi
        if (Auth::check()) {
            return redirect()->route('admin.dashboard');
        }

        return view('auth.login');
    }

    // Memproses form login
    public function login(Request $request)
    {
        // 1. validasi input
        $credentials = $request->validate([
            'email'    => ['required', 'email'],
            'password' => ['required'],
        ], [
            'email.required'    => 'Email wajib diisi.',
            'email.email'       => 'Format email tidak valid.',
            'password.required' => 'Password wajib diisi.',
        ]);

        // 2. cocokkan dengan tabel users (password dibandingkan dalam bentuk hash)
        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            // 3. ganti ID session demi keamanan
            $request->session()->regenerate();

            // 4. kembali ke halaman yang tadi dituju, atau ke dashboard
            return redirect()->intended(route('admin.dashboard'));
        }

        // gagal: kembali ke form dengan pesan error
        return back()
            ->withErrors(['email' => 'Email atau password salah.'])
            ->onlyInput('email');
    }

    // Logout
    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();      // hapus session lama
        $request->session()->regenerateToken(); // buat token CSRF baru

        return redirect()->route('login');
    }
}
