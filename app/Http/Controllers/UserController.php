<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(): View
    {
        return view('users.index', [
            'users' => User::orderByDesc('is_active')->orderBy('role')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge(['username' => Str::lower(trim((string) $request->input('username')))]);

        $data = $request->validateWithBag('user', [
            'name' => ['required', 'string', 'max:80'],
            'username' => ['required', 'regex:/^[a-z0-9_.-]{3,32}$/', 'unique:users,username'],
            'password' => ['required', 'string', 'min:8', 'max:128'],
            'role' => ['required', 'in:admin,kasir'],
        ], [
            'username.regex' => 'Username 3–32 karakter: huruf kecil, angka, _ . -',
        ], ['name' => 'nama lengkap', 'username' => 'username', 'password' => 'password']);

        $user = User::create($data + ['is_active' => true]);
        ActivityLog::record('USER_CREATE', "{$user->username} ({$user->role})");

        return back()->with('success', "Akun \"{$user->username}\" dibuat.");
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $data = $request->validateWithBag('user', [
            'name' => ['required', 'string', 'max:80'],
            'role' => ['required', 'in:admin,kasir'],
            'password' => ['nullable', 'string', 'min:8', 'max:128'],
        ], [], ['name' => 'nama lengkap', 'password' => 'password']);

        $isActive = $request->boolean('is_active');
        $isSelf = $user->id === $request->user()->id;

        if ($isSelf && ($data['role'] !== 'admin' || ! $isActive)) {
            return back()->with('error', 'Anda tidak bisa menurunkan peran atau menonaktifkan akun sendiri.');
        }

        $losesAdmin = $user->role === 'admin' && $user->is_active && ($data['role'] !== 'admin' || ! $isActive);
        if ($losesAdmin && User::activeAdminCount() <= 1) {
            return back()->with('error', 'Sistem harus punya minimal 1 admin aktif.');
        }

        $user->fill([
            'name' => $data['name'],
            'role' => $data['role'],
            'is_active' => $isActive,
        ]);
        if (! empty($data['password'])) {
            $user->password = $data['password'];
        }
        $user->save();

        ActivityLog::record('USER_UPDATE', "{$user->username} ({$user->role}, ".($isActive ? 'aktif' : 'nonaktif').')'.(! empty($data['password']) ? ' + reset password' : ''));

        return back()->with('success', "Akun \"{$user->username}\" diperbarui.");
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->id === $request->user()->id) {
            return back()->with('error', 'Tidak bisa menghapus akun sendiri.');
        }

        if ($user->role === 'admin' && $user->is_active && User::activeAdminCount() <= 1) {
            return back()->with('error', 'Tidak boleh menghapus admin aktif terakhir.');
        }

        $username = $user->username;
        $user->delete(); // transaksi lama tetap ada (kasir tertulis "-")
        ActivityLog::record('USER_DELETE', $username);

        return back()->with('success', "Akun \"{$username}\" dihapus.");
    }
}
