<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('menus', function (Blueprint $table) {
            if (! Schema::hasColumn('menus', 'menu_group')) {
                $table->string('menu_group', 64)->nullable()->after('menu_name');
            }
            if (! Schema::hasColumn('menus', 'route_name')) {
                $table->string('route_name', 120)->nullable()->after('menu_group');
            }
            if (! Schema::hasColumn('menus', 'icon')) {
                $table->string('icon', 64)->nullable()->after('route_name');
            }
        });

        $defaults = [
            'dashboard' => ['menu_group' => null, 'route_name' => 'dashboard', 'icon' => null, 'menu_order' => 1],
            'master_absensi' => ['menu_group' => 'master_data', 'route_name' => 'master-absensi.index', 'icon' => 'bi-calendar-check', 'menu_order' => 2],
            'kelas' => ['menu_group' => 'master_data', 'route_name' => 'kelas.index', 'icon' => 'bi-building', 'menu_order' => 3],
            'master_mapel' => ['menu_group' => 'master_data', 'route_name' => 'mapel.index', 'icon' => 'bi-book', 'menu_order' => 4],
            'master_user' => ['menu_group' => 'master_data', 'route_name' => 'master-user.index', 'icon' => 'bi-people', 'menu_order' => 5],
            'permohonan_izin' => ['menu_group' => 'perizinan', 'route_name' => 'izin.index', 'icon' => 'bi-envelope-paper', 'menu_order' => 6],
            'approve_izin' => ['menu_group' => 'perizinan', 'route_name' => 'approve-izin.index', 'icon' => 'bi-check2-square', 'menu_order' => 7],
            'auth_config' => ['menu_group' => 'admin_tools', 'route_name' => 'auth-config.index', 'icon' => 'bi-gear', 'menu_order' => 8],
            'user_group' => ['menu_group' => 'admin_tools', 'route_name' => 'user-group.index', 'icon' => 'bi-person-badge', 'menu_order' => 9],
            'audit_trail' => ['menu_group' => null, 'route_name' => 'audit-trail.index', 'icon' => null, 'menu_order' => 11],
        ];

        foreach ($defaults as $code => $attrs) {
            DB::table('menus')->where('menu_code', $code)->update($attrs);
        }

        $now = now();
        $settingMenu = DB::table('menus')->where('menu_code', 'setting_menu')->first();
        if (! $settingMenu) {
            $menuUid = (string) Str::uuid();
            DB::table('menus')->insert([
                'uid' => $menuUid,
                'menu_code' => 'setting_menu',
                'menu_name' => 'Setting Menu',
                'menu_group' => 'admin_tools',
                'route_name' => 'setting-menu.index',
                'icon' => 'bi-list-nested',
                'menu_order' => 10,
                'created_at' => $now,
                'updated_at' => $now,
                'is_delete' => false,
            ]);

            $adminGroup = DB::table('user_groups')->where('user_group', 'Administrator')->first();
            if ($adminGroup) {
                DB::table('role_accesses')->insert([
                    'uid' => (string) Str::uuid(),
                    'user_group_uid' => $adminGroup->uid,
                    'menu_uid' => $menuUid,
                    'can_access' => true,
                    'can_create' => true,
                    'can_read' => true,
                    'can_update' => true,
                    'can_delete' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                    'is_delete' => false,
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('menus', function (Blueprint $table) {
            $table->dropColumn(['menu_group', 'route_name', 'icon']);
        });
    }
};
