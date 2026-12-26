<?php

namespace App\Http\Controllers;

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

        return view('approve_izin.index', compact('izins'));
    }

    public function approve(Request $request, PermohonanIzin $permohonanIzin): RedirectResponse
    {
        $user = $request->user();
        if (! $user->isAdmin() && $permohonanIzin->approver_uid !== $user->uid) {
            abort(403, 'Anda bukan approver untuk permohonan izin ini.');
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
                'status' => $absenStatus,
                'time_stamp' => $permohonanIzin->izin_tanggal->toDateString().' 07:00:00',
                'keterangan' => 'Permohonan '.$permohonanIzin->jenis_izin.' disetujui: '.($permohonanIzin->keterangan ?? '-'),
            ]
        );

        self::logAudit('APPROVE_IZIN', "Menyetujui izin {$permohonanIzin->nama_user} ({$permohonanIzin->izin_tanggal->toDateString()})");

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

        return back()->with('success', 'Permohonan izin ditolak.');
    }
}
