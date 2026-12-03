<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureActiveUser
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $version = $request->session()->get(User::SESSION_VERSION_KEY);
        if ($user->canSignIn() && is_int($version) && $version === $user->session_version) {
            return $next($request);
        }

        Auth::guard('web')->logoutCurrentDevice();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Sesi akun sudah tidak berlaku.'], 401);
        }

        return to_route('login')->withErrors(['email' => 'Sesi akun sudah tidak berlaku.']);
    }
}
