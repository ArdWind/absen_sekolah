<?php

namespace App\Http\Controllers;

use App\Models\Kelas;
use App\Models\MasterAbsensi;
use App\Models\MasterUser;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PeringkatController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $start = $request->get('start_date', now()->startOfMonth()->toDateString());
        $end = $request->get('end_date', now()->toDateString());
        $kelasUid = $request->get('kelas_uid');

        $userQuery = MasterUser::with('kelas')
            ->whereHas('userGroup', fn ($q) => $q->where('is_device_group', false)->where('is_admin_group', false));

        if ($user->isWaliKelasScope()) {
            $userQuery->where('kelas_uid', $user->kelas_uid);
        } elseif ($kelasUid) {
            $userQuery->where('kelas_uid', $kelasUid);
        }

        if ($q = trim((string) $request->get('q', ''))) {
            $userQuery->where(function ($sub) use ($q) {
                $sub->where('nomer_induk', 'like', "%{$q}%")
                    ->orWhere('nama_lengkap', 'like', "%{$q}%")
                    ->orWhereHas('kelas', fn ($k) => $k->where('nama_kelas', 'like', "%{$q}%")->orWhere('jurusan', 'like', "%{$q}%"));
            });
        }

        $stats = MasterAbsensi::select(
            'nomer_induk',
            DB::raw("SUM(CASE WHEN status = 'Hadir' THEN 1 ELSE 0 END) as tepat_waktu"),
            DB::raw("SUM(CASE WHEN status = 'Terlambat' THEN 1 ELSE 0 END) as terlambat"),
            DB::raw("SUM(CASE WHEN status IN ('Hadir','Terlambat') THEN 1 ELSE 0 END) as total_hadir")
        )
            ->whereDate('tanggal', '>=', $start)
            ->whereDate('tanggal', '<=', $end)
            ->groupBy('nomer_induk')
            ->get()
            ->keyBy('nomer_induk');

        $allRanked = $userQuery->get()->map(function ($u) use ($stats) {
            $s = $stats->get($u->nomer_induk);
            $tepat = (int) ($s->tepat_waktu ?? 0);
            $telat = (int) ($s->terlambat ?? 0);
            $u->tepat_waktu = $tepat;
            $u->terlambat_count = $telat;
            $u->total_hadir = (int) ($s->total_hadir ?? 0);
            $u->skor = ($tepat * 10) + ($telat * 5);

            return $u;
        })->sortByDesc('skor')->values();

        $perPage = 10;
        $page = max(1, (int) $request->get('page', 1));
        $ranked = new LengthAwarePaginator(
            $allRanked->forPage($page, $perPage)->values(),
            $allRanked->count(),
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        $kelasList = Kelas::orderBy('nama_kelas')->get();

        return view('peringkat.index', compact('ranked', 'start', 'end', 'kelasList', 'kelasUid'));
    }
}
