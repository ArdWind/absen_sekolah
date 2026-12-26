<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Kehadiran Resmi — SMK AL-MANAR ISLAMIC SCHOOL</title>
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap.min.css') }}">
    <style>
        @page {
            size: A4 portrait;
            margin: 14mm 15mm;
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
            padding-bottom: 12px;
            margin-bottom: 18px;
        }
        .kop-logo {
            width: 68px;
            height: 68px;
            object-fit: contain;
            flex-shrink: 0;
        }
        .report-table thead {
            display: table-header-group;
        }
        .report-table th {
            background-color: #1d2940 !important;
            color: #ffffff !important;
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 0.03em;
            vertical-align: middle;
        }
        .report-table td {
            font-size: 11px;
            vertical-align: top;
        }
        .signature-block {
            margin-top: 32px;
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

    <div class="no-print d-flex flex-wrap justify-content-between align-items-center gap-2 bg-light border rounded p-3 mb-4">
        <div class="small text-muted">
            Pratinjau Laporan Resmi Presensi — pilih format ekspor atau cetak.
        </div>
        <div class="d-flex flex-wrap gap-2">
            <button id="btn-export-pdf" type="button" class="btn btn-danger btn-sm fw-semibold px-3">
                Export PDF
            </button>
            <a href="{{ route('v1.master-absensi.export-csv', request()->query()) }}" class="btn btn-success btn-sm fw-semibold px-3">
                Export Excel
            </a>
            <button id="btn-print-report" type="button" class="btn btn-primary btn-sm fw-semibold px-3">
                Print
            </button>
            <button id="btn-close-tab" type="button" class="btn btn-outline-secondary btn-sm">
                Tutup
            </button>
        </div>
    </div>

    <!-- Kop Surat Resmi -->
    <header class="kop-surat">
        <img src="{{ asset('assets/logo.png') }}" alt="Logo SMK AL-MANAR" class="kop-logo">
        <div class="flex-grow-1 text-center">
            <div class="text-uppercase fw-bold" style="font-size: 16px; letter-spacing: 0.04em;">
                SMK AL-MANAR ISLAMIC SCHOOL
            </div>
            <div class="fw-semibold text-secondary" style="font-size: 12px;">
                SISTEM INFORMASI PRESENSI &amp; KONTROL AKSES KIOSK
            </div>
            <div class="text-muted" style="font-size: 11px;">
                Laporan Resmi Rekapitulasi Kehadiran Siswa &amp; Karyawan
            </div>
        </div>
    </header>

    <!-- Judul & Metadata -->
    <div class="text-center mb-3">
        <h1 class="h6 fw-bold text-uppercase mb-1">Laporan Kehadiran Presensi</h1>
        <div class="small text-secondary">
            Periode:
            <strong>{{ \Carbon\Carbon::parse($startDate)->translatedFormat('d M Y') }}</strong>
            s/d
            <strong>{{ \Carbon\Carbon::parse($endDate)->translatedFormat('d M Y') }}</strong>
            @if(!empty($selectedGroup))
                | Grup: <strong>{{ $selectedGroup->user_group }}</strong>
            @endif
            @if(!empty($selectedKelas))
                | Kelas: <strong>{{ $selectedKelas->nama_kelas }} {{ $selectedKelas->jurusan }}</strong>
            @endif
            @if(!empty($selectedStatus))
                | Status: <strong>{{ $selectedStatus }}</strong>
            @endif
        </div>
    </div>

    <div class="d-flex justify-content-between small text-secondary mb-2">
        <div>Dicetak oleh (PIC): <strong>{{ auth()->user()->nama_lengkap }}</strong></div>
        <div>Waktu Cetak: <strong>{{ now()->translatedFormat('d M Y H:i') }} WIB</strong> | Total: <strong>{{ $records->count() }}</strong> Data</div>
    </div>

    <table class="table table-bordered table-sm report-table">
        <thead>
            <tr>
                <th class="text-center" style="width: 36px;">No</th>
                <th style="width: 82px;">Tanggal</th>
                <th style="width: 96px;">Nomor Induk</th>
                <th>Nama Lengkap</th>
                <th style="width: 95px;">Grup</th>
                <th style="width: 88px;">Kelas</th>
                <th class="text-center" style="width: 64px;">Masuk</th>
                <th class="text-center" style="width: 68px;">Keluar</th>
                <th class="text-center" style="width: 60px;">Via</th>
                <th class="text-center" style="width: 84px;">Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse($records as $i => $row)
            <tr>
                <td class="text-center">{{ $i + 1 }}</td>
                <td class="font-monospace">{{ $row->tanggal->translatedFormat('d M Y') }}</td>
                <td class="font-monospace">{{ $row->nomer_induk }}</td>
                <td class="fw-semibold">{{ $row->user?->nama_lengkap ?? '-' }}</td>
                <td>{{ $row->user?->userGroup?->user_group ?? '-' }}</td>
                <td>{{ $row->user?->kelas ? $row->user->kelas->nama_kelas.' '.$row->user->kelas->jurusan : '-' }}</td>
                <td class="text-center font-monospace">{{ $row->jam_masuk ? substr((string) $row->jam_masuk, 0, 5) : '-' }}</td>
                <td class="text-center font-monospace">{{ $row->jam_keluar ? substr((string) $row->jam_keluar, 0, 5) : '-' }}</td>
                <td class="text-center text-uppercase">{{ $row->absen_via }}</td>
                <td class="text-center fw-bold">{{ $row->status }}</td>
            </tr>
            @empty
            <tr>
                <td colspan="10" class="text-center text-muted py-4">Tidak ada data presensi pada rentang tanggal tersebut.</td>
            </tr>
            @endforelse
        </tbody>
    </table>

    <!-- Blok Tanda Tangan -->
    <div class="signature-block">
        <div class="signature-box">
            <div>{{ now()->translatedFormat('d M Y') }}</div>
            <div class="fw-semibold mt-1">Mengetahui, Penanggung Jawab</div>
            <div style="height: 64px;"></div>
            <div class="fw-bold text-decoration-underline">{{ auth()->user()->nama_lengkap }}</div>
            <div class="small text-muted">{{ auth()->user()->userGroup?->user_group ?? 'Administrator' }}</div>
        </div>
    </div>

    <script nonce="{{ $cspNonce ?? '' }}">
        document.getElementById('btn-export-pdf')?.addEventListener('click', () => window.print());
        document.getElementById('btn-print-report')?.addEventListener('click', () => window.print());
        document.getElementById('btn-close-tab')?.addEventListener('click', () => window.close());
    </script>
</body>
</html>
