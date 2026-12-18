<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ActiveAccount
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $revision = $request->session()->get('account_revision', $user->revision);
        if (! $user->active || $revision != $user->revision) {
            auth()->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return $request->expectsJson() ? response()->json(['message' => 'Silakan masuk kembali.'], 401) : redirect('/login');
        }
        $request->session()->put('account_revision', $user->revision);

        return $next($request);
    }
}
