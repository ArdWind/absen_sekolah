@extends('layouts.app')

@section('title', 'Dashboard — SMK My School')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
    <div>
        <h3 class="fw-bold text-dark mb-1">Dashboard Kehadiran</h3>
        <p class="text-muted small mb-0">
            Ringkasan presensi {{ $activeTab === 'murid' ? 'Murid' : 'Karyawan' }} ({{ $scopeLabel }}) — {{ $periodLabel }}
        </p>
    </div>

    @canMenu('dashboard', 'read')
        <a href="{{ route('v1.dashboard.export-pdf', request()->query()) }}" target="_blank" class="btn btn-sm btn-danger fw-semibold px-3">
            Export Report PDF
        </a>
    @endcanMenu
</div>

<!-- Tab Pemisah Murid & Karyawan (Admin & Device tidak termasuk) -->
<ul class="nav nav-pills gap-2 mb-3">
    <li class="nav-item">
        <a class="nav-link fw-semibold {{ $activeTab === 'murid' ? 'active' : 'bg-white border text-dark' }}"
           href="{{ route('v1.dashboard', ['tab' => 'murid', 'year' => $selectedYear, 'month' => $selectedMonth]) }}">
            Murid
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link fw-semibold {{ $activeTab === 'karyawan' ? 'active' : 'bg-white border text-dark' }}"
           href="{{ route('v1.dashboard', ['tab' => 'karyawan', 'year' => $selectedYear, 'month' => $selectedMonth]) }}">
            Karyawan (Guru, TU, Wali Kelas, dll.)
        </a>
    </li>
</ul>

<!-- Global Filter Data Dashboard -->
<div class="box py-3 px-3 mb-4">
    <form method="GET" action="{{ route('v1.dashboard') }}" class="row g-2 align-items-end">
        <input type="hidden" name="tab" value="{{ $activeTab }}">
        @if($activeTab === 'murid')
            <div class="col-6 col-md-4">
                <label for="global-kelas" class="form-label small fw-semibold mb-1">Kelas</label>
                <select id="global-kelas" name="kelas_uid" class="form-select form-select-sm">
                    <option value="">Semua Kelas</option>
                    @foreach($kelasList as $k)
                        <option value="{{ $k->uid }}" {{ $selectedKelasUid === $k->uid ? 'selected' : '' }}>
                            {{ $k->nama_kelas }} {{ $k->jurusan }}
                        </option>
                    @endforeach
                </select>
            </div>
        @else
            <div class="col-6 col-md-4">
                <label for="global-group" class="form-label small fw-semibold mb-1">Grup Karyawan</label>
                <select id="global-group" name="user_group_uid" class="form-select form-select-sm">
                    <option value="">Semua Grup</option>
                    @foreach($karyawanGroups as $g)
                        <option value="{{ $g->uid }}" {{ $selectedGroupUid === $g->uid ? 'selected' : '' }}>
                            {{ $g->user_group }}
                        </option>
                    @endforeach
                </select>
            </div>
        @endif
        <div class="col-6 col-md-3">
            <label for="global-year" class="form-label small fw-semibold mb-1">Tahun</label>
            <select id="global-year" name="year" class="form-select form-select-sm">
                @foreach($years as $y)
                    <option value="{{ $y }}" {{ $selectedYear === $y ? 'selected' : '' }}>{{ $y }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-8 col-md-3">
            <label for="global-month" class="form-label small fw-semibold mb-1">Bulan</label>
            <select id="global-month" name="month" class="form-select form-select-sm">
                @foreach($months as $mVal => $mLabel)
                    <option value="{{ $mVal }}" {{ $selectedMonth === (string) $mVal ? 'selected' : '' }}>{{ $mLabel }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-4 col-md-2 d-flex gap-1">
            <button type="submit" class="btn btn-primary btn-sm fw-semibold flex-grow-1" title="Terapkan Filter">
                <i class="bi bi-funnel me-1" aria-hidden="true"></i>Filter
            </button>
            <a href="{{ route('v1.dashboard', ['tab' => $activeTab]) }}" class="btn btn-outline-secondary btn-sm" title="Reset Filter" aria-label="Reset Filter">
                <i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i>
            </a>
        </div>
    </form>
</div>

<!-- Summary Cards -->
<div class="row g-3 mb-4">
    <div class="col-12 col-sm-6 col-lg-3">
        <div class="card-dashboard bg-primary">
            <span class="small text-uppercase opacity-75">Total {{ $activeTab === 'murid' ? 'Murid' : 'Karyawan' }}</span>
            <h2>{{ $totalTerdaftar }}</h2>
        </div>
    </div>
    <div class="col-12 col-sm-6 col-lg-3">
        <div class="card-dashboard bg-success">
            <span class="small text-uppercase opacity-75">Hadir (Tepat Waktu)</span>
            <h2>{{ $totalHadir }}</h2>
        </div>
    </div>
    <div class="col-12 col-sm-6 col-lg-3">
        <div class="card-dashboard bg-warning text-dark">
            <span class="small text-uppercase opacity-75">Terlambat</span>
            <h2>{{ $totalTerlambat }}</h2>
        </div>
    </div>
    <div class="col-12 col-sm-6 col-lg-3">
        <div class="card-dashboard bg-info text-dark">
            <span class="small text-uppercase opacity-75">Izin / Sakit / Dispensasi</span>
            <h2>{{ $totalIzin }}</h2>
        </div>
    </div>
</div>

<!-- Chart Tren (Line Chart) -->
<div class="box mb-4">
    <h5 class="fw-bold mb-3">Tren Kehadiran {{ $activeTab === 'murid' ? 'Murid' : 'Karyawan' }} ({{ $scopeLabel }}) — {{ $periodLabel }}</h5>
    <canvas id="trendChart" height="90"></canvas>
</div>

<!-- Peringkat Kedisiplinan -->
<div class="box mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h5 id="ranking-title" class="fw-bold mb-0">Peringkat Kedisiplinan {{ $activeTab === 'murid' ? 'Murid' : 'Karyawan' }}</h5>
            <p class="text-muted small mb-0">Periode {{ $periodLabel }} • {{ $scopeLabel }} (Tepat Waktu = 10 poin, Terlambat = 5 poin).</p>
        </div>
    </div>

    <form method="GET" action="{{ route('v1.dashboard') }}" class="mb-3">
        <input type="hidden" name="tab" value="{{ $activeTab }}">
        <input type="hidden" name="year" value="{{ $selectedYear }}">
        <input type="hidden" name="month" value="{{ $selectedMonth }}">
        <input type="hidden" name="kelas_uid" value="{{ $selectedKelasUid }}">
        <input type="hidden" name="user_group_uid" value="{{ $selectedGroupUid }}">
        <div class="input-group">
            <input type="text" name="q" class="form-control" value="{{ request('q') }}" placeholder="Cari nama, nomor induk, atau {{ $activeTab === 'murid' ? 'kelas' : 'grup' }}...">
            <button type="submit" class="btn btn-input-icon" aria-label="Cari" title="Cari">
                <i class="bi bi-search" aria-hidden="true"></i>
            </button>
        </div>
    </form>

    <div tabindex="0" role="region" aria-labelledby="ranking-title" class="table-wrapper mb-3">
        <table class="modern-table">
            <thead>
                <tr>
                    <th>Aksi</th>
                    <th>Peringkat</th>
                    <th>Nomor Induk</th>
                    <th>Nama</th>
                    <th>{{ $activeTab === 'murid' ? 'Kelas' : 'Grup' }}</th>
                    <th class="text-center">Tepat Waktu</th>
                    <th class="text-center">Terlambat</th>
                    <th class="text-center">Izin/Sakit</th>
                    <th class="text-center">Skor</th>
                </tr>
            </thead>
            <tbody>
                @forelse($ranked as $idx => $u)
                @php
                    $rank = ($ranked->currentPage() - 1) * $ranked->perPage() + $idx + 1;
                    $scopeVal = $activeTab === 'murid'
                        ? ($u->kelas ? $u->kelas->nama_kelas.' '.$u->kelas->jurusan : '-')
                        : ($u->userGroup?->user_group ?? '-');
                @endphp
                <tr>
                    <td>
                        @include('partials.action-buttons', [
                            'canRead' => auth()->user()->hasPermission('dashboard', 'read'),
                            'viewTitle' => 'Detail Peringkat',
                            'viewData' => [
                                'Peringkat' => '#'.$rank,
                                'Nomor Induk' => $u->nomer_induk,
                                'Nama' => $u->nama_lengkap,
                                ($activeTab === 'murid' ? 'Kelas' : 'Grup') => $scopeVal,
                                'Tepat Waktu' => $u->tepat_waktu,
                                'Terlambat' => $u->terlambat_count,
                                'Izin / Sakit / Dispensasi' => $u->izin_count,
                                'Skor' => $u->skor,
                            ],
                        ])
                    </td>
                    <td class="fw-bold">#{{ $rank }}</td>
                    <td class="font-monospace small">{{ $u->nomer_induk }}</td>
                    <td class="fw-semibold">{{ $u->nama_lengkap }}</td>
                    <td>{{ $scopeVal }}</td>
                    <td class="text-center text-success fw-bold">{{ $u->tepat_waktu }}</td>
                    <td class="text-center text-warning fw-bold">{{ $u->terlambat_count }}</td>
                    <td class="text-center text-info fw-bold">{{ $u->izin_count }}</td>
                    <td class="text-center fw-bold text-primary">{{ $u->skor }}</td>
                </tr>
                @empty
                <tr><td colspan="9" class="text-center text-muted py-4">Tidak ada data peringkat pada periode ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div>{{ $ranked->links() }}</div>
</div>

<!-- Aktivitas Terbaru -->
<div class="box">
    <h5 id="recent-logs-title" class="fw-bold mb-3">Aktivitas Presensi Terbaru — {{ $periodLabel }}</h5>
    <div tabindex="0" role="region" aria-labelledby="recent-logs-title" class="table-wrapper">
        <table class="modern-table">
            <thead>
                <tr>
                    <th>Status</th>
                    <th>Waktu</th>
                    <th>Nomor Induk</th>
                    <th>Nama</th>
                    <th>Grup</th>
                    <th>Kelas</th>
                    <th>Metode</th>
                </tr>
            </thead>
            <tbody>
                @forelse($recentLogs as $log)
                    <tr>
                        <td>
                            <span class="badge {{ $log->status === 'Hadir' ? 'bg-success' : ($log->status === 'Terlambat' ? 'bg-warning text-dark' : ($log->status === 'Dispensasi' ? 'bg-info text-dark' : 'bg-secondary')) }}">
                                {{ $log->status }}
                            </span>
                        </td>
                        <td>{{ $log->time_stamp->translatedFormat('d M Y H:i') }}</td>
                        <td class="font-monospace small">{{ $log->nomer_induk }}</td>
                        <td class="fw-semibold">{{ $log->user?->nama_lengkap ?? '-' }}</td>
                        <td>{{ $log->user?->userGroup?->user_group ?? '-' }}</td>
                        <td>{{ $log->user?->kelas ? $log->user->kelas->nama_kelas.' '.$log->user->kelas->jurusan : '-' }}</td>
                        <td><span class="badge bg-secondary text-uppercase">{{ $log->absen_via }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-4">Belum ada data presensi pada periode ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('vendor/chart.umd.min.js') }}" nonce="{{ $cspNonce ?? '' }}"></script>
<script nonce="{{ $cspNonce ?? '' }}">
new Chart(document.getElementById('trendChart'), {
    type: 'line',
    data: {
        labels: @json($trendLabels),
        datasets: [
            {
                label: 'Tepat Waktu',
                data: @json($trendHadir),
                borderColor: '#198754',
                backgroundColor: 'rgba(25, 135, 84, 0.14)',
                borderWidth: 2.5,
                tension: 0.3,
                fill: true,
                pointRadius: 3
            },
            {
                label: 'Terlambat',
                data: @json($trendTerlambat),
                borderColor: '#f59e0b',
                backgroundColor: 'rgba(245, 158, 11, 0.14)',
                borderWidth: 2.5,
                tension: 0.3,
                fill: true,
                pointRadius: 3
            }
        ]
    },
    options: {
        responsive: true,
        scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }
    }
});
</script>
@endpush
