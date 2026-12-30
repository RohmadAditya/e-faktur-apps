<?php

namespace App\Http\Controllers;

use App\Http\Requests\PasswordUpdateRequest;
use App\Http\Requests\ProfileUpdateRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('profile.edit', [
            'user' => $request->user(),
        ]);
    }

    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $request->user()->fill($request->validated())->save();

        return redirect()
            ->route('profile.edit')
            ->with('status', 'Profil akun berhasil diperbarui.');
    }

    public function updatePassword(PasswordUpdateRequest $request): RedirectResponse
    {
        $user = $request->user();

        $user->forceFill([
            'password' => (string) $request->validated('password'),
            'remember_token' => Str::random(60),
        ])->save();

        // Keep current session valid while AuthenticateSession invalidates all other devices.
        $request->session()->put(
            'password_hash_'.Auth::getDefaultDriver(),
            $user->getAuthPassword()
        );
        $request->session()->regenerate();

        return redirect()
            ->route('profile.edit')
            ->with('status', 'Password akun berhasil diubah. Sesi di perangkat lain telah dikeluarkan.');
    }
}
