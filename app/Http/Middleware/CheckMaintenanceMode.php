<?php

namespace App\Http\Middleware;

use App\Models\AuthConfig;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckMaintenanceMode
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->is('login', 'logout', 'up')) {
            return $next($request);
        }

        $user = $request->user();
        if (! $user || $user->isAdmin()) {
            return $next($request);
        }

        $config = AuthConfig::current();
        if ($config->is_maintenance) {
            $message = $config->maintenance_message ?: 'Sistem sedang dalam pemeliharaan oleh Administrator. Silakan coba beberapa saat lagi.';

            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'message' => $message,
                    'maintenance' => true,
                ], 503);
            }

            return response()->view('errors.maintenance', [
                'message' => $message,
            ], 503);
        }

        return $next($request);
    }
}
