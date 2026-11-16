<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('profile.edit', ['user' => $request->user()]);
    }

    public function updateName(Request $request): RedirectResponse
    {
        $data = $request->validateWithBag('profile', [
            'name' => ['required', 'string', 'max:80'],
        ], [], ['name' => 'nama lengkap']);

        $request->user()->update($data);

        return back()->with('success', 'Profil diperbarui.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $data = $request->validateWithBag('password', [
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'max:128', 'confirmed'],
        ], [], ['current_password' => 'password lama', 'password' => 'password baru']);

        $user = $request->user();

        if (! Hash::check($data['current_password'], $user->password)) {
            return back()->withErrors(['current_password' => 'Password lama salah.'], 'password');
        }

        $user->update(['password' => $data['password']]);
        ActivityLog::record('PASSWORD_CHANGE', 'Mengganti password sendiri');

        return back()->with('success', 'Password berhasil diganti.');
    }
}
