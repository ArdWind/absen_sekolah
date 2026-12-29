<?php

namespace App\Http\Controllers;

use App\Models\AuthConfig;
use App\Models\DeviceConfig;
use App\Models\MasterUser;
use App\Models\Menu;
use App\Models\RoleAccess;
use App\Models\UserGroup;
use App\Services\NotificationService;
use App\Traits\LogsActivity;
use Aws\S3\S3Client;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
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

        $envMinio = [
            'endpoint' => (string) config('filesystems.disks.minio.endpoint', 'http://minio:9000'),
            'region' => (string) config('filesystems.disks.minio.region', 'us-east-1'),
            'bucket' => (string) config('filesystems.disks.minio.bucket', 'absensi-kiosk'),
            'key' => (string) config('filesystems.disks.minio.key', ''),
            'has_secret' => ! empty(config('filesystems.disks.minio.secret')),
            'use_path_style' => (bool) config('filesystems.disks.minio.use_path_style_endpoint', true),
        ];

        $envMail = [
            'host' => (string) config('mail.mailers.smtp.host', '127.0.0.1'),
            'port' => (int) config('mail.mailers.smtp.port', 1025),
            'encryption' => (string) (config('mail.mailers.smtp.scheme') ?? ''),
            'username' => (string) (config('mail.mailers.smtp.username') ?? ''),
            'has_password' => ! empty(config('mail.mailers.smtp.password')),
            'from_address' => (string) config('mail.from.address', 'absensi@sekolah.sch.id'),
            'from_name' => (string) config('mail.from.name', 'Sistem Absensi Sekolah'),
        ];

        return view('auth_config.index', compact(
            'config',
            'groups',
            'selectedGroup',
            'menus',
            'accessMap',
            'activeTab',
            'menuCapabilities',
            'kioskDevices',
            'envMinio',
            'envMail'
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
            'minio_source' => ['nullable', 'in:env,db'],
            'minio_endpoint' => ['nullable', 'url', 'max:255'],
            'minio_region' => ['nullable', 'string', 'max:64'],
            'minio_bucket' => ['nullable', 'string', 'max:100'],
            'minio_access_key' => ['nullable', 'string', 'max:150'],
            'minio_secret_key' => ['nullable', 'string'],
            'mail_source' => ['nullable', 'in:env,db'],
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
            'minio_source' => $validated['minio_source'] ?? ($config->minio_source ?: 'env'),
            'minio_endpoint' => $request->has('minio_endpoint') ? ($validated['minio_endpoint'] ?: $config->minio_endpoint) : $config->minio_endpoint,
            'minio_region' => $request->has('minio_region') ? ($validated['minio_region'] ?: ($config->minio_region ?: 'us-east-1')) : $config->minio_region,
            'minio_bucket' => $request->has('minio_bucket') ? ($validated['minio_bucket'] ?: ($config->minio_bucket ?: 'absensi-kiosk')) : $config->minio_bucket,
            'minio_access_key' => $request->has('minio_access_key') ? ($validated['minio_access_key'] ?: $config->minio_access_key) : $config->minio_access_key,
            'minio_secret_key' => ($request->filled('minio_secret_key')) ? $validated['minio_secret_key'] : $config->minio_secret_key,
            'minio_use_path_style' => $request->has('minio_source') && $request->input('minio_source') === 'db'
                ? $request->boolean('minio_use_path_style')
                : $config->minio_use_path_style,
            'mail_source' => $validated['mail_source'] ?? ($config->mail_source ?: 'env'),
            'mail_host' => $request->has('mail_host') ? ($validated['mail_host'] ?: $config->mail_host) : $config->mail_host,
            'mail_port' => $request->has('mail_port') ? ($validated['mail_port'] ?: ($config->mail_port ?: 1025)) : $config->mail_port,
            'mail_username' => $request->has('mail_username') ? ($validated['mail_username'] ?? null) : $config->mail_username,
            'mail_password' => ($request->filled('mail_password')) ? $validated['mail_password'] : $config->mail_password,
            'mail_encryption' => $request->has('mail_encryption') ? ($validated['mail_encryption'] ?? null) : $config->mail_encryption,
            'mail_from_address' => $request->has('mail_from_address') ? ($validated['mail_from_address'] ?: $config->mail_from_address) : $config->mail_from_address,
            'mail_from_name' => $request->has('mail_from_name') ? ($validated['mail_from_name'] ?: $config->mail_from_name) : $config->mail_from_name,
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

    /**
     * Build S3Client from active (.env or DB) or test-form MinIO configuration.
     *
     * @return array{client:S3Client,bucket:string,endpoint:string,source:string}
     */
    private function buildMinioClient(?Request $request = null): array
    {
        $config = AuthConfig::current();
        $resolved = $config->resolveMinioConfig();

        $source = $request?->input('minio_source') ?: $resolved['source'];
        if ($source === 'db' && $request) {
            $endpoint = $request->input('minio_endpoint') ?: $resolved['endpoint'];
            $region = $request->input('minio_region') ?: $resolved['region'];
            $bucket = $request->input('minio_bucket') ?: $resolved['bucket'];
            $key = $request->input('minio_access_key') ?: $resolved['key'];
            $secret = $request->input('minio_secret_key') ?: $resolved['secret'];
            $pathStyle = $request->has('minio_use_path_style')
                ? $request->boolean('minio_use_path_style')
                : $resolved['use_path_style'];
        } else {
            $envDisk = config('filesystems.disks.minio', []);
            $endpoint = (string) ($envDisk['endpoint'] ?? $resolved['endpoint']);
            $region = (string) ($envDisk['region'] ?? $resolved['region']);
            $bucket = (string) ($envDisk['bucket'] ?? $resolved['bucket']);
            $key = (string) ($envDisk['key'] ?? $resolved['key']);
            $secret = (string) ($envDisk['secret'] ?? $resolved['secret']);
            $pathStyle = (bool) ($envDisk['use_path_style_endpoint'] ?? $resolved['use_path_style']);
        }

        $client = new S3Client([
            'version' => 'latest',
            'region' => $region ?: 'us-east-1',
            'endpoint' => $endpoint,
            'use_path_style_endpoint' => $pathStyle,
            'credentials' => [
                'key' => (string) $key,
                'secret' => (string) $secret,
            ],
            'http' => ['timeout' => 10, 'connect_timeout' => 4],
        ]);

        return compact('client', 'bucket', 'endpoint', 'source');
    }

    public function testMinio(Request $request): JsonResponse
    {
        try {
            ['client' => $client, 'bucket' => $bucket, 'endpoint' => $endpoint, 'source' => $source] = $this->buildMinioClient($request);

            $buckets = $client->listBuckets();
            $exists = $client->doesBucketExist($bucket);
            if (! $exists) {
                $client->createBucket(['Bucket' => $bucket]);
            }

            $count = count($buckets['Buckets'] ?? []);
            self::logAudit('TEST_MINIO', "Uji koneksi MinIO [{$source}] berhasil ({$endpoint}, bucket {$bucket}).");

            return response()->json([
                'ok' => true,
                'message' => "Koneksi MinIO berhasil ({$endpoint}, sumber: ".strtoupper($source)."). Bucket '{$bucket}' siap digunakan (total {$count} bucket).",
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'ok' => false,
                'message' => 'Gagal terhubung ke MinIO: '.$e->getMessage(),
            ], 422);
        }
    }

    public function minioList(Request $request): JsonResponse
    {
        $prefix = ltrim((string) $request->query('prefix', ''), '/');

        try {
            ['client' => $client, 'bucket' => $bucket, 'source' => $source] = $this->buildMinioClient();

            if (! $client->doesBucketExist($bucket)) {
                $client->createBucket(['Bucket' => $bucket]);
            }

            $result = $client->listObjectsV2([
                'Bucket' => $bucket,
                'Prefix' => $prefix,
                'Delimiter' => '/',
                'MaxKeys' => 500,
            ]);

            $folders = [];
            foreach ($result['CommonPrefixes'] ?? [] as $cp) {
                $fullPrefix = (string) ($cp['Prefix'] ?? '');
                if ($fullPrefix !== '' && $fullPrefix !== $prefix) {
                    $folders[] = [
                        'prefix' => $fullPrefix,
                        'name' => trim(substr($fullPrefix, strlen($prefix)), '/'),
                    ];
                }
            }

            $previewableExt = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg', 'pdf', 'txt', 'json', 'csv', 'log'];
            $files = [];
            foreach ($result['Contents'] ?? [] as $obj) {
                $key = (string) ($obj['Key'] ?? '');
                if ($key === '' || $key === $prefix || str_ends_with($key, '/')) {
                    continue;
                }
                $name = substr($key, strlen($prefix));
                $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
                $lastMod = $obj['LastModified'] ?? null;
                $files[] = [
                    'key' => $key,
                    'name' => $name,
                    'size' => (int) ($obj['Size'] ?? 0),
                    'last_modified' => $lastMod instanceof \DateTimeInterface ? $lastMod->format('d M Y H:i') : '-',
                    'is_previewable' => in_array($ext, $previewableExt, true),
                    'ext' => $ext,
                ];
            }

            return response()->json([
                'ok' => true,
                'source' => strtoupper($source),
                'bucket' => $bucket,
                'prefix' => $prefix,
                'folders' => $folders,
                'files' => $files,
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'ok' => false,
                'message' => 'Gagal memuat isi MinIO: '.$e->getMessage(),
            ], 422);
        }
    }

    public function minioView(Request $request)
    {
        return $this->streamMinioObject($request, false);
    }

    public function minioDownload(Request $request)
    {
        return $this->streamMinioObject($request, true);
    }

    private function streamMinioObject(Request $request, bool $asAttachment)
    {
        $key = (string) $request->query('key', '');
        if ($key === '' || str_contains($key, '..')) {
            abort(400, 'Key file tidak valid.');
        }

        try {
            ['client' => $client, 'bucket' => $bucket] = $this->buildMinioClient();
            $obj = $client->getObject(['Bucket' => $bucket, 'Key' => $key]);
            $filename = basename($key) ?: 'file';
            $contentType = (string) ($obj['ContentType'] ?? 'application/octet-stream');
            $disposition = $asAttachment ? 'attachment' : 'inline';

            return response((string) $obj['Body'], 200, [
                'Content-Type' => $contentType,
                'Content-Disposition' => $disposition.'; filename="'.addslashes($filename).'"',
                'X-Content-Type-Options' => 'nosniff',
            ]);
        } catch (\Throwable $e) {
            return back()->withErrors([
                'minio' => 'File tidak dapat diakses (file tidak ditemukan di MinIO atau koneksi terputus): '.$e->getMessage(),
            ]);
        }
    }

    public function minioBackup(Request $request)
    {
        $prefix = ltrim((string) $request->query('prefix', ''), '/');

        try {
            ['client' => $client, 'bucket' => $bucket] = $this->buildMinioClient();

            if (! $client->doesBucketExist($bucket)) {
                return back()->withErrors(['minio' => "Bucket '{$bucket}' belum ada di MinIO."]);
            }

        $zipPath = tempnam(sys_get_temp_dir(), 'minio_backup_').'.zip';
        $zip = new \ZipArchive();
        if ($zip->open($zipPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
            return back()->withErrors(['minio' => 'Gagal membuat arsip ZIP backup.']);
        }

        $fileCount = 0;
        $continuationToken = null;
        do {
            $params = ['Bucket' => $bucket, 'Prefix' => $prefix];
            if ($continuationToken) {
                $params['ContinuationToken'] = $continuationToken;
            }
            $res = $client->listObjectsV2($params);
            foreach ($res['Contents'] ?? [] as $item) {
                $key = (string) ($item['Key'] ?? '');
                if ($key === '' || str_ends_with($key, '/')) {
                    continue;
                }
                $obj = $client->getObject(['Bucket' => $bucket, 'Key' => $key]);
                $zip->addFromString($key, (string) $obj['Body']);
                $fileCount++;
            }
            $continuationToken = ! empty($res['IsTruncated']) ? ($res['NextContinuationToken'] ?? null) : null;
        } while ($continuationToken);

        if ($fileCount === 0) {
            $zip->addFromString('README.txt', "Bucket '{$bucket}' kosong pada ".now()->format('d M Y H:i:s').".\n");
        }
        $zip->close();

        self::logAudit('BACKUP_MINIO', "Download backup ZIP MinIO bucket {$bucket} ({$fileCount} file).");

        $downloadName = 'backup-minio-'.preg_replace('/[^a-zA-Z0-9_-]/', '-', $bucket).'-'.now()->format('Ymd-His').'.zip';

            return response()->download($zipPath, $downloadName)->deleteFileAfterSend(true);
        } catch (\Throwable $e) {
            return back()->withErrors([
                'minio' => 'Gagal membuat backup ZIP MinIO (koneksi terputus atau file bermasalah): '.$e->getMessage(),
            ]);
        }
    }

    public function testEmail(Request $request): JsonResponse
    {
        $config = AuthConfig::current();
        $resolved = $config->resolveMailConfig();
        $source = $request->input('mail_source') ?: $resolved['source'];

        if ($source === 'db') {
            $host = $request->input('mail_host') ?: $resolved['host'];
            $port = (int) ($request->input('mail_port') ?: $resolved['port']);
            $username = $request->input('mail_username') ?? $resolved['username'];
            $password = $request->input('mail_password') ?: $resolved['password'];
            $encryption = $request->input('mail_encryption') ?? $resolved['encryption'];
            $fromAddr = $request->input('mail_from_address') ?: $resolved['from_address'];
            $fromName = $request->input('mail_from_name') ?: $resolved['from_name'];
        } else {
            $host = (string) config('mail.mailers.smtp.host', $resolved['host']);
            $port = (int) config('mail.mailers.smtp.port', $resolved['port']);
            $username = config('mail.mailers.smtp.username');
            $password = config('mail.mailers.smtp.password');
            $encryption = config('mail.mailers.smtp.scheme');
            $fromAddr = (string) config('mail.from.address', $resolved['from_address']);
            $fromName = (string) config('mail.from.name', $resolved['from_name']);
        }

        $target = $request->input('test_email') ?: ($fromAddr ?: 'test@sekolah.sch.id');

        if (! filter_var($target, FILTER_VALIDATE_EMAIL)) {
            return response()->json(['ok' => false, 'message' => 'Alamat email tujuan test tidak valid.'], 422);
        }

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

            self::logAudit('TEST_EMAIL', "Uji kirim email SMTP [{$source}] ke {$target} berhasil.");

            return response()->json([
                'ok' => true,
                'message' => "Email percobaan berhasil dikirim ke {$target} melalui {$host}:{$port} (sumber: ".strtoupper($source).").",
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
        $waCfg = AuthConfig::current()->resolveWaConfig();
        $url = $request->input('wa_api_url') ?: $waCfg['url'];
        $token = $request->input('wa_api_token') ?: $waCfg['token'];
        $target = $request->input('test_wa') ?: '6281234567890';

        if (empty($url)) {
            return response()->json(['ok' => false, 'message' => 'WA API Gateway URL belum diisi.'], 422);
        }

        try {
            $res = NotificationService::sendWaGateway(
                (string) $url,
                (string) $token,
                (string) $target,
                'Test koneksi WhatsApp Gateway dari Sistem Absensi Sekolah.'
            );

            self::logAudit('TEST_WA', "Uji koneksi WhatsApp Gateway ({$url}) -> HTTP {$res->status()}.");

            return response()->json([
                'ok' => $res->successful(),
                'message' => $res->successful()
                    ? "Gateway WhatsApp merespons HTTP {$res->status()}."
                    : "Gateway WhatsApp merespons HTTP {$res->status()}: ".substr($res->body(), 0, 120),
            ], $res->successful() ? 200 : 422);
        } catch (\Throwable $e) {
            self::logAudit('TEST_WA', "Uji koneksi WhatsApp Gateway ({$url}) gagal: ".$e->getMessage());

            return response()->json([
                'ok' => false,
                'message' => 'Gagal menghubungi Gateway WhatsApp: '.$e->getMessage(),
            ], 422);
        }
    }

    public function waStatus(Request $request): JsonResponse
    {
        $waCfg = AuthConfig::current()->resolveWaConfig();
        $url = (string) ($request->query('wa_api_url') ?: $waCfg['url']);
        $token = (string) ($request->query('wa_api_token') ?: $waCfg['token']);

        if ($url === '' || ! str_contains(strtolower($url), '/send/message')) {
            return response()->json([
                'ok' => false,
                'message' => 'Fitur scan QR terintegrasi hanya untuk GoWA (URL berakhiran /send/message).',
            ], 422);
        }

        try {
            $baseUrl = NotificationService::gowaBaseUrl($url);
            $res = NotificationService::gowaHttp($token)->get($baseUrl.'/devices');
            if (! $res->successful()) {
                return response()->json([
                    'ok' => false,
                    'message' => "GoWA merespons HTTP {$res->status()}: ".substr($res->body(), 0, 120),
                ], 422);
            }

            $devices = $res->json('results.data', []);
            $connected = collect($devices)->firstWhere('state', 'logged_in');

            return response()->json([
                'ok' => true,
                'devices' => $devices,
                'connected' => $connected,
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'ok' => false,
                'message' => 'Gagal terhubung ke GoWA: '.$e->getMessage(),
            ], 422);
        }
    }

    public function waQr(Request $request): JsonResponse
    {
        $waCfg = AuthConfig::current()->resolveWaConfig();
        $url = (string) ($request->input('wa_api_url') ?: $waCfg['url']);
        $token = (string) ($request->input('wa_api_token') ?: $waCfg['token']);

        if ($url === '' || ! str_contains(strtolower($url), '/send/message')) {
            return response()->json([
                'ok' => false,
                'message' => 'Isi WA API Gateway URL dengan endpoint GoWA (/send/message) terlebih dahulu.',
            ], 422);
        }

        try {
            $baseUrl = NotificationService::gowaBaseUrl($url);
            $http = NotificationService::gowaHttp($token);

            $listRes = $http->get($baseUrl.'/devices');
            if (! $listRes->successful()) {
                return response()->json([
                    'ok' => false,
                    'message' => "Gagal cek device GoWA (HTTP {$listRes->status()}).",
                ], 422);
            }

            $devices = $listRes->json('results.data', []);
            if (empty($devices)) {
                $createRes = $http->post($baseUrl.'/devices', new \stdClass());
                if (! $createRes->successful()) {
                    return response()->json([
                        'ok' => false,
                        'message' => 'Gagal membuat slot device GoWA: '.substr($createRes->body(), 0, 120),
                    ], 422);
                }
                $deviceId = $createRes->json('results.id') ?: 'absensi';
            } else {
                $logged = collect($devices)->firstWhere('state', 'logged_in');
                if ($logged) {
                    return response()->json([
                        'ok' => true,
                        'already_connected' => true,
                        'device' => $logged,
                        'message' => 'WhatsApp sudah terhubung ('.($logged['phone_number'] ?? $logged['id']).').',
                    ]);
                }
                $deviceId = $devices[0]['id'] ?? 'absensi';
            }

            $loginRes = $http->get($baseUrl.'/devices/'.urlencode($deviceId).'/login');
            if (! $loginRes->successful()) {
                return response()->json([
                    'ok' => false,
                    'message' => 'Gagal meminta QR Code GoWA: '.substr($loginRes->body(), 0, 120),
                ], 422);
            }

            $qrLink = (string) ($loginRes->json('results.qr_link') ?? '');
            $qrDuration = (int) ($loginRes->json('results.qr_duration') ?? 30);
            $qrDataUri = null;

            if ($qrLink !== '') {
                $qrPath = parse_url($qrLink, PHP_URL_PATH) ?: '';
                $internalQrUrl = $qrPath !== '' ? rtrim($baseUrl, '/').$qrPath : $qrLink;
                $imgRes = $http->get($internalQrUrl);
                if ($imgRes->successful()) {
                    $mime = $imgRes->header('Content-Type') ?: 'image/png';
                    $qrDataUri = 'data:'.$mime.';base64,'.base64_encode($imgRes->body());
                }
            }

            return response()->json([
                'ok' => true,
                'already_connected' => false,
                'device_id' => $deviceId,
                'qr_data_uri' => $qrDataUri,
                'qr_duration' => $qrDuration,
                'message' => $qrDataUri ? 'Scan QR Code ini lewat Perangkat Tertaut di WhatsApp HP Anda.' : 'QR link tidak tersedia.',
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'ok' => false,
                'message' => 'Gagal memuat QR Code GoWA: '.$e->getMessage(),
            ], 422);
        }
    }

    public function waLogout(Request $request): JsonResponse
    {
        $waCfg = AuthConfig::current()->resolveWaConfig();
        $url = (string) ($request->input('wa_api_url') ?: $waCfg['url']);
        $token = (string) ($request->input('wa_api_token') ?: $waCfg['token']);
        $deviceId = (string) ($request->input('device_id') ?: 'absensi');

        if ($url === '' || ! str_contains(strtolower($url), '/send/message')) {
            return response()->json(['ok' => false, 'message' => 'URL GoWA tidak valid.'], 422);
        }

        try {
            $baseUrl = NotificationService::gowaBaseUrl($url);
            $res = NotificationService::gowaHttp($token)->post($baseUrl.'/devices/'.urlencode($deviceId).'/logout');
            Cache::forget('gowa_active_device_id');
            self::logAudit('LOGOUT_WA', "Memutuskan koneksi WhatsApp device {$deviceId}.");

            return response()->json([
                'ok' => $res->successful(),
                'message' => $res->successful() ? 'WhatsApp berhasil diputuskan.' : 'Gagal logout: '.substr($res->body(), 0, 120),
            ], $res->successful() ? 200 : 422);
        } catch (\Throwable $e) {
            return response()->json([
                'ok' => false,
                'message' => 'Gagal memutus koneksi WA: '.$e->getMessage(),
            ], 422);
        }
    }
}
