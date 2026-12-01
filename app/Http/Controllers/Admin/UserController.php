<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/** Akun pengurus (admin & bendahara). Akun anggota dikelola dari halaman anggota. */
class UserController extends Controller
{
    public function index()
    {
        return view('admin.users.index', ['users' => User::whereIn('role', ['admin', 'bendahara'])->orderBy('name')->get()]);
    }

    public function store(Request $request)
    {
        $request->merge(['username' => strtolower(trim((string) $request->input('username')))]);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'alpha_dash', 'max:50', 'unique:users,username'],
            'role' => ['required', Rule::in(['admin', 'bendahara'])],
            'password' => ['required', Password::min(8)],
        ]);
        $user = User::create($data);
        ActivityLog::catat('pengguna.tambah', "Akun pengurus {$user->username} ({$user->role}) dibuat");

        return back()->with('success', 'Akun pengurus dibuat.');
    }

    public function update(Request $request, User $user)
    {
        abort_unless($user->isPengurus(), 404);
        $data = $request->validate([
            'role' => ['required', Rule::in(['admin', 'bendahara'])],
            'is_active' => ['required', 'boolean'],
            'password' => ['nullable', Password::min(8)],
        ]);
        if ($user->id === $request->user()->id && ($data['role'] !== 'admin' || ! $data['is_active'])) {
            return back()->with('error', 'Anda tidak bisa menonaktifkan / menurunkan peran akun sendiri.');
        }
        if (empty($data['password'])) {
            unset($data['password']);
        }
        $user->update($data);
        if (isset($data['password'])) {
            \App\Support\LoginGuard::bukaKunci($user);
        }
        ActivityLog::catat('pengguna.ubah', "Akun pengurus {$user->username} diubah");

        return back()->with('success', 'Akun pengurus diperbarui.');
    }

    public function logs()
    {
        return view('admin.users.logs', ['logs' => \App\Models\ActivityLog::with('user')->latest('id')->paginate(50)]);
    }
}
