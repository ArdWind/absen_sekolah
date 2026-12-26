<?php

namespace App\Http\Controllers;

use App\Models\Kelas;
use App\Models\MasterAbsensi;
use App\Models\MasterUser;
use App\Models\UserGroup;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        return view('dashboard.index', $this->buildDashboardData($request, true));
    }

    public function exportPdf(Request $request): View
    {
        return view('dashboard.pdf', $this->buildDashboardData($request, false));
    }

    /**
     * @return array<string, mixed>
     */
    private function buildDashboardData(Request $request, bool $paginate): array
    {
        $authUser = $request->user();

        $activeTab = $request->get('tab', 'murid');
        if (! in_array($activeTab, ['murid', 'karyawan'], true)) {
            $activeTab = 'murid';
        }

        $selectedYear = (int) $request->get('year', now()->year);
        $selectedMonth = (string) $request->get('month', now()->month);
        $selectedKelasUid = (string) $request->get('kelas_uid', '');
        $selectedGroupUid = (string) $request->get('user_group_uid', '');

        if ($selectedMonth === 'all') {
            $periodStart = Carbon::createFromDate($selectedYear, 1, 1)->startOfDay();
            $periodEnd = Carbon::createFromDate($selectedYear, 12, 31)->endOfDay();
            $periodLabel = "Tahun {$selectedYear}";
        } else {
            $m = max(1, min(12, (int) $selectedMonth));
            $selectedMonth = (string) $m;
            $periodStart = Carbon::createFromDate($selectedYear, $m, 1)->startOfDay();
            $periodEnd = $periodStart->copy()->endOfMonth()->endOfDay();
            $periodLabel = $periodStart->translatedFormat('F Y');
        }

        $userQuery = MasterUser::with(['kelas', 'userGroup'])
            ->whereHas('userGroup', function ($q) use ($activeTab) {
                $q->where('is_device_group', false)->where('is_admin_group', false);
                if ($activeTab === 'murid') {
                    $q->whereIn(DB::raw('LOWER(user_group)'), ['murid', 'siswa']);
                } else {
                    $q->whereNotIn(DB::raw('LOWER(user_group)'), ['murid', 'siswa']);
                }
            });

        if ($authUser->isPersonalScopeOnly()) {
            $userQuery->where('nomer_induk', $authUser->nomer_induk);
        } elseif ($authUser->isWaliKelasScope() && $activeTab === 'murid') {
            $userQuery->where('kelas_uid', $authUser->kelas_uid);
        }

        if ($activeTab === 'murid' && $selectedKelasUid !== '') {
            $userQuery->where('kelas_uid', $selectedKelasUid);
        } elseif ($activeTab === 'karyawan' && $selectedGroupUid !== '') {
            $userQuery->where('user_group_uid', $selectedGroupUid);
        }

        $targetUsers = (clone $userQuery)->get();
        $targetNomerInduks = $targetUsers->pluck('nomer_induk')->all();
        $totalTerdaftar = $targetUsers->count();

        $absensiPeriodQuery = MasterAbsensi::with(['user.kelas', 'user.userGroup'])
            ->whereIn('nomer_induk', $targetNomerInduks ?: ['__none__'])
            ->whereDate('tanggal', '>=', $periodStart->toDateString())
            ->whereDate('tanggal', '<=', $periodEnd->toDateString());

        $periodRecords = (clone $absensiPeriodQuery)->get();

        $totalHadir = $periodRecords->where('status', 'Hadir')->count();
        $totalTerlambat = $periodRecords->where('status', 'Terlambat')->count();
        $totalIzin = $periodRecords->whereIn('status', ['Izin', 'Sakit', 'Dispensasi'])->count();

        $trendLabels = [];
        $trendHadir = [];
        $trendTerlambat = [];

        if ($selectedMonth === 'all') {
            for ($m = 1; $m <= 12; $m++) {
                $mDate = Carbon::createFromDate($selectedYear, $m, 1);
                $trendLabels[] = $mDate->translatedFormat('M');
                $monthRows = $periodRecords->filter(fn ($r) => (int) $r->tanggal->month === $m);
                $trendHadir[] = $monthRows->where('status', 'Hadir')->count();
                $trendTerlambat[] = $monthRows->where('status', 'Terlambat')->count();
            }
        } else {
            $daysInMonth = $periodStart->daysInMonth;
            for ($d = 1; $d <= $daysInMonth; $d++) {
                $dStr = Carbon::createFromDate($selectedYear, (int) $selectedMonth, $d)->toDateString();
                $trendLabels[] = (string) $d;
                $dayRows = $periodRecords->filter(fn ($r) => $r->tanggal->toDateString() === $dStr);
                $trendHadir[] = $dayRows->where('status', 'Hadir')->count();
                $trendTerlambat[] = $dayRows->where('status', 'Terlambat')->count();
            }
        }

        $recentLogs = $paginate
            ? (clone $absensiPeriodQuery)->orderByDesc('time_stamp')->limit(10)->get()
            : collect();

        $rankUserQuery = clone $userQuery;
        if ($q = trim((string) $request->get('q', ''))) {
            $rankUserQuery->where(function ($sub) use ($q) {
                $sub->where('nomer_induk', 'like', "%{$q}%")
                    ->orWhere('nama_lengkap', 'like', "%{$q}%")
                    ->orWhereHas('userGroup', fn ($g) => $g->where('user_group', 'like', "%{$q}%"))
                    ->orWhereHas('kelas', fn ($k) => $k->where('nama_kelas', 'like', "%{$q}%")->orWhere('jurusan', 'like', "%{$q}%"));
            });
        }

        $stats = MasterAbsensi::select(
            'nomer_induk',
            DB::raw("SUM(CASE WHEN status = 'Hadir' THEN 1 ELSE 0 END) as tepat_waktu"),
            DB::raw("SUM(CASE WHEN status = 'Terlambat' THEN 1 ELSE 0 END) as terlambat"),
            DB::raw("SUM(CASE WHEN status IN ('Izin','Sakit','Dispensasi') THEN 1 ELSE 0 END) as izin_count")
        )
            ->whereDate('tanggal', '>=', $periodStart->toDateString())
            ->whereDate('tanggal', '<=', $periodEnd->toDateString())
            ->groupBy('nomer_induk')
            ->get()
            ->keyBy('nomer_induk');

        $allRanked = $rankUserQuery->get()->map(function ($u) use ($stats) {
            $s = $stats->get($u->nomer_induk);
            $tepat = (int) ($s->tepat_waktu ?? 0);
            $telat = (int) ($s->terlambat ?? 0);
            $u->tepat_waktu = $tepat;
            $u->terlambat_count = $telat;
            $u->izin_count = (int) ($s->izin_count ?? 0);
            $u->skor = ($tepat * 10) + ($telat * 5);

            return $u;
        })->sortByDesc('skor')->values();

        if ($paginate) {
            $perPage = 10;
            $page = max(1, (int) $request->get('page', 1));
            $ranked = new LengthAwarePaginator(
                $allRanked->forPage($page, $perPage)->values(),
                $allRanked->count(),
                $perPage,
                $page,
                ['path' => $request->url(), 'query' => $request->query()]
            );
        } else {
            $ranked = $allRanked;
        }

        $kelasList = Kelas::orderBy('jurusan')->orderBy('nama_kelas')->get();
        $karyawanGroups = UserGroup::where('is_admin_group', false)
            ->where('is_device_group', false)
            ->whereNotIn(DB::raw('LOWER(user_group)'), ['murid', 'siswa'])
            ->orderBy('user_group')
            ->get();

        $years = range(now()->year - 2, now()->year + 1);
        $months = [
            'all' => 'Semua Bulan',
            '1' => 'Januari', '2' => 'Februari', '3' => 'Maret', '4' => 'April',
            '5' => 'Mei', '6' => 'Juni', '7' => 'Juli', '8' => 'Agustus',
            '9' => 'September', '10' => 'Oktober', '11' => 'November', '12' => 'Desember',
        ];

        $scopeLabel = 'Semua';
        if ($activeTab === 'murid' && $selectedKelasUid !== '') {
            $k = $kelasList->firstWhere('uid', $selectedKelasUid);
            $scopeLabel = $k ? "{$k->nama_kelas} {$k->jurusan}" : 'Semua Kelas';
        } elseif ($activeTab === 'karyawan' && $selectedGroupUid !== '') {
            $g = $karyawanGroups->firstWhere('uid', $selectedGroupUid);
            $scopeLabel = $g ? $g->user_group : 'Semua Grup';
        } else {
            $scopeLabel = $activeTab === 'murid' ? 'Semua Kelas' : 'Semua Grup';
        }

        return compact(
            'activeTab',
            'selectedYear',
            'selectedMonth',
            'selectedKelasUid',
            'selectedGroupUid',
            'periodLabel',
            'scopeLabel',
            'years',
            'months',
            'kelasList',
            'karyawanGroups',
            'totalTerdaftar',
            'totalHadir',
            'totalTerlambat',
            'totalIzin',
            'trendLabels',
            'trendHadir',
            'trendTerlambat',
            'recentLogs',
            'ranked'
        );
    }
}
