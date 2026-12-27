<?php

namespace App\Http\Controllers;

use App\Jobs\SendIzinNotificationJob;
use App\Models\AuthConfig;
use App\Models\MasterAbsensi;
use App\Models\MasterUser;
use App\Models\PermohonanIzin;
use App\Traits\LogsActivity;
use Aws\S3\S3Client;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class PermohonanIzinController extends Controller
{
    use LogsActivity;

    public function index(Request $request): View
    {
        $user = $request->user();
        $query = PermohonanIzin::with('user.kelas')->orderByDesc('izin_tanggal')->orderByDesc('created_at');

        if ($user->isPersonalScopeOnly()) {
            $query->where('nomer_induk', $user->nomer_induk);
        } elseif (! $user->isAdmin()) {
            $groupLower = strtolower((string) ($user->userGroup?->user_group ?? ''));
            if (str_contains($groupLower, 'wali') && $user->kelas_uid) {
                $query->where(function ($sub) use ($user) {
                    $sub->where('nomer_induk', $user->nomer_induk)
                        ->orWhereHas('user', fn ($u) => $u->where('kelas_uid', $user->kelas_uid));
                });
            } elseif (str_contains($groupLower, 'guru')) {
                $query->where('nomer_induk', $user->nomer_induk);
            }
        }

        if ($q = trim((string) $request->get('q', ''))) {
            $query->where(function ($sub) use ($q) {
                $sub->where('nomer_induk', 'like', "%{$q}%")
                    ->orWhere('nama_user', 'like', "%{$q}%")
                    ->orWhere('jenis_izin', 'like', "%{$q}%")
                    ->orWhere('status_approval', 'like', "%{$q}%")
                    ->orWhere('izin_tanggal', 'like', "%{$q}%")
                    ->orWhere('keterangan', 'like', "%{$q}%");
            });
        }

        $izins = $query->paginate(10)->withQueryString();

        return view('izin.index', compact('izins'));
    }

    public function store(Request $request): RedirectResponse
    {
        $targetUser = $request->user();

        $data = $request->validate([
            'izin_tanggal' => ['required', 'date'],
            'jenis_izin' => ['required', 'in:Izin,Sakit,Dispensasi'],
            'keterangan' => ['nullable', 'string', 'max:1000'],
            'lampiran' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ]);

        $lampiranKey = null;
        if ($request->hasFile('lampiran')) {
            try {
                $lampiranKey = $this->uploadToMinio($request->file('lampiran'), $targetUser->nomer_induk);
            } catch (\Throwable $e) {
                return back()->withInput()->withErrors(['lampiran' => 'Gagal upload lampiran ke MinIO: '.$e->getMessage()]);
            }
        }

        [$approverUid, $approverName] = $this->resolveApprover($targetUser);

        $izin = PermohonanIzin::create([
            'nomer_induk' => $targetUser->nomer_induk,
            'nama_user' => $targetUser->nama_lengkap,
            'izin_tanggal' => $data['izin_tanggal'],
            'jenis_izin' => $data['jenis_izin'],
            'keterangan' => $data['keterangan'] ?? null,
            'lampiran' => $lampiranKey,
            'approver_uid' => $approverUid,
            'approver_name' => $approverName,
            'status_approval' => 'Pending',
        ]);

        if (app()->environment('local')) {
            SendIzinNotificationJob::dispatchSync($izin->uid, 'created');
        } else {
            SendIzinNotificationJob::dispatch($izin->uid, 'created');
        }

        self::logAudit('CREATE_IZIN', "Pengajuan {$izin->jenis_izin} oleh {$izin->nama_user} ({$izin->nomer_induk}) tanggal {$izin->izin_tanggal->toDateString()}");

        return back()->with('success', 'Permohonan izin berhasil diajukan.');
    }

    public function update(Request $request, PermohonanIzin $permohonanIzin): RedirectResponse
    {
        if (! $request->user()?->isAdmin()) {
            abort(403, 'Anda tidak mempunyai akses ke halaman ini.');
        }

        if ($permohonanIzin->status_approval !== 'Disetujui') {
            return back()->withErrors(['izin' => 'Hanya permohonan izin yang sudah disetujui yang dapat diedit oleh Admin.']);
        }

        $data = $request->validate([
            'izin_tanggal' => ['required', 'date'],
            'jenis_izin' => ['required', 'in:Izin,Sakit,Dispensasi'],
            'keterangan' => ['nullable', 'string', 'max:1000'],
            'status_approval' => ['required', 'in:Pending,Disetujui,Ditolak'],
            'reject_reason' => ['nullable', 'string', 'max:500'],
            'lampiran' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ]);

        $lampiranKey = $permohonanIzin->lampiran;
        if ($request->hasFile('lampiran')) {
            try {
                $lampiranKey = $this->uploadToMinio($request->file('lampiran'), $permohonanIzin->nomer_induk);
            } catch (\Throwable $e) {
                return back()->withErrors(['lampiran' => 'Gagal upload lampiran ke MinIO: '.$e->getMessage()]);
            }
        }

        $isFinalized = in_array($data['status_approval'], ['Disetujui', 'Ditolak'], true);

        $permohonanIzin->update([
            'izin_tanggal' => $data['izin_tanggal'],
            'jenis_izin' => $data['jenis_izin'],
            'keterangan' => $data['keterangan'] ?? null,
            'status_approval' => $data['status_approval'],
            'approved_at' => $isFinalized ? ($permohonanIzin->approved_at ?? now()) : null,
            'reject_reason' => $data['status_approval'] === 'Ditolak' ? ($data['reject_reason'] ?? $permohonanIzin->reject_reason) : null,
            'lampiran' => $lampiranKey,
        ]);

        if ($data['status_approval'] === 'Disetujui') {
            $absenStatus = in_array($data['jenis_izin'], ['Izin', 'Sakit', 'Dispensasi'], true)
                ? $data['jenis_izin']
                : 'Izin';
            MasterAbsensi::updateOrCreate(
                [
                    'nomer_induk' => $permohonanIzin->nomer_induk,
                    'tanggal' => $data['izin_tanggal'],
                ],
                [
                    'absen_via' => 'manual',
                    'status' => $absenStatus,
                    'time_stamp' => $data['izin_tanggal'].' 07:00:00',
                    'keterangan' => 'Permohonan '.$data['jenis_izin'].' disetujui: '.($data['keterangan'] ?? '-'),
                ]
            );
        }

        self::logAudit('UPDATE_IZIN', "Memperbarui izin {$permohonanIzin->nama_user} ({$permohonanIzin->izin_tanggal->toDateString()}) -> {$data['status_approval']}");

        return back()->with('success', 'Permohonan izin berhasil diperbarui.');
    }

    public function downloadLampiran(PermohonanIzin $permohonanIzin): Response
    {
        if (empty($permohonanIzin->lampiran)) {
            return back()->withErrors(['lampiran' => 'Lampiran tidak ditemukan pada data izin ini.']);
        }

        try {
            [$client, $bucket] = $this->makeMinioClient();
            $result = $client->getObject([
                'Bucket' => $bucket,
                'Key' => $permohonanIzin->lampiran,
            ]);

            $filename = basename($permohonanIzin->lampiran);

            return response((string) $result['Body'], 200, [
                'Content-Type' => $result['ContentType'] ?? 'application/octet-stream',
                'Content-Disposition' => 'inline; filename="'.$filename.'"',
            ]);
        } catch (\Throwable $e) {
            return back()->withErrors([
                'lampiran' => 'Lampiran tidak dapat dibuka (file hilang di MinIO atau koneksi storage terputus): '.$e->getMessage(),
            ]);
        }
    }

    public function destroy(Request $request, PermohonanIzin $permohonanIzin): RedirectResponse
    {
        if (! $request->user()?->isAdmin()) {
            abort(403, 'Anda tidak mempunyai akses ke halaman ini.');
        }

        $info = "{$permohonanIzin->nama_user} ({$permohonanIzin->izin_tanggal->toDateString()})";
        $permohonanIzin->delete();

        self::logAudit('DELETE_IZIN', "Menghapus permohonan izin {$info}");

        return back()->with('success', 'Permohonan izin berhasil dihapus.');
    }

    /**
     * Resolve automatic approver:
     * - Murid/Siswa -> Wali Kelas of their class (fallback to kelas.wali_kelas name or Kepala Sekolah)
     * - Karyawan/non-student -> Kepala Sekolah
     *
     * @return array{0: ?string, 1: string}
     */
    private function resolveApprover(MasterUser $requester): array
    {
        $requester->loadMissing(['userGroup', 'kelas']);
        $groupLower = strtolower((string) ($requester->userGroup?->user_group ?? ''));
        $isStudent = in_array($groupLower, ['murid', 'siswa'], true);

        if ($isStudent && $requester->kelas_uid) {
            $waliUser = MasterUser::where('kelas_uid', $requester->kelas_uid)
                ->whereHas('userGroup', fn ($g) => $g->where(DB::raw('LOWER(user_group)'), 'like', '%wali%'))
                ->first();

            if ($waliUser) {
                return [$waliUser->uid, $waliUser->nama_lengkap];
            }

            if (! empty($requester->kelas?->wali_kelas)) {
                return [null, $requester->kelas->wali_kelas];
            }
        }

        $kepsek = MasterUser::whereHas('userGroup', fn ($g) => $g->where(DB::raw('LOWER(user_group)'), 'like', '%kepala%'))
            ->first();

        return $kepsek ? [$kepsek->uid, $kepsek->nama_lengkap] : [null, 'Kepala Sekolah'];
    }

    /**
     * @return array{0: S3Client, 1: string}
     */
    private function makeMinioClient(): array
    {
        $cfg = AuthConfig::current()->resolveMinioConfig();

        $client = new S3Client([
            'version' => 'latest',
            'region' => $cfg['region'] ?: 'us-east-1',
            'endpoint' => $cfg['endpoint'],
            'use_path_style_endpoint' => $cfg['use_path_style'],
            'credentials' => [
                'key' => $cfg['key'],
                'secret' => $cfg['secret'],
            ],
            'http' => ['timeout' => 10, 'connect_timeout' => 5],
        ]);

        return [$client, $cfg['bucket']];
    }

    private function uploadToMinio(UploadedFile $file, string $nomerInduk): string
    {
        [$client, $bucket] = $this->makeMinioClient();

        if (! $client->doesBucketExist($bucket)) {
            $client->createBucket(['Bucket' => $bucket]);
        }

        $ext = strtolower($file->getClientOriginalExtension() ?: 'bin');
        $key = "izin/{$nomerInduk}/".Str::uuid().".{$ext}";

        $client->putObject([
            'Bucket' => $bucket,
            'Key' => $key,
            'Body' => fopen($file->getRealPath(), 'rb'),
            'ContentType' => $file->getMimeType() ?: 'application/octet-stream',
        ]);

        return $key;
    }
}
