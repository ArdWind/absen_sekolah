<?php

namespace App\Http\Controllers;

use App\Models\Kelas;
use App\Models\MasterAbsensi;
use App\Models\MasterUser;
use App\Models\UserGroup;
use App\Traits\LogsActivity;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MasterAbsensiController extends Controller
{
    use LogsActivity;

    private function scopedQuery(Request $request)
    {
        $user = $request->user();
        $query = MasterAbsensi::with(['user.kelas', 'user.userGroup']);

        if ($user->isPersonalScopeOnly()) {
            $query->where('nomer_induk', $user->nomer_induk);
        } elseif (! $user->isAdmin()) {
            // Non-admin never sees Admin/Device attendance
            $query->whereHas('user.userGroup', fn ($g) => $g->where('is_admin_group', false)->where('is_device_group', false));

            $groupLower = strtolower((string) ($user->userGroup?->user_group ?? ''));
            if (str_contains($groupLower, 'guru') || str_contains($groupLower, 'wali')) {
                // Guru / Wali Kelas: own attendance + students (or their class for Wali Kelas)
                $query->where(function ($sub) use ($user) {
                    $sub->where('nomer_induk', $user->nomer_induk)
                        ->orWhereHas('user', function ($u) use ($user) {
                            $u->whereHas('userGroup', fn ($g) => $g->whereIn(DB::raw('LOWER(user_group)'), ['murid', 'siswa']));
                            if ($user->kelas_uid) {
                                $u->where('kelas_uid', $user->kelas_uid);
                            }
                        });
                });
            }
        }

        if ($q = trim((string) $request->get('q', ''))) {
            $query->where(function ($sub) use ($q) {
                $sub->where('nomer_induk', 'like', "%{$q}%")
                    ->orWhere('absen_via', 'like', "%{$q}%")
                    ->orWhere('status', 'like', "%{$q}%")
                    ->orWhere('tanggal', 'like', "%{$q}%")
                    ->orWhere('keterangan', 'like', "%{$q}%")
                    ->orWhereHas('user', function ($u) use ($q) {
                        $u->where('nama_lengkap', 'like', "%{$q}%")
                            ->orWhereHas('userGroup', fn ($g) => $g->where('user_group', 'like', "%{$q}%"))
                            ->orWhereHas('kelas', fn ($k) => $k->where('nama_kelas', 'like', "%{$q}%")->orWhere('jurusan', 'like', "%{$q}%"));
                    });
            });
        }
        if ($start = $request->get('start_date')) {
            $query->whereDate('tanggal', '>=', $start);
        }
        if ($end = $request->get('end_date')) {
            $query->whereDate('tanggal', '<=', $end);
        }
        if ($nomerInduk = $request->get('nomer_induk')) {
            $query->where('nomer_induk', 'like', "%{$nomerInduk}%");
        }
        if ($via = $request->get('absen_via')) {
            $query->where('absen_via', $via);
        }
        if ($status = $request->get('status')) {
            $query->where('status', $status);
        }
        if ($kelasUid = $request->get('kelas_uid')) {
            $query->whereHas('user', fn ($q) => $q->where('kelas_uid', $kelasUid));
        }
        if ($groupUid = $request->get('user_group_uid')) {
            $query->whereHas('user', fn ($q) => $q->where('user_group_uid', $groupUid));
        }

        return $query;
    }

    public function index(Request $request): View
    {
        $absensi = $this->scopedQuery($request)
            ->orderByDesc('tanggal')
            ->orderByDesc('time_stamp')
            ->paginate(10)
            ->withQueryString();

        $kelasList = Kelas::orderBy('nama_kelas')->get();
        $groupList = UserGroup::where('is_device_group', false)->orderBy('user_group')->get();
        $usersList = MasterUser::whereHas('userGroup', fn ($q) => $q->where('is_device_group', false))
            ->orderBy('nama_lengkap')
            ->get();

        return view('master_absensi.index', compact('absensi', 'kelasList', 'groupList', 'usersList'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nomer_induk' => ['required', 'exists:master_users,nomer_induk'],
            'tanggal' => ['required', 'date'],
            'jam_masuk' => ['nullable'],
            'jam_keluar' => ['nullable'],
            'status' => ['required', 'in:Hadir,Terlambat,Izin,Sakit,Dispensasi,Alfa'],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ]);

        MasterAbsensi::create([
            'nomer_induk' => $data['nomer_induk'],
            'absen_via' => 'manual',
            'tanggal' => $data['tanggal'],
            'jam_masuk' => $data['jam_masuk'] ?? null,
            'jam_keluar' => $data['jam_keluar'] ?? null,
            'status' => $data['status'],
            'time_stamp' => $data['tanggal'].' '.($data['jam_masuk'] ?? now()->format('H:i:s')),
            'keterangan' => $data['keterangan'] ?? 'Input manual',
        ]);

        self::logAudit('CREATE_ABSENSI', "Input manual absensi {$data['nomer_induk']} ({$data['status']}) tanggal {$data['tanggal']}");

        return back()->with('success', 'Data presensi berhasil ditambahkan.');
    }

    public function update(Request $request, MasterAbsensi $masterAbsensi): RedirectResponse
    {
        $data = $request->validate([
            'jam_masuk' => ['nullable'],
            'jam_keluar' => ['nullable'],
            'status' => ['required', 'in:Hadir,Terlambat,Izin,Sakit,Dispensasi,Alfa'],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ]);

        $masterAbsensi->update($data);
        self::logAudit('UPDATE_ABSENSI', "Koreksi absensi {$masterAbsensi->nomer_induk} tanggal {$masterAbsensi->tanggal->toDateString()} menjadi {$data['status']}");

        return back()->with('success', 'Data presensi berhasil diperbarui.');
    }

    public function destroy(MasterAbsensi $masterAbsensi): RedirectResponse
    {
        $info = "{$masterAbsensi->nomer_induk} ({$masterAbsensi->tanggal->toDateString()})";
        $masterAbsensi->delete();
        self::logAudit('DELETE_ABSENSI', "Menghapus data absensi {$info}");

        return back()->with('success', 'Data presensi berhasil dihapus.');
    }

    public function rekap(Request $request): View
    {
        $user = $request->user();
        $start = $request->get('start_date', now()->startOfMonth()->toDateString());
        $end = $request->get('end_date', now()->toDateString());
        $kelasUid = $request->get('kelas_uid');

        $query = MasterUser::with('kelas')
            ->whereHas('userGroup', fn ($q) => $q->where('is_device_group', false)->where('is_admin_group', false));

        if ($user->isPersonalScopeOnly()) {
            $query->where('nomer_induk', $user->nomer_induk);
        } elseif ($user->isWaliKelasScope()) {
            $query->where('kelas_uid', $user->kelas_uid);
        } elseif ($kelasUid) {
            $query->where('kelas_uid', $kelasUid);
        }

        if ($q = trim((string) $request->get('q', ''))) {
            $query->where(function ($sub) use ($q) {
                $sub->where('nomer_induk', 'like', "%{$q}%")
                    ->orWhere('nama_lengkap', 'like', "%{$q}%")
                    ->orWhereHas('kelas', fn ($k) => $k->where('nama_kelas', 'like', "%{$q}%")->orWhere('jurusan', 'like', "%{$q}%"));
            });
        }

        $users = $query->orderBy('nama_lengkap')->paginate(10)->withQueryString();

        $counts = MasterAbsensi::select(
            'nomer_induk',
            DB::raw("SUM(CASE WHEN status = 'Hadir' THEN 1 ELSE 0 END) as hadir"),
            DB::raw("SUM(CASE WHEN status = 'Terlambat' THEN 1 ELSE 0 END) as terlambat"),
            DB::raw("SUM(CASE WHEN status = 'Izin' THEN 1 ELSE 0 END) as izin"),
            DB::raw("SUM(CASE WHEN status = 'Sakit' THEN 1 ELSE 0 END) as sakit"),
            DB::raw("SUM(CASE WHEN status = 'Alfa' THEN 1 ELSE 0 END) as alfa")
        )
            ->whereDate('tanggal', '>=', $start)
            ->whereDate('tanggal', '<=', $end)
            ->groupBy('nomer_induk')
            ->get()
            ->keyBy('nomer_induk');

        $kelasList = Kelas::orderBy('nama_kelas')->get();

        return view('master_absensi.rekap', compact('users', 'counts', 'start', 'end', 'kelasList', 'kelasUid'));
    }

    public function cetak(Request $request): View
    {
        $startDate = $request->get('start_date', now()->startOfMonth()->toDateString());
        $endDate = $request->get('end_date', now()->toDateString());

        $request->merge([
            'start_date' => $startDate,
            'end_date' => $endDate,
        ]);

        $records = $this->scopedQuery($request)
            ->orderBy('tanggal')
            ->orderBy('time_stamp')
            ->get();

        $selectedKelas = $request->get('kelas_uid') ? Kelas::find($request->get('kelas_uid')) : null;
        $selectedGroup = $request->get('user_group_uid') ? UserGroup::find($request->get('user_group_uid')) : null;
        $selectedStatus = $request->get('status');

        self::logAudit('PRINT_LAPORAN_ABSENSI', "Membuka laporan resmi presensi {$startDate} s/d {$endDate} (".$records->count().' baris).');

        return view('master_absensi.cetak', compact('records', 'startDate', 'endDate', 'selectedKelas', 'selectedGroup', 'selectedStatus'));
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $records = $this->scopedQuery($request)->orderByDesc('tanggal')->get();

        self::logAudit('EXPORT_ABSENSI_CSV', 'Mengekspor laporan presensi Excel/CSV ('.$records->count().' baris).');

        return response()->streamDownload(function () use ($records) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, ['Tanggal', 'Nomor Induk', 'Nama Lengkap', 'Grup', 'Kelas', 'Via', 'Jam Masuk', 'Jam Keluar', 'Status', 'Keterangan']);
            foreach ($records as $row) {
                fputcsv($handle, [
                    $row->tanggal->translatedFormat('d M Y'),
                    $row->nomer_induk,
                    $row->user?->nama_lengkap ?? '-',
                    $row->user?->userGroup?->user_group ?? '-',
                    $row->user?->kelas ? $row->user->kelas->nama_kelas.' '.$row->user->kelas->jurusan : '-',
                    strtoupper($row->absen_via),
                    $row->jam_masuk ?? '-',
                    $row->jam_keluar ?? '-',
                    $row->status,
                    $row->keterangan ?? '',
                ]);
            }
            fclose($handle);
        }, 'laporan-absensi-'.now()->format('Ymd-His').'.csv');
    }
}
