<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Member;
use App\Models\User;
use App\Services\MemberAccountService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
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
            'password' => ['required', 'string', 'max:200'],
        ], [], ['username' => 'No. HP / username', 'password' => 'PIN / password']);

        $user = $this->cariUser($data['username']);
        $key = 'login|'.($user?->id ?? Str::lower(trim($data['username'])));

        if (RateLimiter::tooManyAttempts($key, 5)) {
            $menit = (int) ceil(RateLimiter::availableIn($key) / 60);

            return back()->withInput($request->only('username'))
                ->withErrors(['username' => "Terlalu banyak percobaan salah. Akun dikunci sementara, coba lagi dalam {$menit} menit."]);
        }

        if (! $user || ! $user->is_active || ! Hash::check($data['password'], $user->password)) {
            RateLimiter::hit($key, 15 * 60);
            $sisa = RateLimiter::remaining($key, 5);

            return back()->withInput($request->only('username'))
                ->withErrors(['username' => 'No. HP / username atau PIN / password salah'.($sisa > 0 && $sisa < 3 ? " (sisa {$sisa} percobaan)" : '').'.']);
        }

        RateLimiter::clear($key);
        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();
        ActivityLog::catat('login', 'Login berhasil');

        return redirect()->intended(route('home'));
    }

    /** Cari akun dari No. HP (format apa pun), username pengurus, atau No. Anggota. */
    private function cariUser(string $input): ?User
    {
        $input = trim($input);
        if ($phone = MemberAccountService::canonicalPhone($input)) {
            if ($u = User::where('username', $phone)->first()) {
                return $u;
            }
        }
        if ($u = User::where('username', Str::lower($input))->first()) {
            return $u;
        }
        $member = Member::whereRaw('LOWER(no_anggota) = ?', [Str::lower($input)])->whereNotNull('user_id')->first();

        return $member?->user;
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

    public function editPassword(Request $request)
    {
        return view('auth.password', ['pin' => $request->user()->role === 'anggota']);
    }

    public function updatePassword(Request $request)
    {
        $user = $request->user();
        if ($user->role === 'anggota') {
            $request->validate([
                'current_password' => ['required', 'current_password'],
                'password' => ['required', 'digits:6', 'confirmed'],
            ], ['password.digits' => 'PIN harus 6 angka.'], ['current_password' => 'PIN lama', 'password' => 'PIN baru']);
            if (MemberAccountService::isWeakPin($request->input('password'))) {
                return back()->withErrors(['password' => 'PIN terlalu mudah ditebak (mis. 123456 atau 111111). Pilih kombinasi lain.']);
            }
        } else {
            $request->validate([
                'current_password' => ['required', 'current_password'],
                'password' => ['required', 'confirmed', Password::min(8)],
            ], [], ['current_password' => 'password lama', 'password' => 'password baru']);
        }

        $user->update(['password' => $request->input('password')]);
        ActivityLog::catat('password', $user->role === 'anggota' ? 'Mengganti PIN sendiri' : 'Mengganti password sendiri');

        return redirect()->route('home')->with('success', $user->role === 'anggota' ? 'PIN berhasil diganti.' : 'Password berhasil diganti.');
    }
}
