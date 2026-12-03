<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use RuntimeException;

class PasswordController extends Controller
{
    public function edit(): View
    {
        return view('auth.password');
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        $user = DB::transaction(function () use ($request, $validated): User {
            $user = User::query()->lockForUpdate()->findOrFail($request->user()->getKey());
            abort_unless($user->canSignIn(), 403);

            if (! User::hasSupportedPasswordFormat($validated['current_password'])
                || ! Hash::check($validated['current_password'], $user->password)) {
                throw ValidationException::withMessages([
                    'current_password' => 'Kata sandi saat ini salah.',
                ]);
            }

            $user->setPlainPassword($validated['password']);
            if (! $user->save()) {
                throw new RuntimeException('Kata sandi gagal disimpan.');
            }

            return $user;
        }, 3);

        Auth::guard('web')->setUser($user);
        $request->session()->regenerate(true);

        return to_route('password.edit')->with('success', 'Kata sandi berhasil diubah.');
    }
}
