<?php

namespace Database\Seeders;

use App\Models\AuthConfig;
use App\Models\JadwalKelas;
use App\Models\Kelas;
use App\Models\Mapel;
use App\Models\MasterAbsensi;
use App\Models\MasterUser;
use App\Models\Menu;
use App\Models\RoleAccess;
use App\Models\UserGroup;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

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
            ['menu_code' => 'master_jadwal', 'menu_name' => 'Master Jadwal', 'menu_group' => 'master_data', 'route_name' => 'v1.jadwal.index', 'icon' => 'bi-calendar3', 'menu_order' => 5],
            ['menu_code' => 'permohonan_izin', 'menu_name' => 'Ajukan Izin', 'menu_group' => 'perizinan', 'route_name' => 'v1.izin.index', 'icon' => 'bi-envelope-paper', 'menu_order' => 6],
            ['menu_code' => 'approve_izin', 'menu_name' => 'Approve Izin', 'menu_group' => 'perizinan', 'route_name' => 'v1.approve-izin.index', 'icon' => 'bi-check2-square', 'menu_order' => 7],
            ['menu_code' => 'auth_config', 'menu_name' => 'General Config', 'menu_group' => 'admin_tools', 'route_name' => 'v1.auth-config.index', 'icon' => 'bi-gear', 'menu_order' => 8],
            ['menu_code' => 'master_user', 'menu_name' => 'Master User', 'menu_group' => 'admin_tools', 'route_name' => 'v1.master-user.index', 'icon' => 'bi-people', 'menu_order' => 9],
            ['menu_code' => 'user_group', 'menu_name' => 'User Group', 'menu_group' => 'admin_tools', 'route_name' => 'v1.user-group.index', 'icon' => 'bi-person-badge', 'menu_order' => 10],
            ['menu_code' => 'setting_menu', 'menu_name' => 'Setting Menu', 'menu_group' => 'admin_tools', 'route_name' => 'v1.setting-menu.index', 'icon' => 'bi-list-nested', 'menu_order' => 11],
            ['menu_code' => 'audit_trail', 'menu_name' => 'Audit Trail', 'menu_group' => null, 'route_name' => 'v1.audit-trail.index', 'icon' => null, 'menu_order' => 12],
        ];

        $menuModels = [];
        foreach ($menus as $m) {
            $menuModels[$m['menu_code']] = Menu::firstOrCreate(
                ['menu_code' => $m['menu_code']],
                $m
            );
        }

        $adminGroup = UserGroup::firstOrCreate(['user_group' => 'Administrator'], ['is_admin_group' => true, 'is_device_group' => false]);
        $deviceGroup = UserGroup::firstOrCreate(['user_group' => 'Device'], ['is_admin_group' => false, 'is_device_group' => true]);
        $guruGroup = UserGroup::firstOrCreate(['user_group' => 'Guru'], ['is_admin_group' => false, 'is_device_group' => false]);
        $tuGroup = UserGroup::firstOrCreate(['user_group' => 'TU'], ['is_admin_group' => false, 'is_device_group' => false]);
        $waliGroup = UserGroup::firstOrCreate(['user_group' => 'Wali Kelas'], ['is_admin_group' => false, 'is_device_group' => false]);
        $kepsekGroup = UserGroup::firstOrCreate(['user_group' => 'Kepala Sekolah'], ['is_admin_group' => false, 'is_device_group' => false]);
        $muridGroup = UserGroup::firstOrCreate(['user_group' => 'Murid'], ['is_admin_group' => false, 'is_device_group' => false]);

        $grant = function (UserGroup $group, string $code, bool $c, bool $r, bool $u, bool $d) use ($menuModels) {
            RoleAccess::updateOrCreate(
                ['user_group_uid' => $group->uid, 'menu_uid' => $menuModels[$code]->uid],
                ['can_access' => true, 'can_create' => $c, 'can_read' => $r, 'can_update' => $u, 'can_delete' => $d]
            );
        };

        // TU
        $grant($tuGroup, 'dashboard', false, true, false, false);
        $grant($tuGroup, 'master_absensi', true, true, true, true);
        $grant($tuGroup, 'kelas', true, true, true, true);
        $grant($tuGroup, 'master_mapel', true, true, true, true);
        $grant($tuGroup, 'master_jadwal', true, true, true, true);
        $grant($tuGroup, 'permohonan_izin', true, true, true, true);
        $grant($tuGroup, 'approve_izin', false, true, true, false);

        // Guru
        $grant($guruGroup, 'dashboard', false, true, false, false);
        $grant($guruGroup, 'master_absensi', false, true, false, false);
        $grant($guruGroup, 'master_mapel', false, true, false, false);
        $grant($guruGroup, 'master_jadwal', false, true, false, false);
        $grant($guruGroup, 'permohonan_izin', true, true, false, false);

        // Wali Kelas
        $grant($waliGroup, 'dashboard', false, true, false, false);
        $grant($waliGroup, 'master_absensi', false, true, true, false);
        $grant($waliGroup, 'master_mapel', false, true, false, false);
        $grant($waliGroup, 'master_jadwal', false, true, false, false);
        $grant($waliGroup, 'permohonan_izin', true, true, true, false);
        $grant($waliGroup, 'approve_izin', false, true, true, false);

        // Kepala Sekolah
        $grant($kepsekGroup, 'dashboard', false, true, false, false);
        $grant($kepsekGroup, 'master_absensi', false, true, false, false);
        $grant($kepsekGroup, 'master_mapel', false, true, false, false);
        $grant($kepsekGroup, 'master_jadwal', false, true, false, false);
        $grant($kepsekGroup, 'permohonan_izin', false, true, true, false);
        $grant($kepsekGroup, 'approve_izin', false, true, true, false);
        $grant($kepsekGroup, 'audit_trail', false, true, false, false);

        // Murid
        $grant($muridGroup, 'dashboard', false, true, false, false);
        $grant($muridGroup, 'master_absensi', false, true, false, false);
        $grant($muridGroup, 'master_jadwal', false, true, false, false);
        $grant($muridGroup, 'permohonan_izin', true, true, false, false);

        // 12 Kelas sesuai isi kelas.xlsx
        $kelasDefinitions = [
            ['nama_kelas' => 'X.1', 'jurusan' => 'TKJ', 'wali_kelas' => 'Ibu Yeni'],
            ['nama_kelas' => 'X.2', 'jurusan' => 'TKJ', 'wali_kelas' => 'Bapak Rahmat'],
            ['nama_kelas' => 'XI.1', 'jurusan' => 'TKJ', 'wali_kelas' => 'Ibu Sari'],
            ['nama_kelas' => 'XI.2', 'jurusan' => 'TKJ', 'wali_kelas' => 'Bapak Hendra'],
            ['nama_kelas' => 'XII.1', 'jurusan' => 'TKJ', 'wali_kelas' => 'Bapak Dimas'],
            ['nama_kelas' => 'XII.2', 'jurusan' => 'TKJ', 'wali_kelas' => 'Ibu Nia'],
            ['nama_kelas' => 'X.1', 'jurusan' => 'AKL', 'wali_kelas' => 'Ibu Rina'],
            ['nama_kelas' => 'XI.1', 'jurusan' => 'AKL', 'wali_kelas' => 'Ibu Dewi'],
            ['nama_kelas' => 'XII.1', 'jurusan' => 'AKL', 'wali_kelas' => 'Ibu Lina'],
            ['nama_kelas' => 'X.1', 'jurusan' => 'TKR', 'wali_kelas' => 'Bapak Eko'],
            ['nama_kelas' => 'XI.1', 'jurusan' => 'TKR', 'wali_kelas' => 'Bapak Alvin'],
            ['nama_kelas' => 'XII.1', 'jurusan' => 'TKR', 'wali_kelas' => 'Bapak Fajar'],
        ];

        $kelasMap = [];
        foreach ($kelasDefinitions as $kd) {
            $k = Kelas::firstOrCreate(
                ['nama_kelas' => $kd['nama_kelas'], 'jurusan' => $kd['jurusan']],
                [
                    'wali_kelas' => $kd['wali_kelas'],
                ]
            );
            $kelasMap[$kd['jurusan'].'_'.$kd['nama_kelas']] = $k;
        }
        $kelasX = $kelasMap['TKJ_X.1'];

        // Default Users & Guru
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

        $guruPassword = Hash::make('guru123');
        $gurus = [
            'guru01' => ['Bapak Budi (Guru Produktif TKJ)', 'L'],
            'guru02' => ['Ibu Maya (Guru Produktif AKL)', 'P'],
            'guru03' => ['Bapak Agus (Guru Produktif TKR)', 'L'],
            'guru04' => ['Ibu Ratna (Guru Matematika & IPAS)', 'P'],
            'guru05' => ['Bapak Hasan (Guru PAI & Aqidah)', 'L'],
            'guru06' => ['Ibu Putri (Guru Bahasa & Umum)', 'P'],
        ];
        $guruModels = [];
        foreach ($gurus as $induk => [$nama, $jk]) {
            $guruModels[$induk] = MasterUser::firstOrCreate(['nomer_induk' => $induk], [
                'user_group_uid' => $guruGroup->uid,
                'nama_lengkap' => $nama,
                'jenis_kelamin' => $jk,
                'password' => $guruPassword,
                'id_qr' => 'QR-'.strtoupper($induk),
            ]);
        }

        MasterUser::firstOrCreate(['nomer_induk' => 'tu'], [
            'user_group_uid' => $tuGroup->uid,
            'nama_lengkap' => 'Tata Usaha',
            'password' => Hash::make('tu123'),
            'id_qr' => 'QR-TU-0001',
        ]);

        MasterUser::firstOrCreate(['nomer_induk' => 'wali'], [
            'user_group_uid' => $waliGroup->uid,
            'kelas_uid' => $kelasX->uid,
            'nama_lengkap' => 'Ibu Yeni (Wali Kelas X.1 TKJ)',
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

        $siswaPassword = Hash::make('siswa123');
        $siswa = MasterUser::firstOrCreate(['nomer_induk' => '252610002'], [
            'user_group_uid' => $muridGroup->uid,
            'kelas_uid' => $kelasX->uid,
            'nama_lengkap' => 'ADINDA KAYA DEWI',
            'jenis_kelamin' => 'P',
            'password' => $siswaPassword,
            'id_qr' => 'QR-252610002',
            'notif_mail' => 'adinda@sekolah.sch.id',
        ]);

        MasterUser::firstOrCreate(['nomer_induk' => '252610003'], [
            'user_group_uid' => $muridGroup->uid,
            'kelas_uid' => $kelasMap['AKL_X.1']->uid,
            'nama_lengkap' => 'RIZKY PRATAMA',
            'jenis_kelamin' => 'L',
            'password' => $siswaPassword,
            'id_qr' => 'QR-252610003',
        ]);

        MasterUser::firstOrCreate(['nomer_induk' => '252610004'], [
            'user_group_uid' => $muridGroup->uid,
            'kelas_uid' => $kelasMap['TKR_X.1']->uid,
            'nama_lengkap' => 'FAJAR NUGROHO',
            'jenis_kelamin' => 'L',
            'password' => $siswaPassword,
            'id_qr' => 'QR-252610004',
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

        // 20 Mapel (10 Produktif + 10 Umum) sesuai isi kelas.xlsx
        $mapelDefs = [
            ['TKJ-01', 'Produktif', 'TKJ.mapel1', 'TKJ', 'guru01'],
            ['TKJ-02', 'Produktif', 'TKJ.mapel2', 'TKJ', 'guru01'],
            ['TKJ-03', 'Produktif', 'TKJ.mapel3', 'TKJ', 'guru01'],
            ['TKJ-04', 'Produktif', 'TKJ.mapel4', 'TKJ', 'guru01'],
            ['AKL-01', 'Produktif', 'AKL.mapel1', 'AKL', 'guru02'],
            ['AKL-02', 'Produktif', 'AKL.mapel2', 'AKL', 'guru02'],
            ['AKL-03', 'Produktif', 'AKL.mapel3', 'AKL', 'guru02'],
            ['TKR-01', 'Produktif', 'TKR.mapel1', 'TKR', 'guru03'],
            ['TKR-02', 'Produktif', 'TKR.mapel2', 'TKR', 'guru03'],
            ['TKR-03', 'Produktif', 'TKR.mapel3', 'TKR', 'guru03'],
            ['UM-MTK', 'Umum', 'Matematika', null, 'guru04'],
            ['UM-PAI', 'Umum', 'Pendidikan Agama Islam', null, 'guru05'],
            ['UM-AQD', 'Umum', 'Aqidah', null, 'guru05'],
            ['UM-ING', 'Umum', 'B. Inggris', null, 'guru06'],
            ['UM-INF', 'Umum', 'Informatika', null, 'guru01'],
            ['UM-IND', 'Umum', 'B. Indonesia', null, 'guru06'],
            ['UM-PJK', 'Umum', 'PJOK', null, 'guru03'],
            ['UM-SBD', 'Umum', 'Seni Budaya', null, 'guru06'],
            ['UM-IPA', 'Umum', 'IPAS', null, 'guru04'],
            ['UM-PPN', 'Umum', 'Pendidikan Pancasila', null, 'guru05'],
        ];

        $mapelByNama = [];
        foreach ($mapelDefs as [$kode, $jenis, $nama, $jur, $gKey]) {
            $mapelByNama[$nama] = Mapel::firstOrCreate(
                ['kode_mapel' => $kode],
                [
                    'jenis' => $jenis,
                    'nama_mapel' => $nama,
                    'jurusan' => $jur,
                    'guru_uid' => $guruModels[$gKey]->uid,
                ]
            );
        }

        // Seed Master Jadwal untuk 12 kelas jika masih kosong
        if (JadwalKelas::count() === 0) {
            $this->seedAllClassSchedules(array_values($kelasMap), $mapelByNama);
        }
    }

    private function seedAllClassSchedules(array $kelasList, array $mapelByNama): void
    {
        $prodByJur = [
            'TKJ' => ['TKJ.mapel1', 'TKJ.mapel2', 'TKJ.mapel3', 'TKJ.mapel4'],
            'AKL' => ['AKL.mapel1', 'AKL.mapel2', 'AKL.mapel3'],
            'TKR' => ['TKR.mapel1', 'TKR.mapel2', 'TKR.mapel3'],
        ];

        $umumBlocks = [
            ['Matematika', 3],
            ['B. Indonesia', 3],
            ['B. Inggris', 3],
            ['Pendidikan Agama Islam', 2],
            ['Aqidah', 2],
            ['Informatika', 2],
            ['PJOK', 2],
            ['Seni Budaya', 2],
            ['IPAS', 2],
            ['Pendidikan Pancasila', 2],
        ];

        $monThuSlots = [
            ['Pembiasaan', '07:00:00', '07:30:00', 'Pembiasaan', null],
            ['JP 1', '07:30:00', '08:15:00', 'Pelajaran', 0],
            ['JP 2', '08:15:00', '09:00:00', 'Pelajaran', 1],
            ['JP 3', '09:00:00', '09:45:00', 'Pelajaran', 2],
            ['-', '09:45:00', '10:05:00', 'Istirahat', 'ISTIRAHAT 1'],
            ['JP 4', '10:05:00', '10:50:00', 'Pelajaran', 3],
            ['JP 5', '10:50:00', '11:35:00', 'Pelajaran', 4],
            ['JP 6', '11:35:00', '12:20:00', 'Pelajaran', 5],
            ['-', '12:20:00', '12:50:00', 'Istirahat', 'ISTIRAHAT 2 & DZUHUR'],
            ['JP 7', '12:50:00', '13:35:00', 'Pelajaran', 6],
            ['JP 8', '13:35:00', '14:20:00', 'Pelajaran', 7],
            ['JP 9', '14:20:00', '15:05:00', 'Pelajaran', 8],
        ];

        $friSlots = [
            ['Pembiasaan', '07:00:00', '07:30:00', 'Pembiasaan', 'Dhuha & Literasi'],
            ['JP 1', '07:30:00', '08:10:00', 'Pelajaran', 0],
            ['JP 2', '08:10:00', '08:50:00', 'Pelajaran', 1],
            ['JP 3', '08:50:00', '09:30:00', 'Pelajaran', 2],
            ['-', '09:30:00', '09:50:00', 'Istirahat', 'ISTIRAHAT'],
            ['JP 4', '09:50:00', '10:30:00', 'Pelajaran', 3],
            ['JP 5', '10:30:00', '11:10:00', 'Pelajaran', 4],
        ];

        $now = now();
        $rows = [];

        foreach ($kelasList as $idx => $kelas) {
            $prod = $prodByJur[$kelas->jurusan] ?? $prodByJur['TKJ'];
            $prodBlocks = count($prod) === 4
                ? [[$prod[0], 3], [$prod[1], 3], [$prod[2], 3], [$prod[3], 3], [$prod[0], 2], [$prod[1], 2], [$prod[2], 2]]
                : [[$prod[0], 3], [$prod[1], 3], [$prod[2], 3], [$prod[0], 3], [$prod[1], 3], [$prod[2], 3]];

            $pShift = $idx % count($prodBlocks);
            $uShift = $idx % count($umumBlocks);
            $pRot = array_merge(array_slice($prodBlocks, $pShift), array_slice($prodBlocks, 0, $pShift));
            $uRot = array_merge(array_slice($umumBlocks, $uShift), array_slice($umumBlocks, 0, $uShift));

            $stream = [];
            $pi = 0;
            $ui = 0;
            while ($pi < count($pRot) || $ui < count($uRot)) {
                if ($ui < count($uRot)) {
                    for ($c = 0; $c < $uRot[$ui][1]; $c++) {
                        $stream[] = $uRot[$ui][0];
                    }
                    $ui++;
                }
                if ($pi < count($pRot)) {
                    for ($c = 0; $c < $pRot[$pi][1]; $c++) {
                        $stream[] = $pRot[$pi][0];
                    }
                    $pi++;
                }
            }

            $dayStreams = [
                'Senin' => array_slice($stream, 0, 9),
                'Selasa' => array_slice($stream, 9, 9),
                'Rabu' => array_slice($stream, 18, 9),
                'Kamis' => array_slice($stream, 27, 9),
                'Jumat' => array_slice($stream, 36, 5),
            ];

            foreach (['Senin', 'Selasa', 'Rabu', 'Kamis'] as $hari) {
                foreach ($monThuSlots as [$jamKe, $mulai, $selesai, $tipe, $ref]) {
                    $ket = null;
                    $mapelUid = null;
                    if ($tipe === 'Pembiasaan') {
                        $ket = $hari === 'Senin' ? 'Upacara Bendera' : 'Pembiasaan & Tadarus';
                    } elseif ($tipe === 'Istirahat') {
                        $ket = $ref;
                    } else {
                        $subj = $dayStreams[$hari][$ref];
                        $mapelUid = $mapelByNama[$subj]->uid ?? null;
                    }

                    $rows[] = [
                        'uid' => (string) Str::uuid(),
                        'kelas_uid' => $kelas->uid,
                        'hari' => $hari,
                        'jam_ke' => $jamKe === 'Pembiasaan' ? '-' : $jamKe,
                        'jam_mulai' => $mulai,
                        'jam_selesai' => $selesai,
                        'tipe' => $tipe,
                        'mapel_uid' => $mapelUid,
                        'keterangan' => $ket,
                        'created_at' => $now,
                        'updated_at' => $now,
                        'is_delete' => false,
                    ];
                }
            }

            foreach ($friSlots as [$jamKe, $mulai, $selesai, $tipe, $ref]) {
                $ket = null;
                $mapelUid = null;
                if ($tipe !== 'Pelajaran') {
                    $ket = $ref;
                } else {
                    $subj = $dayStreams['Jumat'][$ref];
                    $mapelUid = $mapelByNama[$subj]->uid ?? null;
                }

                $rows[] = [
                    'uid' => (string) Str::uuid(),
                    'kelas_uid' => $kelas->uid,
                    'hari' => 'Jumat',
                    'jam_ke' => $jamKe === 'Pembiasaan' ? '-' : $jamKe,
                    'jam_mulai' => $mulai,
                    'jam_selesai' => $selesai,
                    'tipe' => $tipe,
                    'mapel_uid' => $mapelUid,
                    'keterangan' => $ket,
                    'created_at' => $now,
                    'updated_at' => $now,
                    'is_delete' => false,
                ];
            }
        }

        foreach (array_chunk($rows, 200) as $chunk) {
            JadwalKelas::insert($chunk);
        }
    }
}
