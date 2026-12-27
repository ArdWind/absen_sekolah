<?php

namespace App\Providers;

use App\Models\Menu;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        if (
            str_starts_with(strtolower((string) config('app.url')), 'https://')
            || str_contains(strtolower((string) request()->header('x-forwarded-proto')), 'https')
            || request()->isSecure()
        ) {
            URL::forceScheme('https');
        }

        Paginator::useBootstrapFive();

        Blade::if('canMenu', function (string $menuCode, string $action = 'access') {
            $user = Auth::user();

            return $user && $user->hasPermission($menuCode, $action);
        });

        View::composer('layouts.app', function ($view) {
            $user = Auth::user();
            $menus = collect();

            if ($user && ! $user->isDevice()) {
                $menus = Menu::orderBy('menu_order')->get()->filter(
                    fn (Menu $menu) => $user->hasPermission($menu->menu_code, 'access')
                );
            }

            $view->with('sidebarMenus', $menus);
        });
    }
}
