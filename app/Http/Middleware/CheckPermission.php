<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckPermission
{
    public function handle(Request $request, Closure $next, string $menuCode, string $action = 'access'): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route('login');
        }

        if ($user->isDevice()) {
            return redirect()->route('kiosk.index');
        }

        if (! $user->hasPermission($menuCode, $action)) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Akses ditolak untuk menu/aksi ini.'], 403);
            }

            abort(403, 'Anda tidak memiliki hak akses untuk halaman atau aksi ini.');
        }

        return $next($request);
    }
}
