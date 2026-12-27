<?php

namespace App\Http\Controllers;

use App\Jobs\SendIzinNotificationJob;
use App\Models\MasterAbsensi;
use App\Models\PermohonanIzin;
use App\Traits\LogsActivity;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ApproveIzinController extends Controller
{
    use LogsActivity;

    public function index(Request $request): View
    {
        $user = $request->user();
        $query = PermohonanIzin::with('user.kelas')
            ->orderByRaw("FIELD(status_approval, 'Pending', 'Disetujui', 'Ditolak')")
            ->orderByDesc('izin_tanggal');

        if (! $user->isAdmin()) {
            $query->where('approver_uid', $user->uid)
                ->where('status_approval', 'Pending');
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

        $existingAbsensiMap = [];
        foreach ($izins as $item) {
            $abs = MasterAbsensi::where('nomer_induk', $item->nomer_induk)
                ->whereDate('tanggal', $item->izin_tanggal->toDateString())
                ->whereNotIn('status', ['Izin', 'Sakit', 'Dispensasi'])
                ->first();
            if ($abs) {
                $existingAbsensiMap[$item->uid] = [
                    'status' => $abs->status,
                    'jam_masuk' => $abs->jam_masuk ? substr((string) $abs->jam_masuk, 0, 5) : '-',
                    'jam_keluar' => $abs->jam_keluar ? substr((string) $abs->jam_keluar, 0, 5) : '-',
                ];
            }
        }

        return view('approve_izin.index', compact('izins', 'existingAbsensiMap'));
    }

    public function approve(Request $request, PermohonanIzin $permohonanIzin): RedirectResponse
    {
        $user = $request->user();
        if (! $user->isAdmin() && $permohonanIzin->approver_uid !== $user->uid) {
            abort(403, 'Anda bukan approver untuk permohonan izin ini.');
        }

        $existingAbsensi = MasterAbsensi::where('nomer_induk', $permohonanIzin->nomer_induk)
            ->whereDate('tanggal', $permohonanIzin->izin_tanggal->toDateString())
            ->whereNotIn('status', ['Izin', 'Sakit', 'Dispensasi'])
            ->first();

        if ($existingAbsensi && ! $request->boolean('force_replace')) {
            return back()->withErrors([
                'approve' => "User sudah tercatat absen ({$existingAbsensi->status}) pada tanggal {$permohonanIzin->izin_tanggal->format('d/m/Y')}. Pilih Reject atau konfirmasi ganti data absensi.",
            ]);
        }

        $permohonanIzin->update([
            'status_approval' => 'Disetujui',
            'approved_at' => now(),
            'reject_reason' => null,
        ]);

        $absenStatus = in_array($permohonanIzin->jenis_izin, ['Izin', 'Sakit', 'Dispensasi'], true)
            ? $permohonanIzin->jenis_izin
            : 'Izin';
        MasterAbsensi::updateOrCreate(
            [
                'nomer_induk' => $permohonanIzin->nomer_induk,
                'tanggal' => $permohonanIzin->izin_tanggal->toDateString(),
            ],
            [
                'absen_via' => 'manual',
                'jam_masuk' => null,
                'jam_keluar' => null,
                'status' => $absenStatus,
                'time_stamp' => $permohonanIzin->izin_tanggal->toDateString().' 07:00:00',
                'keterangan' => 'Permohonan '.$permohonanIzin->jenis_izin.' disetujui: '.($permohonanIzin->keterangan ?? '-'),
            ]
        );

        self::logAudit('APPROVE_IZIN', "Menyetujui izin {$permohonanIzin->nama_user} ({$permohonanIzin->izin_tanggal->toDateString()})");

        if (app()->environment('local')) {
            SendIzinNotificationJob::dispatchSync($permohonanIzin->uid, 'approved');
        } else {
            SendIzinNotificationJob::dispatch($permohonanIzin->uid, 'approved');
        }

        return back()->with('success', 'Permohonan izin disetujui dan tercatat ke Master Absensi.');
    }

    public function reject(Request $request, PermohonanIzin $permohonanIzin): RedirectResponse
    {
        $user = $request->user();
        if (! $user->isAdmin() && $permohonanIzin->approver_uid !== $user->uid) {
            abort(403, 'Anda bukan approver untuk permohonan izin ini.');
        }

        $data = $request->validate([
            'reject_reason' => ['required', 'string', 'max:500'],
        ]);

        $permohonanIzin->update([
            'status_approval' => 'Ditolak',
            'approved_at' => now(),
            'reject_reason' => $data['reject_reason'],
        ]);

        self::logAudit('REJECT_IZIN', "Menolak izin {$permohonanIzin->nama_user} ({$permohonanIzin->izin_tanggal->toDateString()}): {$data['reject_reason']}");

        if (app()->environment('local')) {
            SendIzinNotificationJob::dispatchSync($permohonanIzin->uid, 'rejected');
        } else {
            SendIzinNotificationJob::dispatch($permohonanIzin->uid, 'rejected');
        }

        return back()->with('success', 'Permohonan izin ditolak.');
    }
}
