<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Jobs\SendAttendanceNotificationJob;
use App\Models\AuthConfig;
use App\Models\FaceEmbedding;
use App\Models\MasterAbsensi;
use App\Models\MasterUser;
use App\Models\PermohonanIzin;
use App\Traits\LogsActivity;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class DeviceController extends Controller
{
    use LogsActivity;

    public function config(Request $request): JsonResponse
    {
        $config = AuthConfig::current();
        $devCfg = $request->user()?->deviceConfig;

        return response()->json([
            'is_face_active' => $devCfg?->is_face_active ?? $config->is_face_active,
            'is_qr_active' => $devCfg?->is_qr_active ?? $config->is_qr_active,
            'is_finger_active' => $config->is_finger_active,
            'is_emoney_active' => $devCfg?->is_emoney_active ?? $config->is_emoney_active,
            'jam_masuk_batas' => $devCfg?->jam_masuk_batas ?? $config->jam_masuk_batas,
            'jam_pulang_mulai' => $devCfg?->jam_pulang_mulai ?? $config->jam_pulang_mulai,
        ]);
    }

    public function verifyPin(Request $request): JsonResponse
    {
        $data = $request->validate([
            'pin' => ['required', 'string'],
        ]);

        $config = AuthConfig::current();
        $expectedPin = $request->user()?->deviceConfig?->kiosk_pin ?: $config->kiosk_pin;
        $valid = hash_equals((string) $expectedPin, (string) $data['pin']);

        if (! $valid) {
            self::logAudit('VERIFY_KIOSK_PIN_FAILED', 'Percobaan PIN Kiosk gagal.');

            return response()->json(['valid' => false, 'message' => 'PIN Administrator salah.'], 422);
        }

        self::logAudit('VERIFY_KIOSK_PIN', 'Verifikasi PIN Kiosk berhasil.');

        return response()->json(['valid' => true]);
    }

    public function searchUsers(Request $request): JsonResponse
    {
        $q = trim((string) $request->get('q', ''));
        $query = MasterUser::with(['userGroup', 'kelas'])
            ->whereHas('userGroup', fn ($g) => $g->where('is_device_group', false));

        if ($q !== '') {
            $query->where(function ($sub) use ($q) {
                $sub->where('nomer_induk', 'like', "%{$q}%")
                    ->orWhere('nama_lengkap', 'like', "%{$q}%");
            });
        }

        $users = $query->orderBy('nama_lengkap')->limit(20)->get()->map(fn (MasterUser $u) => [
            'uid' => $u->uid,
            'nomer_induk' => $u->nomer_induk,
            'nama_lengkap' => $u->nama_lengkap,
            'group' => $u->userGroup?->user_group ?? '-',
            'kelas' => $u->kelas ? $u->kelas->nama_kelas.' '.$u->kelas->jurusan : '-',
            'id_face' => $u->id_face,
            'id_qr' => $u->id_qr,
            'has_emoney' => ! empty($u->id_emoney),
        ]);

        return response()->json(['users' => $users]);
    }

    public function registerFace(Request $request): JsonResponse
    {
        $data = $request->validate([
            'user_uid' => ['required', 'exists:master_users,uid'],
            'image_base64' => ['required', 'string'],
            'replace_existing' => ['sometimes', 'boolean'],
        ]);

        $user = MasterUser::findOrFail($data['user_uid']);

        try {
            $response = Http::timeout(15)->post(
                rtrim(config('absensi.face_service_url'), '/').'/extract',
                ['image_base64' => $data['image_base64']]
            );
        } catch (\Throwable $e) {
            return response()->json([
                'message' => 'Face AI Service tidak terjangkau: '.$e->getMessage(),
            ], 503);
        }

        if (! $response->successful()) {
            return response()->json([
                'message' => $response->json('detail', 'Wajah tidak terdeteksi atau gagal liveness check.'),
            ], 422);
        }

        $payload = $response->json();
        $embedding = $payload['embedding'] ?? null;

        if (! is_array($embedding) || count($embedding) < 64) {
            return response()->json(['message' => 'Embedding wajah tidak valid.'], 422);
        }

        if ($request->boolean('replace_existing')) {
            FaceEmbedding::where('master_user_uid', $user->uid)->get()->each->delete();
        }

        // Only store the numerical embedding matrix — NEVER save face photos
        FaceEmbedding::create([
            'master_user_uid' => $user->uid,
            'embedding_vector' => $embedding,
        ]);

        $faceRef = $user->id_face ?: 'FACE-'.strtoupper(Str::random(8));
        $user->update(['id_face' => $faceRef]);
        Cache::forget('face_candidates_all');

        self::logAudit(
            'REGISTER_FACE',
            "Pendaftaran embedding wajah untuk {$user->nama_lengkap} ({$user->nomer_induk}) melalui Kiosk."
        );

        return response()->json([
            'message' => "Wajah {$user->nama_lengkap} berhasil didaftarkan (hanya matriks vektor disimpan).",
            'id_face' => $faceRef,
            'liveness_score' => $payload['liveness_score'] ?? null,
        ]);
    }

    public function regenerateQr(Request $request): JsonResponse
    {
        $data = $request->validate([
            'user_uid' => ['required', 'exists:master_users,uid'],
        ]);

        $user = MasterUser::findOrFail($data['user_uid']);
        $newQr = 'QR-'.strtoupper(Str::random(10));
        $user->update(['id_qr' => $newQr]);

        self::logAudit(
            'REGENERATE_QR',
            "Regenerate QR ID untuk {$user->nama_lengkap} ({$user->nomer_induk}) melalui Kiosk."
        );

        return response()->json([
            'message' => 'QR ID berhasil diperbarui.',
            'id_qr' => $newQr,
        ]);
    }

    public function registerEmoney(Request $request): JsonResponse
    {
        $data = $request->validate([
            'user_uid' => ['required', 'exists:master_users,uid'],
            'id_emoney' => ['required', 'string', 'max:100'],
        ]);

        $uidCard = strtoupper(trim($data['id_emoney']));
        if ($uidCard === '') {
            return response()->json(['message' => 'UID ID Card tidak valid.'], 422);
        }

        $user = MasterUser::findOrFail($data['user_uid']);

        $duplicate = MasterUser::where('id_emoney', $uidCard)
            ->where('uid', '!=', $user->uid)
            ->first();
        if ($duplicate) {
            return response()->json([
                'message' => "ID Card ini sudah terdaftar pada {$duplicate->nama_lengkap} ({$duplicate->nomer_induk}).",
            ], 422);
        }

        $user->update(['id_emoney' => $uidCard]);

        self::logAudit(
            'REGISTER_EMONEY',
            "Mendaftarkan ID Card untuk {$user->nama_lengkap} ({$user->nomer_induk})."
        );

        return response()->json([
            'message' => "ID Card berhasil didaftarkan untuk {$user->nama_lengkap}.",
            'has_emoney' => true,
        ]);
    }

    public function testScan(Request $request): JsonResponse
    {
        $data = $request->validate([
            'type' => ['required', 'in:face,qr,emoney'],
            'id_qr' => ['nullable', 'string'],
            'id_emoney' => ['nullable', 'string'],
            'image_base64' => ['nullable', 'string'],
            'challenge_frames_base64' => ['nullable', 'array'],
            'liveness_enabled' => ['nullable', 'boolean'],
        ]);

        if ($data['type'] === 'emoney') {
            $emoney = strtoupper(trim((string) ($data['id_emoney'] ?? '')));
            if ($emoney === '') {
                return response()->json(['matched' => false, 'message' => 'UID ID Card kosong.'], 422);
            }
            $user = MasterUser::with(['kelas', 'userGroup'])->where('id_emoney', $emoney)->first();
            if (! $user) {
                return response()->json(['matched' => false, 'message' => 'ID Card tidak terdaftar.'], 404);
            }

            return response()->json([
                'matched' => true,
                'message' => "ID Card Cocok: {$user->nama_lengkap} ({$user->nomer_induk})",
                'user' => [
                    'nomer_induk' => $user->nomer_induk,
                    'nama_lengkap' => $user->nama_lengkap,
                    'kelas' => $user->kelas ? $user->kelas->nama_kelas.' '.$user->kelas->jurusan : ($user->userGroup?->user_group ?? '-'),
                ],
            ]);
        }

        if ($data['type'] === 'qr') {
            $qr = trim((string) ($data['id_qr'] ?? ''));
            if ($qr === '') {
                return response()->json(['matched' => false, 'message' => 'Kode QR kosong.'], 422);
            }
            $user = MasterUser::with(['kelas', 'userGroup'])->where('id_qr', $qr)->first();
            if (! $user) {
                return response()->json(['matched' => false, 'message' => "QR ({$qr}) tidak terdaftar."], 404);
            }

            return response()->json([
                'matched' => true,
                'message' => "QR Cocok: {$user->nama_lengkap} ({$user->nomer_induk})",
                'user' => [
                    'nomer_induk' => $user->nomer_induk,
                    'nama_lengkap' => $user->nama_lengkap,
                    'kelas' => $user->kelas ? $user->kelas->nama_kelas.' '.$user->kelas->jurusan : ($user->userGroup?->user_group ?? '-'),
                ],
            ]);
        }

        if (empty($data['image_base64'])) {
            return response()->json(['matched' => false, 'message' => 'Frame kamera kosong.'], 422);
        }

        $candidates = Cache::remember('face_candidates_all', 60, function () {
            return FaceEmbedding::whereHas('masterUser', fn ($q) => $q->where('is_delete', false))
                ->get(['master_user_uid', 'embedding_vector'])
                ->map(fn (FaceEmbedding $fe) => [
                    'user_uid' => $fe->master_user_uid,
                    'embedding' => $fe->embedding_vector,
                ])->values()->all();
        });

        if (empty($candidates)) {
            return response()->json(['matched' => false, 'message' => 'Belum ada data biometrik wajah terdaftar.'], 404);
        }

        try {
            $response = Http::timeout(15)->post(
                rtrim(config('absensi.face_service_url'), '/').'/match',
                [
                    'image_base64' => $data['image_base64'],
                    'challenge_frames_base64' => $data['challenge_frames_base64'] ?? null,
                    'candidates' => $candidates,
                    'threshold' => config('absensi.face_match_threshold', 0.45),
                    'liveness_enabled' => $request->boolean('liveness_enabled', true),
                ]
            );
        } catch (\Throwable $e) {
            return response()->json([
                'matched' => false,
                'message' => 'Face AI Service tidak terjangkau: '.$e->getMessage(),
            ], 503);
        }

        if (! $response->successful()) {
            return response()->json([
                'matched' => false,
                'message' => $response->json('detail', 'Wajah tidak cocok atau gagal liveness.'),
            ], $response->status());
        }

        $matchedUid = $response->json('matched_user_uid');
        $user = MasterUser::with(['kelas', 'userGroup'])->find($matchedUid);
        if (! $user) {
            return response()->json(['matched' => false, 'message' => 'User hasil pencocokan tidak ditemukan.'], 404);
        }

        return response()->json([
            'matched' => true,
            'similarity' => $response->json('similarity'),
            'liveness_score' => $response->json('liveness_score'),
            'message' => "Wajah Cocok: {$user->nama_lengkap} ({$user->nomer_induk})",
            'user' => [
                'nomer_induk' => $user->nomer_induk,
                'nama_lengkap' => $user->nama_lengkap,
                'kelas' => $user->kelas ? $user->kelas->nama_kelas.' '.$user->kelas->jurusan : ($user->userGroup?->user_group ?? '-'),
            ],
        ]);
    }

    public function scanQr(Request $request): JsonResponse
    {
        $data = $request->validate([
            'id_qr' => ['required', 'string'],
        ]);

        $config = AuthConfig::current();
        if (! $config->is_qr_active) {
            return response()->json(['message' => 'Metode absensi QR sedang dinonaktifkan.'], 403);
        }

        $user = MasterUser::with(['kelas', 'userGroup'])
            ->where('id_qr', trim($data['id_qr']))
            ->first();

        if (! $user) {
            return response()->json(['message' => 'QR ID Card tidak dikenali.'], 404);
        }

        return $this->recordAttendance($user, 'qr');
    }

    public function scanEmoney(Request $request): JsonResponse
    {
        $data = $request->validate([
            'id_emoney' => ['required', 'string', 'max:100'],
        ]);

        $config = AuthConfig::current();
        $devCfg = $request->user()?->deviceConfig;
        $isActive = (bool) ($devCfg?->is_emoney_active ?? $config->is_emoney_active);

        if (! $isActive) {
            return response()->json(['message' => 'Metode absensi ID Card sedang dinonaktifkan.'], 503);
        }

        $user = MasterUser::with(['kelas', 'userGroup'])
            ->where('id_emoney', strtoupper(trim($data['id_emoney'])))
            ->first();

        if (! $user) {
            return response()->json(['message' => 'ID Card tidak terdaftar.'], 404);
        }

        return $this->recordAttendance($user, 'emoney');
    }

    public function checkFacePosition(Request $request): JsonResponse
    {
        $data = $request->validate([
            'image_base64' => ['required', 'string'],
        ]);

        if (! AuthConfig::current()->is_face_active) {
            return response()->json(['has_face' => false, 'centered' => false, 'too_far' => false]);
        }

        try {
            $response = Http::timeout(4)->post(
                rtrim(config('absensi.face_service_url'), '/').'/check-position',
                ['image_base64' => $data['image_base64']]
            );

            if ($response->successful()) {
                return response()->json($response->json());
            }
        } catch (\Throwable) {
            // Silently ignore transient check errors during standby
        }

        return response()->json(['has_face' => false, 'centered' => false, 'too_far' => false]);
    }

    public function scanFace(Request $request): JsonResponse
    {
        $data = $request->validate([
            'image_base64' => ['required', 'string'],
            'challenge_frames_base64' => ['nullable', 'array'],
            'id_qr' => ['nullable', 'string'],
            'liveness_enabled' => ['nullable', 'boolean'],
        ]);

        $config = AuthConfig::current();
        if (! $config->is_face_active) {
            return response()->json(['message' => 'Metode Face Recognition sedang dinonaktifkan.'], 403);
        }

        $targetUser = null;
        if (! empty($data['id_qr'])) {
            $targetUser = MasterUser::where('id_qr', trim($data['id_qr']))->first();
            if (! $targetUser) {
                return response()->json(['message' => 'QR ID Card tidak ditemukan.'], 404);
            }
        }

        if ($targetUser) {
            $candidates = FaceEmbedding::where('master_user_uid', $targetUser->uid)
                ->get(['master_user_uid', 'embedding_vector'])
                ->map(fn (FaceEmbedding $fe) => [
                    'user_uid' => $fe->master_user_uid,
                    'embedding' => $fe->embedding_vector,
                ])->values()->all();
        } else {
            $candidates = Cache::remember('face_candidates_all', 60, function () {
                return FaceEmbedding::whereHas('masterUser', fn ($q) => $q->where('is_delete', false))
                    ->get(['master_user_uid', 'embedding_vector'])
                    ->map(fn (FaceEmbedding $fe) => [
                        'user_uid' => $fe->master_user_uid,
                        'embedding' => $fe->embedding_vector,
                    ])->values()->all();
            });
        }

        if (empty($candidates)) {
            return response()->json(['message' => 'Belum ada data biometrik wajah terdaftar.'], 404);
        }

        try {
            $response = Http::timeout(15)->post(
                rtrim(config('absensi.face_service_url'), '/').'/match',
                [
                    'image_base64' => $data['image_base64'],
                    'challenge_frames_base64' => $data['challenge_frames_base64'] ?? null,
                    'candidates' => $candidates,
                    'threshold' => config('absensi.face_match_threshold', 0.45),
                    'liveness_enabled' => $request->boolean('liveness_enabled', true),
                ]
            );
        } catch (\Throwable $e) {
            return response()->json([
                'message' => 'Face AI Service tidak terjangkau: '.$e->getMessage(),
            ], 503);
        }

        if (! $response->successful()) {
            return response()->json([
                'message' => $response->json('detail', 'Wajah tidak cocok atau gagal liveness detection.'),
            ], 422);
        }

        $matchedUid = $response->json('matched_user_uid');
        $similarity = $response->json('similarity');

        if (! $matchedUid) {
            return response()->json(['message' => 'Wajah tidak dikenali di database.'], 404);
        }

        $user = MasterUser::with(['kelas', 'userGroup'])->find($matchedUid);
        if (! $user) {
            return response()->json(['message' => 'User hasil pencocokan tidak ditemukan.'], 404);
        }

        $via = $targetUser ? 'face_qr' : 'face';

        return $this->recordAttendance($user, $via, [
            'similarity' => $similarity,
            'liveness_score' => $response->json('liveness_score'),
        ]);
    }

    private function recordAttendance(MasterUser $user, string $via, array $extra = []): JsonResponse
    {
        $now = now();
        $today = $now->toDateString();
        $cooldownMinutes = config('absensi.cooldown_minutes', 5);

        $latestToday = MasterAbsensi::where('nomer_induk', $user->nomer_induk)
            ->whereDate('tanggal', $today)
            ->orderByDesc('time_stamp')
            ->first();

        $hasApprovedIzin = PermohonanIzin::where('nomer_induk', $user->nomer_induk)
            ->whereDate('izin_tanggal', $today)
            ->where('status_approval', 'Disetujui')
            ->exists();

        if ($hasApprovedIzin || ($latestToday && in_array($latestToday->status, ['Izin', 'Sakit', 'Dispensasi'], true))) {
            return response()->json([
                'status' => 'rejected_izin',
                'message' => "Absen ditolak: {$user->nama_lengkap} memiliki izin yang sudah disetujui hari ini.",
                'user' => [
                    'nomer_induk' => $user->nomer_induk,
                    'nama_lengkap' => $user->nama_lengkap,
                    'kelas' => $user->kelas ? $user->kelas->nama_kelas.' '.$user->kelas->jurusan : '-',
                ],
            ], 403);
        }

        if ($latestToday && $latestToday->time_stamp->diffInMinutes($now) < $cooldownMinutes) {
            return response()->json([
                'status' => 'cooldown',
                'message' => "{$user->nama_lengkap} baru saja melakukan absensi. Tunggu {$cooldownMinutes} menit.",
                'user' => [
                    'nomer_induk' => $user->nomer_induk,
                    'nama_lengkap' => $user->nama_lengkap,
                    'kelas' => $user->kelas ? $user->kelas->nama_kelas.' '.$user->kelas->jurusan : '-',
                ],
            ], 429);
        }

        $config = AuthConfig::current();
        $devCfg = auth()->user()?->deviceConfig;
        $schedule = $user->resolveAttendanceSchedule($config, $devCfg);
        $currentTime = $now->format('H:i:s');
        $isPulangWindow = $currentTime >= $schedule['jam_pulang_mulai'];

        if ($latestToday) {
            if ($isPulangWindow) {
                $latestToday->update([
                    'jam_keluar' => $currentTime,
                    'time_stamp' => $now,
                ]);
                $absensi = $latestToday;
                $eventLabel = 'Absen Pulang';
            } else {
                $status = $currentTime > $schedule['jam_masuk_batas'] ? 'Terlambat' : 'Hadir';
                $latestToday->update([
                    'absen_via' => $via,
                    'jam_masuk' => $currentTime,
                    'status' => $status,
                    'time_stamp' => $now,
                ]);
                $absensi = $latestToday;
                $eventLabel = 'Absen Masuk';
            }
        } elseif ($isPulangWindow) {
            $absensi = MasterAbsensi::create([
                'nomer_induk' => $user->nomer_induk,
                'absen_via' => $via,
                'tanggal' => $today,
                'jam_keluar' => $currentTime,
                'status' => 'Hadir',
                'time_stamp' => $now,
            ]);
            $eventLabel = 'Absen Pulang';
        } else {
            $status = $currentTime > $schedule['jam_masuk_batas'] ? 'Terlambat' : 'Hadir';
            $absensi = MasterAbsensi::create([
                'nomer_induk' => $user->nomer_induk,
                'absen_via' => $via,
                'tanggal' => $today,
                'jam_masuk' => $currentTime,
                'status' => $status,
                'time_stamp' => $now,
            ]);
            $eventLabel = 'Absen Masuk';
        }

        if (app()->environment('local')) {
            SendAttendanceNotificationJob::dispatchSync($user->uid, $absensi->uid, $eventLabel);
        } else {
            SendAttendanceNotificationJob::dispatch($user->uid, $absensi->uid, $eventLabel);
        }

        return response()->json([
            'status' => 'success',
            'event' => $eventLabel,
            'message' => "{$eventLabel} berhasil untuk {$user->nama_lengkap}",
            'absensi' => [
                'status' => $absensi->status,
                'absen_via' => $absensi->absen_via,
                'waktu' => $now->format('H:i:s'),
            ],
            'user' => [
                'nomer_induk' => $user->nomer_induk,
                'nama_lengkap' => $user->nama_lengkap,
                'kelas' => $user->kelas ? $user->kelas->nama_kelas.' '.$user->kelas->jurusan : ($user->userGroup?->user_group ?? '-'),
            ],
            ...$extra,
        ]);
    }
}
