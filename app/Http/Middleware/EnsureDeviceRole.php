<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureDeviceRole
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return $request->expectsJson()
                ? response()->json(['message' => 'Unauthenticated.'], 401)
                : redirect()->route('login');
        }

        if (! $user->isDevice() && ! $user->isAdmin()) {
            return $request->expectsJson()
                ? response()->json(['message' => 'Khusus akun perangkat Kiosk.'], 403)
                : redirect()->route('v1.dashboard');
        }

        return $next($request);
    }
}
