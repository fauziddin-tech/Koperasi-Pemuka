<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'username' => ['required', 'string', 'max:100'],
            'password' => ['required', 'string'],
        ]);

        $credentials = ['username' => strtolower(trim($data['username'])), 'password' => $data['password'], 'is_active' => true];
        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()->withInput($request->only('username'))
                ->withErrors(['username' => 'Username atau password salah, atau akun tidak aktif.']);
        }
        $request->session()->regenerate();
        ActivityLog::catat('login', 'Login berhasil');

        return redirect()->intended(route('home'));
    }

    public function home(Request $request)
    {
        return $request->user()->isPengurus()
            ? redirect()->route('admin.dashboard')
            : redirect()->route('anggota.dashboard');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    public function editPassword()
    {
        return view('auth.password');
    }

    public function updatePassword(Request $request)
    {
        $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ], [], ['current_password' => 'password lama', 'password' => 'password baru']);

        $request->user()->update(['password' => $request->input('password')]);
        ActivityLog::catat('password', 'Mengganti password sendiri');

        return redirect()->route('home')->with('success', 'Password berhasil diganti.');
    }
}
