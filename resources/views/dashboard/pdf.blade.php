<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Ringkasan Kehadiran — SMK AL-MANAR ISLAMIC SCHOOL</title>
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap.min.css') }}">
    <style>
        @page {
            size: A4 landscape;
            margin: 12mm 14mm;
        }
        body {
            background: #ffffff;
            color: #111827;
            font-family: 'Segoe UI', Arial, sans-serif;
            font-size: 12px;
        }
        .kop-surat {
            display: flex;
            align-items: center;
            gap: 16px;
            border-bottom: 3px double #111827;
            padding-bottom: 10px;
            margin-bottom: 16px;
        }
        .kop-logo {
            width: 64px;
            height: 64px;
            object-fit: contain;
            flex-shrink: 0;
        }
        .kpi-card {
            border: 1px solid #cbd5e1;
            border-radius: 10px;
            padding: 12px 14px;
            background: #f8fafc;
        }
        .kpi-value {
            font-size: 22px;
            font-weight: 700;
            margin-top: 2px;
        }
        .report-table thead {
            display: table-header-group;
        }
        .report-table th {
            background-color: #1d2940 !important;
            color: #ffffff !important;
            font-size: 11px;
            text-transform: uppercase;
        }
        .report-table td {
            font-size: 11px;
        }
        .signature-block {
            margin-top: 28px;
            display: flex;
            justify-content: flex-end;
            page-break-inside: avoid;
        }
        .signature-box {
            width: 240px;
            text-align: center;
        }
        @media print {
            .no-print { display: none !important; }
            body { padding: 0 !important; }
        }
    </style>
</head>
<body class="p-4">

    <div class="no-print d-flex justify-content-between align-items-center bg-light border rounded p-3 mb-4">
        <div class="small text-muted">
            Pratinjau Laporan Dashboard (Mode Landscape) — siap disimpan sebagai PDF atau dicetak.
        </div>
        <div class="d-flex gap-2">
            <button id="btn-print-pdf" type="button" class="btn btn-danger btn-sm fw-semibold px-3">
                Export PDF / Print
            </button>
            <button id="btn-close-tab" type="button" class="btn btn-outline-secondary btn-sm">
                Tutup
            </button>
        </div>
    </div>

    <!-- Kop Surat -->
    <header class="kop-surat">
        <img src="{{ asset('assets/logo.png') }}" alt="Logo SMK AL-MANAR" class="kop-logo">
        <div class="flex-grow-1 text-center">
            <div class="text-uppercase fw-bold" style="font-size: 16px; letter-spacing: 0.04em;">
                SMK AL-MANAR ISLAMIC SCHOOL
            </div>
            <div class="fw-semibold text-secondary" style="font-size: 12px;">
                LAPORAN RINGKASAN &amp; PERINGKAT KEHADIRAN {{ $activeTab === 'murid' ? 'MURID' : 'KARYAWAN' }}
            </div>
            <div class="text-muted" style="font-size: 11px;">
                Periode: <strong>{{ $periodLabel }}</strong> | Lingkup: <strong>{{ $scopeLabel }}</strong>
            </div>
        </div>
    </header>

    <div class="d-flex justify-content-between small text-secondary mb-3">
        <div>Dicetak oleh (PIC): <strong>{{ auth()->user()->nama_lengkap }}</strong></div>
        <div>Waktu Cetak: <strong>{{ now()->translatedFormat('d M Y H:i') }} WIB</strong></div>
    </div>

    <!-- KPI Cards -->
    <div class="row g-3 mb-3">
        <div class="col-3">
            <div class="kpi-card">
                <div class="small text-muted text-uppercase">Total {{ $activeTab === 'murid' ? 'Murid' : 'Karyawan' }}</div>
                <div class="kpi-value text-primary">{{ $totalTerdaftar }}</div>
            </div>
        </div>
        <div class="col-3">
            <div class="kpi-card">
                <div class="small text-muted text-uppercase">Hadir (Tepat Waktu)</div>
                <div class="kpi-value text-success">{{ $totalHadir }}</div>
            </div>
        </div>
        <div class="col-3">
            <div class="kpi-card">
                <div class="small text-muted text-uppercase">Terlambat</div>
                <div class="kpi-value text-warning">{{ $totalTerlambat }}</div>
            </div>
        </div>
        <div class="col-3">
            <div class="kpi-card">
                <div class="small text-muted text-uppercase">Izin / Sakit / Dispensasi</div>
                <div class="kpi-value text-info">{{ $totalIzin }}</div>
            </div>
        </div>
    </div>

    <!-- Line Chart -->
    <div class="border rounded p-3 mb-4" style="page-break-inside: avoid;">
        <div class="fw-bold small mb-2">Grafik Tren Kehadiran — {{ $periodLabel }}</div>
        <canvas id="pdfTrendChart" height="68"></canvas>
    </div>

    <!-- Tabel Peringkat Kedisiplinan -->
    <div class="fw-bold small mb-2">Peringkat Kedisiplinan {{ $activeTab === 'murid' ? 'Murid' : 'Karyawan' }} (Tepat Waktu = 10 poin, Terlambat = 5 poin)</div>
    <table class="table table-bordered table-sm report-table">
        <thead>
            <tr>
                <th class="text-center" style="width: 60px;">Rank</th>
                <th style="width: 110px;">Nomor Induk</th>
                <th>Nama Lengkap</th>
                <th style="width: 140px;">{{ $activeTab === 'murid' ? 'Kelas' : 'Grup' }}</th>
                <th class="text-center" style="width: 90px;">Tepat Waktu</th>
                <th class="text-center" style="width: 85px;">Terlambat</th>
                <th class="text-center" style="width: 85px;">Izin/Sakit</th>
                <th class="text-center" style="width: 75px;">Skor</th>
            </tr>
        </thead>
        <tbody>
            @forelse($ranked as $idx => $u)
            @php
                $scopeVal = $activeTab === 'murid'
                    ? ($u->kelas ? $u->kelas->nama_kelas.' '.$u->kelas->jurusan : '-')
                    : ($u->userGroup?->user_group ?? '-');
            @endphp
            <tr>
                <td class="text-center fw-bold">#{{ $idx + 1 }}</td>
                <td class="font-monospace">{{ $u->nomer_induk }}</td>
                <td class="fw-semibold">{{ $u->nama_lengkap }}</td>
                <td>{{ $scopeVal }}</td>
                <td class="text-center fw-bold text-success">{{ $u->tepat_waktu }}</td>
                <td class="text-center fw-bold text-warning">{{ $u->terlambat_count }}</td>
                <td class="text-center fw-bold text-info">{{ $u->izin_count }}</td>
                <td class="text-center fw-bold">{{ $u->skor }}</td>
            </tr>
            @empty
            <tr>
                <td colspan="8" class="text-center text-muted py-3">Tidak ada data pada periode ini.</td>
            </tr>
            @endforelse
        </tbody>
    </table>

    <div class="signature-block">
        <div class="signature-box">
            <div>{{ now()->translatedFormat('d M Y') }}</div>
            <div class="fw-semibold mt-1">Mengetahui, Penanggung Jawab</div>
            <div style="height: 56px;"></div>
            <div class="fw-bold text-decoration-underline">{{ auth()->user()->nama_lengkap }}</div>
            <div class="small text-muted">{{ auth()->user()->userGroup?->user_group ?? 'Administrator' }}</div>
        </div>
    </div>

    <script src="{{ asset('vendor/chart.umd.min.js') }}" nonce="{{ $cspNonce ?? '' }}"></script>
    <script nonce="{{ $cspNonce ?? '' }}">
        new Chart(document.getElementById('pdfTrendChart'), {
            type: 'line',
            data: {
                labels: @json($trendLabels),
                datasets: [
                    {
                        label: 'Tepat Waktu',
                        data: @json($trendHadir),
                        borderColor: '#198754',
                        backgroundColor: 'rgba(25, 135, 84, 0.14)',
                        borderWidth: 2,
                        tension: 0.3,
                        fill: true,
                        pointRadius: 2
                    },
                    {
                        label: 'Terlambat',
                        data: @json($trendTerlambat),
                        borderColor: '#f59e0b',
                        backgroundColor: 'rgba(245, 158, 11, 0.14)',
                        borderWidth: 2,
                        tension: 0.3,
                        fill: true,
                        pointRadius: 2
                    }
                ]
            },
            options: {
                animation: false,
                responsive: true,
                scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }
            }
        });

        document.getElementById('btn-print-pdf')?.addEventListener('click', () => window.print());
        document.getElementById('btn-close-tab')?.addEventListener('click', () => window.close());
        window.addEventListener('load', () => {
            setTimeout(() => window.print(), 400);
        });
    </script>
</body>
</html>
