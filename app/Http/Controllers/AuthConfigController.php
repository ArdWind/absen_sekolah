<?php

namespace App\Http\Controllers;

use App\Models\AuthConfig;
use App\Models\DeviceConfig;
use App\Models\MasterUser;
use App\Models\Menu;
use App\Models\RoleAccess;
use App\Models\UserGroup;
use App\Traits\LogsActivity;
use Aws\S3\S3Client;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;

class AuthConfigController extends Controller
{
    use LogsActivity;

    public function index(Request $request): View
    {
        $config = AuthConfig::current();

        $groups = UserGroup::where('is_admin_group', false)
            ->where('is_device_group', false)
            ->orderBy('user_group')
            ->get();

        $selectedGroupUid = $request->get('user_group_uid', $groups->first()?->uid);
        $selectedGroup = $groups->firstWhere('uid', $selectedGroupUid);
        $menus = Menu::orderBy('menu_order')->get();

        $accessMap = collect();
        if ($selectedGroup) {
            $accessMap = RoleAccess::where('user_group_uid', $selectedGroup->uid)
                ->get()
                ->keyBy('menu_uid');
        }

        $activeTab = $request->get('tab', $request->has('user_group_uid') ? 'role-access' : 'kiosk');

        $menuCapabilities = [
            'dashboard' => ['access' => true, 'create' => false, 'read' => true, 'update' => false, 'delete' => false],
            'master_absensi' => ['access' => true, 'create' => true, 'read' => true, 'update' => true, 'delete' => true],
            'kelas' => ['access' => true, 'create' => true, 'read' => true, 'update' => true, 'delete' => true],
            'master_mapel' => ['access' => true, 'create' => true, 'read' => true, 'update' => true, 'delete' => true],
            'permohonan_izin' => ['access' => true, 'create' => true, 'read' => true, 'update' => true, 'delete' => true],
            'approve_izin' => ['access' => true, 'create' => false, 'read' => true, 'update' => true, 'delete' => true],
            'master_user' => ['access' => true, 'create' => true, 'read' => true, 'update' => true, 'delete' => true],
            'auth_config' => ['access' => true, 'create' => false, 'read' => true, 'update' => true, 'delete' => false],
            'user_group' => ['access' => true, 'create' => true, 'read' => true, 'update' => true, 'delete' => true],
            'audit_trail' => ['access' => true, 'create' => false, 'read' => true, 'update' => false, 'delete' => false],
        ];

        $kioskDevices = MasterUser::with('deviceConfig')
            ->whereHas('userGroup', fn ($q) => $q->where('is_device_group', true))
            ->orderBy('nama_lengkap')
            ->get();

        return view('auth_config.index', compact(
            'config',
            'groups',
            'selectedGroup',
            'menus',
            'accessMap',
            'activeTab',
            'menuCapabilities',
            'kioskDevices'
        ));
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'kiosk_pin' => ['nullable', 'string', 'min:4', 'max:12'],
            'jam_masuk_batas' => ['nullable'],
            'jam_pulang_mulai' => ['nullable'],
            'wa_api_url' => ['nullable', 'url', 'max:255'],
            'wa_api_token' => ['nullable', 'string'],
            'minio_endpoint' => ['nullable', 'url', 'max:255'],
            'minio_region' => ['nullable', 'string', 'max:64'],
            'minio_bucket' => ['nullable', 'string', 'max:100'],
            'minio_access_key' => ['nullable', 'string', 'max:150'],
            'minio_secret_key' => ['nullable', 'string'],
            'mail_host' => ['nullable', 'string', 'max:150'],
            'mail_port' => ['nullable', 'integer', 'min:1', 'max:65535'],
            'mail_username' => ['nullable', 'string', 'max:150'],
            'mail_password' => ['nullable', 'string'],
            'mail_encryption' => ['nullable', 'string', 'max:20'],
            'mail_from_address' => ['nullable', 'email', 'max:150'],
            'mail_from_name' => ['nullable', 'string', 'max:150'],
            'app_mode' => ['nullable', 'in:online,maintenance'],
            'maintenance_message' => ['nullable', 'string', 'max:500'],
        ]);

        $isFace = $request->boolean('is_face_active');
        $isQr = $request->boolean('is_qr_active');
        $isEmoney = $request->boolean('is_emoney_active');

        if (! $isFace && ! $isQr && ! $isEmoney) {
            return back()->withErrors(['method' => 'Minimal satu metode absensi (Face Recognition, QR ID Card, atau ID Card) harus aktif.']);
        }

        $config = AuthConfig::current();
        $config->update([
            'is_face_active' => $isFace,
            'is_qr_active' => $isQr,
            'is_finger_active' => false,
            'is_emoney_active' => $isEmoney,
            'is_notif_email' => $request->boolean('is_notif_email'),
            'is_notif_wa' => $request->boolean('is_notif_wa'),
            'wa_api_url' => $validated['wa_api_url'] ?? null,
            'wa_api_token' => $validated['wa_api_token'] ?? null,
            'kiosk_pin' => $validated['kiosk_pin'] ?? $config->kiosk_pin,
            'jam_masuk_batas' => $validated['jam_masuk_batas'] ?? $config->jam_masuk_batas,
            'jam_pulang_mulai' => $validated['jam_pulang_mulai'] ?? $config->jam_pulang_mulai,
            'minio_endpoint' => $validated['minio_endpoint'] ?? $config->minio_endpoint,
            'minio_region' => $validated['minio_region'] ?? ($config->minio_region ?: 'us-east-1'),
            'minio_bucket' => $validated['minio_bucket'] ?? ($config->minio_bucket ?: 'absensi-kiosk'),
            'minio_access_key' => $validated['minio_access_key'] ?? $config->minio_access_key,
            'minio_secret_key' => $validated['minio_secret_key'] ?? $config->minio_secret_key,
            'minio_use_path_style' => $request->boolean('minio_use_path_style'),
            'mail_host' => $validated['mail_host'] ?? $config->mail_host,
            'mail_port' => $validated['mail_port'] ?? ($config->mail_port ?: 1025),
            'mail_username' => $validated['mail_username'] ?? null,
            'mail_password' => $validated['mail_password'] ?? null,
            'mail_encryption' => $validated['mail_encryption'] ?? null,
            'mail_from_address' => $validated['mail_from_address'] ?? $config->mail_from_address,
            'mail_from_name' => $validated['mail_from_name'] ?? $config->mail_from_name,
            'is_maintenance' => ($validated['app_mode'] ?? ($config->is_maintenance ? 'maintenance' : 'online')) === 'maintenance',
            'maintenance_message' => $validated['maintenance_message'] ?? $config->maintenance_message,
        ]);

        // Save per-Kiosk device overrides automatically synced from Master User
        $deviceInputs = $request->input('device_configs', []);
        foreach ($deviceInputs as $userUid => $dCfg) {
            if (! MasterUser::where('uid', $userUid)->exists()) {
                continue;
            }
            DeviceConfig::updateOrCreate(
                ['master_user_uid' => $userUid],
                [
                    'kiosk_pin' => ! empty($dCfg['kiosk_pin']) ? (string) $dCfg['kiosk_pin'] : null,
                    'jam_masuk_batas' => ! empty($dCfg['jam_masuk_batas']) ? $dCfg['jam_masuk_batas'] : null,
                    'jam_pulang_mulai' => ! empty($dCfg['jam_pulang_mulai']) ? $dCfg['jam_pulang_mulai'] : null,
                    'is_face_active' => isset($dCfg['is_face_active']) ? (bool) $dCfg['is_face_active'] : false,
                    'is_qr_active' => isset($dCfg['is_qr_active']) ? (bool) $dCfg['is_qr_active'] : false,
                    'is_emoney_active' => isset($dCfg['is_emoney_active']) ? (bool) $dCfg['is_emoney_active'] : false,
                ]
            );
        }

        self::logAudit(
            'UPDATE_GENERAL_CONFIG',
            sprintf(
                'Memperbarui General Config (Face: %s, QR: %s, E-Money: %s, Email: %s, WA: %s)',
                $isFace ? 'ON' : 'OFF',
                $isQr ? 'ON' : 'OFF',
                $isEmoney ? 'ON' : 'OFF',
                $config->is_notif_email ? 'ON' : 'OFF',
                $config->is_notif_wa ? 'ON' : 'OFF'
            )
        );

        return redirect()
            ->route('v1.auth-config.index', ['tab' => $request->get('active_tab', 'kiosk')])
            ->with('success', 'General Config berhasil disimpan ke database.');
    }

    public function testMinio(Request $request): JsonResponse
    {
        $config = AuthConfig::current();
        $endpoint = $request->input('minio_endpoint') ?: ($config->minio_endpoint ?: config('filesystems.disks.minio.endpoint'));
        $region = $request->input('minio_region') ?: ($config->minio_region ?: 'us-east-1');
        $bucket = $request->input('minio_bucket') ?: ($config->minio_bucket ?: 'absensi-kiosk');
        $key = $request->input('minio_access_key') ?: ($config->minio_access_key ?: config('filesystems.disks.minio.key'));
        $secret = $request->input('minio_secret_key') ?: ($config->minio_secret_key ?: config('filesystems.disks.minio.secret'));

        try {
            $client = new S3Client([
                'version' => 'latest',
                'region' => $region,
                'endpoint' => $endpoint,
                'use_path_style_endpoint' => true,
                'credentials' => [
                    'key' => (string) $key,
                    'secret' => (string) $secret,
                ],
                'http' => ['timeout' => 5, 'connect_timeout' => 3],
            ]);

            $buckets = $client->listBuckets();
            $exists = $client->doesBucketExist($bucket);
            if (! $exists) {
                $client->createBucket(['Bucket' => $bucket]);
            }

            $count = count($buckets['Buckets'] ?? []);
            self::logAudit('TEST_MINIO', "Uji koneksi MinIO berhasil ({$endpoint}, bucket {$bucket}).");

            return response()->json([
                'ok' => true,
                'message' => "Koneksi MinIO berhasil ({$endpoint}). Bucket '{$bucket}' siap digunakan (total {$count} bucket).",
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'ok' => false,
                'message' => 'Gagal terhubung ke MinIO: '.$e->getMessage(),
            ], 422);
        }
    }

    public function testEmail(Request $request): JsonResponse
    {
        $config = AuthConfig::current();
        $target = $request->input('test_email') ?: ($config->mail_from_address ?: 'test@sekolah.sch.id');

        if (! filter_var($target, FILTER_VALIDATE_EMAIL)) {
            return response()->json(['ok' => false, 'message' => 'Alamat email tujuan test tidak valid.'], 422);
        }

        $host = $request->input('mail_host') ?: ($config->mail_host ?: config('mail.mailers.smtp.host'));
        $port = (int) ($request->input('mail_port') ?: ($config->mail_port ?: config('mail.mailers.smtp.port', 1025)));
        $username = $request->input('mail_username') ?? $config->mail_username;
        $password = $request->input('mail_password') ?? $config->mail_password;
        $encryption = $request->input('mail_encryption') ?? $config->mail_encryption;
        $fromAddr = $request->input('mail_from_address') ?: ($config->mail_from_address ?: 'absensi@sekolah.sch.id');
        $fromName = $request->input('mail_from_name') ?: ($config->mail_from_name ?: config('app.name'));

        try {
            config([
                'mail.default' => 'smtp',
                'mail.mailers.smtp.host' => $host,
                'mail.mailers.smtp.port' => $port,
                'mail.mailers.smtp.username' => $username ?: null,
                'mail.mailers.smtp.password' => $password ?: null,
                'mail.mailers.smtp.scheme' => $encryption ?: null,
                'mail.from.address' => $fromAddr,
                'mail.from.name' => $fromName,
            ]);

            Mail::raw('Ini adalah email percobaan dari General Config Sistem Absensi Sekolah.', function ($mail) use ($target) {
                $mail->to($target)->subject('Test Koneksi SMTP — Sistem Absensi Sekolah');
            });

            self::logAudit('TEST_EMAIL', "Uji kirim email SMTP ke {$target} berhasil.");

            return response()->json([
                'ok' => true,
                'message' => "Email percobaan berhasil dikirim ke {$target} melalui {$host}:{$port}.",
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'ok' => false,
                'message' => 'Gagal kirim email SMTP: '.$e->getMessage(),
            ], 422);
        }
    }

    public function testWa(Request $request): JsonResponse
    {
        $config = AuthConfig::current();
        $url = $request->input('wa_api_url') ?: $config->wa_api_url;
        $token = $request->input('wa_api_token') ?: $config->wa_api_token;
        $target = $request->input('test_wa') ?: '6281234567890';

        if (empty($url)) {
            return response()->json(['ok' => false, 'message' => 'WA API Gateway URL belum diisi.'], 422);
        }

        try {
            $res = Http::timeout(5)
                ->withToken((string) $token)
                ->post($url, [
                    'target' => $target,
                    'message' => 'Test koneksi WhatsApp Gateway dari Sistem Absensi Sekolah.',
                ]);

            self::logAudit('TEST_WA', "Uji koneksi WhatsApp Gateway ({$url}) -> HTTP {$res->status()}.");

            return response()->json([
                'ok' => $res->successful(),
                'message' => $res->successful()
                    ? "Gateway WhatsApp merespons HTTP {$res->status()}."
                    : "Gateway WhatsApp merespons HTTP {$res->status()}: ".substr($res->body(), 0, 120),
            ], $res->successful() ? 200 : 422);
        } catch (\Throwable $e) {
            self::logAudit('TEST_WA', "Uji koneksi WhatsApp Gateway ({$url}) -> HTTP {$res->status()}.");

            return response()->json([
                'ok' => false,
                'message' => 'Gagal menghubungi Gateway WhatsApp: '.$e->getMessage(),
            ], 422);
        }
    }
}
