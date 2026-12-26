<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Audit Trail — SMK AL-MANAR ISLAMIC SCHOOL</title>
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

    <div class="no-print d-flex justify-content-between align-items-center bg-light border rounded p-3 mb-4">
        <div class="small text-muted">
            Pratinjau Laporan Resmi Audit Trail — siap disimpan sebagai PDF atau dicetak.
        </div>
        <div class="d-flex gap-2">
            <button id="btn-print-pdf" type="button" class="btn btn-danger btn-sm fw-semibold px-3">
                Simpan PDF / Cetak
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
                Laporan Resmi Aktivitas Sistem (Audit Trail) untuk Keperluan Evaluasi &amp; Rapat Manajemen
            </div>
        </div>
    </header>

    <!-- Judul & Metadata -->
    <div class="text-center mb-3">
        <h1 class="h6 fw-bold text-uppercase mb-1">Laporan Audit Trail Aktivitas Sistem</h1>
        <div class="small text-secondary">
            Periode:
            <strong>{{ \Carbon\Carbon::parse($startDate)->translatedFormat('d M Y') }}</strong>
            s/d
            <strong>{{ \Carbon\Carbon::parse($endDate)->translatedFormat('d M Y') }}</strong>
            @if(!empty($selectedAction))
                | Tipe Aksi: <strong>{{ $selectedAction }}</strong>
            @endif
        </div>
    </div>

    <div class="d-flex justify-content-between small text-secondary mb-2">
        <div>Dicetak oleh (PIC): <strong>{{ auth()->user()->nama_lengkap }}</strong></div>
        <div>Waktu Cetak: <strong>{{ now()->translatedFormat('d M Y H:i') }} WIB</strong> | Total: <strong>{{ $logs->count() }}</strong> Catatan</div>
    </div>

    <!-- Tabel Resmi -->
    <table class="table table-bordered table-sm report-table">
        <thead>
            <tr>
                <th class="text-center" style="width: 40px;">No</th>
                <th style="width: 135px;">Waktu</th>
                <th style="width: 140px;">Tipe Aksi</th>
                <th style="width: 150px;">PIC</th>
                <th>Detail Catatan</th>
            </tr>
        </thead>
        <tbody>
            @forelse($logs as $index => $log)
            <tr>
                <td class="text-center">{{ $index + 1 }}</td>
                <td class="font-monospace">{{ $log->time_stamp->translatedFormat('d M Y H:i') }}</td>
                <td class="fw-semibold">{{ $log->action }}</td>
                <td class="fw-semibold">{{ $log->user_name }}</td>
                <td>{{ $log->note }}</td>
            </tr>
            @empty
            <tr>
                <td colspan="5" class="text-center text-muted py-4">Tidak ada catatan aktivitas pada rentang tanggal tersebut.</td>
            </tr>
            @endforelse
        </tbody>
    </table>

    <!-- Blok Tanda Tangan -->
    <div class="signature-block">
        <div class="signature-box">
            <div>{{ now()->translatedFormat('d M Y') }}</div>
            <div class="fw-semibold mt-1">Mengetahui, Penanggung Jawab Sistem</div>
            <div style="height: 64px;"></div>
            <div class="fw-bold text-decoration-underline">{{ auth()->user()->nama_lengkap }}</div>
            <div class="small text-muted">{{ auth()->user()->userGroup?->user_group ?? 'Administrator' }}</div>
        </div>
    </div>

    <script nonce="{{ $cspNonce ?? '' }}">
        document.getElementById('btn-print-pdf')?.addEventListener('click', () => window.print());
        document.getElementById('btn-close-tab')?.addEventListener('click', () => window.close());
        window.addEventListener('load', () => {
            setTimeout(() => window.print(), 350);
        });
    </script>
</body>
</html>
