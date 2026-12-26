<?php

namespace App\Http\Controllers;

use App\Models\MasterAbsensi;
use App\Models\MasterUser;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $today = now()->toDateString();

        $userQuery = MasterUser::with('kelas')
            ->whereHas('userGroup', fn ($q) => $q->where('is_device_group', false)->where('is_admin_group', false));

        $absensiQuery = MasterAbsensi::query()->with(['user.kelas']);

        if ($user->isPersonalScopeOnly()) {
            $userQuery->where('nomer_induk', $user->nomer_induk);
            $absensiQuery->where('nomer_induk', $user->nomer_induk);
        } elseif ($user->isWaliKelasScope()) {
            $userQuery->where('kelas_uid', $user->kelas_uid);
            $absensiQuery->whereHas('user', fn ($q) => $q->where('kelas_uid', $user->kelas_uid));
        }

        $totalTargetUsers = (clone $userQuery)->count();
        $todayRecords = (clone $absensiQuery)->whereDate('tanggal', $today)->get();

        $hadirHariIni = $todayRecords->whereIn('status', ['Hadir', 'Terlambat'])->count();
        $tepatWaktu = $todayRecords->where('status', 'Hadir')->count();
        $terlambat = $todayRecords->where('status', 'Terlambat')->count();
        $belumAbsen = max(0, $totalTargetUsers - $todayRecords->pluck('nomer_induk')->unique()->count());

        // 7-day trend
        $trendLabels = [];
        $trendHadir = [];
        $trendTerlambat = [];
        for ($i = 6; $i >= 0; $i--) {
            $date = Carbon::today()->subDays($i);
            $dateStr = $date->toDateString();
            $trendLabels[] = $date->translatedFormat('d M');

            $dayLogs = (clone $absensiQuery)->whereDate('tanggal', $dateStr)->get();
            $trendHadir[] = $dayLogs->where('status', 'Hadir')->count();
            $trendTerlambat[] = $dayLogs->where('status', 'Terlambat')->count();
        }

        $recentLogs = (clone $absensiQuery)
            ->orderByDesc('time_stamp')
            ->limit(10)
            ->get();

        // Peringkat Kedisiplinan Kehadiran (bulan berjalan)
        $rankStart = now()->startOfMonth()->toDateString();
        $rankEnd = now()->toDateString();

        $rankUserQuery = clone $userQuery;
        if ($q = trim((string) $request->get('q', ''))) {
            $rankUserQuery->where(function ($sub) use ($q) {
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
            ->whereDate('tanggal', '>=', $rankStart)
            ->whereDate('tanggal', '<=', $rankEnd)
            ->groupBy('nomer_induk')
            ->get()
            ->keyBy('nomer_induk');

        $allRanked = $rankUserQuery->get()->map(function ($u) use ($stats) {
            $s = $stats->get($u->nomer_induk);
            $tepat = (int) ($s->tepat_waktu ?? 0);
            $telat = (int) ($s->terlambat ?? 0);
            $u->tepat_waktu = $tepat;
            $u->terlambat_count = $telat;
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

        return view('dashboard.index', compact(
            'hadirHariIni',
            'tepatWaktu',
            'terlambat',
            'belumAbsen',
            'trendLabels',
            'trendHadir',
            'trendTerlambat',
            'recentLogs',
            'ranked',
            'rankStart',
            'rankEnd'
        ));
    }
}
