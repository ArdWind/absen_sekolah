@extends('layouts.app')

@section('title', 'Dashboard — SMK AL-MANAR')

@section('content')
<div class="mb-4">
    <h3 class="fw-bold text-dark mb-1">Dashboard Kehadiran</h3>
    <p class="text-muted small mb-0">Ringkasan presensi hari ini ({{ now()->translatedFormat('d F Y') }})</p>
</div>

<div class="row g-3 mb-4">
    <div class="col-12 col-sm-6 col-lg-3">
        <div class="card-dashboard bg-primary">
            <span class="small text-uppercase opacity-75">Total Hadir Hari Ini</span>
            <h2>{{ $hadirHariIni }}</h2>
        </div>
    </div>
    <div class="col-12 col-sm-6 col-lg-3">
        <div class="card-dashboard bg-success">
            <span class="small text-uppercase opacity-75">Tepat Waktu</span>
            <h2>{{ $tepatWaktu }}</h2>
        </div>
    </div>
    <div class="col-12 col-sm-6 col-lg-3">
        <div class="card-dashboard bg-warning text-dark">
            <span class="small text-uppercase opacity-75">Terlambat</span>
            <h2>{{ $terlambat }}</h2>
        </div>
    </div>
    <div class="col-12 col-sm-6 col-lg-3">
        <div class="card-dashboard bg-danger">
            <span class="small text-uppercase opacity-75">Belum Absen</span>
            <h2>{{ $belumAbsen }}</h2>
        </div>
    </div>
</div>

<div class="box mb-4">
    <h5 class="fw-bold mb-3">Tren Kehadiran 7 Hari Terakhir</h5>
    <canvas id="trendChart" height="90"></canvas>
</div>

<div class="box mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h5 id="ranking-title" class="fw-bold mb-0">Peringkat Kedisiplinan Kehadiran</h5>
            <p class="text-muted small mb-0">Periode {{ $rankStart }} s/d {{ $rankEnd }} (Tepat Waktu = 10 poin, Terlambat = 5 poin).</p>
        </div>
    </div>

    @include('partials.table-search', ['action' => route('v1.dashboard'), 'placeholder' => 'Cari nama, NIS, atau kelas...'])

    <div tabindex="0" role="region" aria-labelledby="ranking-title" class="table-wrapper mb-3">
        <table class="modern-table">
            <thead>
                <tr>
                    <th>Aksi</th>
                    <th>Peringkat</th>
                    <th>Nomor Induk</th>
                    <th>Nama</th>
                    <th>Kelas</th>
                    <th class="text-center">Tepat Waktu</th>
                    <th class="text-center">Terlambat</th>
                    <th class="text-center">Skor</th>
                </tr>
            </thead>
            <tbody>
                @forelse($ranked as $idx => $u)
                @php $rank = ($ranked->currentPage() - 1) * $ranked->perPage() + $idx + 1; @endphp
                <tr>
                    <td>
                        @include('partials.action-buttons', [
                            'canRead' => auth()->user()->hasPermission('dashboard', 'read'),
                            'viewTitle' => 'Detail Peringkat',
                            'viewData' => [
                                'Peringkat' => '#'.$rank,
                                'Nomor Induk' => $u->nomer_induk,
                                'Nama' => $u->nama_lengkap,
                                'Kelas' => $u->kelas ? $u->kelas->nama_kelas.' '.$u->kelas->jurusan : '-',
                                'Tepat Waktu' => $u->tepat_waktu,
                                'Terlambat' => $u->terlambat_count,
                                'Skor' => $u->skor,
                            ],
                        ])
                    </td>
                    <td class="fw-bold">#{{ $rank }}</td>
                    <td class="font-monospace small">{{ $u->nomer_induk }}</td>
                    <td class="fw-semibold">{{ $u->nama_lengkap }}</td>
                    <td>{{ $u->kelas ? $u->kelas->nama_kelas.' '.$u->kelas->jurusan : '-' }}</td>
                    <td class="text-center text-success fw-bold">{{ $u->tepat_waktu }}</td>
                    <td class="text-center text-warning fw-bold">{{ $u->terlambat_count }}</td>
                    <td class="text-center fw-bold text-primary">{{ $u->skor }}</td>
                </tr>
                @empty
                <tr><td colspan="8" class="text-center text-muted py-4">Tidak ada data peringkat.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div>{{ $ranked->links() }}</div>
</div>

<div class="box">
    <h5 id="recent-logs-title" class="fw-bold mb-3">Aktivitas Absensi Terbaru</h5>
    <div tabindex="0" role="region" aria-labelledby="recent-logs-title" class="table-wrapper">
        <table class="modern-table">
            <thead>
                <tr>
                    <th>Status</th>
                    <th>Waktu</th>
                    <th>Nomor Induk</th>
                    <th>Nama</th>
                    <th>Kelas</th>
                    <th>Metode</th>
                </tr>
            </thead>
            <tbody>
                @forelse($recentLogs as $log)
                    <tr>
                        <td>
                            <span class="badge {{ $log->status === 'Hadir' ? 'bg-success' : ($log->status === 'Terlambat' ? 'bg-warning text-dark' : 'bg-secondary') }}">
                                {{ $log->status }}
                            </span>
                        </td>
                        <td>{{ $log->time_stamp->format('d/m/Y H:i:s') }}</td>
                        <td class="font-monospace small">{{ $log->nomer_induk }}</td>
                        <td class="fw-semibold">{{ $log->user?->nama_lengkap ?? '-' }}</td>
                        <td>{{ $log->user?->kelas ? $log->user->kelas->nama_kelas.' '.$log->user->kelas->jurusan : '-' }}</td>
                        <td><span class="badge bg-secondary text-uppercase">{{ $log->absen_via }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-4">Belum ada data presensi.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('vendor/chart.umd.min.js') }}" nonce="{{ $cspNonce ?? '' }}"></script>
<script nonce="{{ $cspNonce ?? '' }}">
const ctx = document.getElementById('trendChart');
if (ctx && typeof Chart !== 'undefined') {
    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: @json($trendLabels),
            datasets: [
                { label: 'Tepat Waktu', data: @json($trendHadir), backgroundColor: '#198754' },
                { label: 'Terlambat', data: @json($trendTerlambat), backgroundColor: '#ffc107' }
            ]
        },
        options: { responsive: true, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
    });
}
</script>
@endpush
