<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $menus = DB::table('menus')->whereNotNull('route_name')->get();
        foreach ($menus as $menu) {
            if ($menu->route_name !== '' && ! str_starts_with($menu->route_name, 'v1.')) {
                DB::table('menus')->where('uid', $menu->uid)->update([
                    'route_name' => 'v1.'.$menu->route_name,
                ]);
            }
        }
    }

    public function down(): void
    {
        $menus = DB::table('menus')->whereNotNull('route_name')->get();
        foreach ($menus as $menu) {
            if (str_starts_with($menu->route_name, 'v1.')) {
                DB::table('menus')->where('uid', $menu->uid)->update([
                    'route_name' => substr($menu->route_name, 3),
                ]);
            }
        }
    }
};
