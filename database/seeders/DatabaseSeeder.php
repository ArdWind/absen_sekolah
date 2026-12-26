<?php

namespace Database\Seeders;

use App\Models\AuthConfig;
use App\Models\Kelas;
use App\Models\MasterAbsensi;
use App\Models\MasterUser;
use App\Models\Menu;
use App\Models\RoleAccess;
use App\Models\UserGroup;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        AuthConfig::current();

        $menus = [
            ['menu_code' => 'dashboard', 'menu_name' => 'Dashboard', 'menu_group' => null, 'route_name' => 'v1.dashboard', 'icon' => null, 'menu_order' => 1],
            ['menu_code' => 'master_absensi', 'menu_name' => 'Master Absensi & Rekap', 'menu_group' => 'master_data', 'route_name' => 'v1.master-absensi.index', 'icon' => 'bi-calendar-check', 'menu_order' => 2],
            ['menu_code' => 'kelas', 'menu_name' => 'Master Kelas', 'menu_group' => 'master_data', 'route_name' => 'v1.kelas.index', 'icon' => 'bi-building', 'menu_order' => 3],
            ['menu_code' => 'master_mapel', 'menu_name' => 'Master Mapel', 'menu_group' => 'master_data', 'route_name' => 'v1.mapel.index', 'icon' => 'bi-book', 'menu_order' => 4],
            ['menu_code' => 'master_user', 'menu_name' => 'Master User', 'menu_group' => 'master_data', 'route_name' => 'v1.master-user.index', 'icon' => 'bi-people', 'menu_order' => 5],
            ['menu_code' => 'permohonan_izin', 'menu_name' => 'Ajukan Izin', 'menu_group' => 'perizinan', 'route_name' => 'v1.izin.index', 'icon' => 'bi-envelope-paper', 'menu_order' => 6],
            ['menu_code' => 'approve_izin', 'menu_name' => 'Approve Izin', 'menu_group' => 'perizinan', 'route_name' => 'v1.approve-izin.index', 'icon' => 'bi-check2-square', 'menu_order' => 7],
            ['menu_code' => 'auth_config', 'menu_name' => 'General Config', 'menu_group' => 'admin_tools', 'route_name' => 'v1.auth-config.index', 'icon' => 'bi-gear', 'menu_order' => 8],
            ['menu_code' => 'user_group', 'menu_name' => 'User Group', 'menu_group' => 'admin_tools', 'route_name' => 'v1.user-group.index', 'icon' => 'bi-person-badge', 'menu_order' => 9],
            ['menu_code' => 'setting_menu', 'menu_name' => 'Setting Menu', 'menu_group' => 'admin_tools', 'route_name' => 'v1.setting-menu.index', 'icon' => 'bi-list-nested', 'menu_order' => 10],
            ['menu_code' => 'audit_trail', 'menu_name' => 'Audit Trail', 'menu_group' => null, 'route_name' => 'v1.audit-trail.index', 'icon' => null, 'menu_order' => 11],
        ];

        $menuModels = [];
        foreach ($menus as $m) {
            $menuModels[$m['menu_code']] = Menu::firstOrCreate(
                ['menu_code' => $m['menu_code']],
                $m
            );
        }

        $adminGroup = UserGroup::firstOrCreate(['user_group' => 'Administrator'], [
            'is_admin_group' => true,
            'is_device_group' => false,
        ]);
        $deviceGroup = UserGroup::firstOrCreate(['user_group' => 'Device'], [
            'is_admin_group' => false,
            'is_device_group' => true,
        ]);
        $guruGroup = UserGroup::firstOrCreate(['user_group' => 'Guru'], [
            'is_admin_group' => false,
            'is_device_group' => false,
        ]);
        $tuGroup = UserGroup::firstOrCreate(['user_group' => 'TU'], [
            'is_admin_group' => false,
            'is_device_group' => false,
        ]);
        $waliGroup = UserGroup::firstOrCreate(['user_group' => 'Wali Kelas'], [
            'is_admin_group' => false,
            'is_device_group' => false,
        ]);
        $kepsekGroup = UserGroup::firstOrCreate(['user_group' => 'Kepala Sekolah'], [
            'is_admin_group' => false,
            'is_device_group' => false,
        ]);
        $muridGroup = UserGroup::firstOrCreate(['user_group' => 'Murid'], [
            'is_admin_group' => false,
            'is_device_group' => false,
        ]);

        $grant = function (UserGroup $group, string $code, bool $c, bool $r, bool $u, bool $d) use ($menuModels) {
            RoleAccess::updateOrCreate(
                ['user_group_uid' => $group->uid, 'menu_uid' => $menuModels[$code]->uid],
                [
                    'can_access' => true,
                    'can_create' => $c,
                    'can_read' => $r,
                    'can_update' => $u,
                    'can_delete' => $d,
                ]
            );
        };

        // TU
        $grant($tuGroup, 'dashboard', false, true, false, false);
        $grant($tuGroup, 'master_absensi', true, true, true, true);
        $grant($tuGroup, 'kelas', true, true, true, true);
        $grant($tuGroup, 'master_mapel', true, true, true, true);
        $grant($tuGroup, 'permohonan_izin', true, true, true, true);
        $grant($tuGroup, 'approve_izin', false, true, true, false);
        $grant($tuGroup, 'master_user', true, true, true, true);

        // Guru
        $grant($guruGroup, 'dashboard', false, true, false, false);
        $grant($guruGroup, 'master_absensi', false, true, false, false);
        $grant($guruGroup, 'master_mapel', false, true, false, false);
        $grant($guruGroup, 'permohonan_izin', true, true, false, false);

        // Wali Kelas
        $grant($waliGroup, 'dashboard', false, true, false, false);
        $grant($waliGroup, 'master_absensi', false, true, true, false);
        $grant($waliGroup, 'master_mapel', false, true, false, false);
        $grant($waliGroup, 'permohonan_izin', true, true, true, false);
        $grant($waliGroup, 'approve_izin', false, true, true, false);

        // Kepala Sekolah
        $grant($kepsekGroup, 'dashboard', false, true, false, false);
        $grant($kepsekGroup, 'master_absensi', false, true, false, false);
        $grant($kepsekGroup, 'master_mapel', false, true, false, false);
        $grant($kepsekGroup, 'permohonan_izin', false, true, true, false);
        $grant($kepsekGroup, 'approve_izin', false, true, true, false);
        $grant($kepsekGroup, 'master_user', false, true, false, false);
        $grant($kepsekGroup, 'audit_trail', false, true, false, false);

        // Murid
        $grant($muridGroup, 'dashboard', false, true, false, false);
        $grant($muridGroup, 'master_absensi', false, true, false, false);
        $grant($muridGroup, 'permohonan_izin', true, true, false, false);

        // Sample Kelas
        $kelasX = Kelas::firstOrCreate(['nama_kelas' => 'X', 'jurusan' => 'TKJ'], ['wali_kelas' => 'Ibu Yeni']);
        Kelas::firstOrCreate(['nama_kelas' => 'XI', 'jurusan' => 'TKR'], ['wali_kelas' => 'Bapak Alvin']);
        Kelas::firstOrCreate(['nama_kelas' => 'XII', 'jurusan' => 'AKL'], ['wali_kelas' => 'Ibu Lina']);

        // Default Users
        MasterUser::firstOrCreate(['nomer_induk' => 'admin'], [
            'user_group_uid' => $adminGroup->uid,
            'nama_lengkap' => 'Administrator',
            'password' => Hash::make('admin123'),
            'id_qr' => 'QR-ADMIN-0001',
            'notif_mail' => 'admin@sekolah.sch.id',
        ]);

        MasterUser::firstOrCreate(['nomer_induk' => 'kiosk01'], [
            'user_group_uid' => $deviceGroup->uid,
            'nama_lengkap' => 'Kiosk Gerbang Utama',
            'password' => Hash::make('kiosk123'),
            'id_qr' => 'QR-KIOSK-0001',
        ]);

        MasterUser::firstOrCreate(['nomer_induk' => 'guru01'], [
            'user_group_uid' => $guruGroup->uid,
            'nama_lengkap' => 'Bapak Budi (Guru Produktif)',
            'jenis_kelamin' => 'L',
            'password' => Hash::make('guru123'),
            'id_qr' => 'QR-GURU-0001',
        ]);

        MasterUser::firstOrCreate(['nomer_induk' => 'tu'], [
            'user_group_uid' => $tuGroup->uid,
            'nama_lengkap' => 'Tata Usaha',
            'password' => Hash::make('tu123'),
            'id_qr' => 'QR-TU-0001',
        ]);

        MasterUser::firstOrCreate(['nomer_induk' => 'wali'], [
            'user_group_uid' => $waliGroup->uid,
            'kelas_uid' => $kelasX->uid,
            'nama_lengkap' => 'Ibu Yeni (Wali Kelas X TKJ)',
            'jenis_kelamin' => 'P',
            'password' => Hash::make('wali123'),
            'id_qr' => 'QR-WALI-0001',
        ]);

        MasterUser::firstOrCreate(['nomer_induk' => 'kepsek'], [
            'user_group_uid' => $kepsekGroup->uid,
            'nama_lengkap' => 'Kepala Sekolah',
            'password' => Hash::make('kepsek123'),
            'id_qr' => 'QR-KEPSEK-0001',
        ]);

        $siswa = MasterUser::firstOrCreate(['nomer_induk' => '252610002'], [
            'user_group_uid' => $muridGroup->uid,
            'kelas_uid' => $kelasX->uid,
            'nama_lengkap' => 'ADINDA KAYA DEWI',
            'jenis_kelamin' => 'P',
            'password' => Hash::make('siswa123'),
            'id_qr' => 'QR-252610002',
            'notif_mail' => 'adinda@sekolah.sch.id',
        ]);

        MasterAbsensi::firstOrCreate(
            ['nomer_induk' => $siswa->nomer_induk, 'tanggal' => now()->toDateString()],
            [
                'absen_via' => 'qr',
                'jam_masuk' => '06:55:00',
                'status' => 'Hadir',
                'time_stamp' => now()->setTime(6, 55, 0),
                'keterangan' => 'Data awal migrasi',
            ]
        );
    }
}
