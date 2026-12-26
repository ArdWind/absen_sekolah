<?php

namespace App\Http\Middleware;

use App\Models\Menu;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckPermission
{
    private const ROUTE_PREFIX_TO_MENU = [
        'dashboard' => 'dashboard',
        'dashboard.' => 'dashboard',
        'master-absensi.' => 'master_absensi',
        'kelas.' => 'kelas',
        'mapel.' => 'master_mapel',
        'jadwal.' => 'master_jadwal',
        'izin.' => 'permohonan_izin',
        'approve-izin.' => 'approve_izin',
        'master-user.' => 'master_user',
        'auth-config.' => 'auth_config',
        'user-group.' => 'user_group',
        'role-access.' => 'auth_config',
        'setting-menu.' => 'setting_menu',
        'audit-trail.' => 'audit_trail',
    ];

    public function handle(Request $request, Closure $next, ?string $menuCode = null, ?string $action = null): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route('login');
        }

        if ($user->isDevice()) {
            return redirect()->route('v1.kiosk.index');
        }

        $routeName = $request->route()?->getName() ?? '';
        $normalizedName = str_starts_with($routeName, 'v1.') ? substr($routeName, 3) : $routeName;
        $menuCode = $menuCode ?: $this->resolveMenuCode($normalizedName, $routeName);
        $action = $action ?: $this->resolveAction($request, $normalizedName);

        if ($menuCode && ! $user->hasPermission($menuCode, $action)) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Anda tidak mempunyai akses ke halaman ini.'], 403);
            }

            abort(403, 'Anda tidak mempunyai akses ke halaman ini.');
        }

        return $next($request);
    }

    private function resolveMenuCode(string $normalizedName, string $fullRouteName): ?string
    {
        if ($normalizedName === '') {
            return null;
        }

        foreach (self::ROUTE_PREFIX_TO_MENU as $prefix => $code) {
            if ($normalizedName === $prefix || str_starts_with($normalizedName, $prefix)) {
                return $code;
            }
        }

        return Menu::where('route_name', $fullRouteName)
            ->orWhere('route_name', $normalizedName)
            ->value('menu_code');
    }

    private function resolveAction(Request $request, string $routeName): string
    {
        $method = strtoupper($request->method());

        if ($method === 'DELETE') {
            return 'delete';
        }
        if (in_array($method, ['PUT', 'PATCH'], true)) {
            return 'update';
        }
        if ($method === 'POST') {
            if (preg_match('/\.(approve|reject|reorder|reset-face|regenerate-qr|test-|update)/', $routeName)) {
                return 'update';
            }

            return 'create';
        }
        if (preg_match('/\.(rekap|cetak|export-csv|export-pdf|lampiran|qr-card)$/', $routeName)) {
            return 'read';
        }

        return 'access';
    }
}
