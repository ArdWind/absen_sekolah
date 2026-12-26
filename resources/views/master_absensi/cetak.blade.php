<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Cetak Laporan Presensi — SMK AL-MANAR</title>
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap.min.css') }}">
    <style>
        @media print { .no-print { display: none !important; } }
    </style>
</head>
<body class="p-4 bg-white text-dark">
    <div class="d-flex justify-content-between align-items-center border-bottom border-2 border-dark pb-3 mb-4">
        <div class="d-flex align-items-center gap-3">
            <img src="{{ asset('assets/logo.png') }}" alt="Logo" style="width:60px;">
            <div>
                <h4 class="fw-bold mb-0 text-uppercase">Laporan Kehadiran — SMK AL-MANAR ISLAMIC SCHOOL</h4>
                <p class="text-muted small mb-0">Dicetak pada: {{ now()->translatedFormat('d F Y H:i') }}</p>
            </div>
        </div>
        <button id="btn-print-report" type="button" class="btn btn-primary no-print">Cetak</button>
    </div>

    <table class="table table-bordered table-sm small">
        <thead class="table-light">
            <tr>
                <th>No</th>
                <th>Tanggal</th>
                <th>Nomor Induk</th>
                <th>Nama</th>
                <th>Kelas</th>
                <th>Masuk</th>
                <th>Keluar</th>
                <th>Metode</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            @foreach($records as $i => $row)
            <tr>
                <td class="text-center">{{ $i + 1 }}</td>
                <td>{{ $row->tanggal->format('d/m/Y') }}</td>
                <td class="font-monospace">{{ $row->nomer_induk }}</td>
                <td>{{ $row->user?->nama_lengkap ?? '-' }}</td>
                <td>{{ $row->user?->kelas ? $row->user->kelas->nama_kelas.' '.$row->user->kelas->jurusan : '-' }}</td>
                <td class="text-center">{{ $row->jam_masuk ?? '-' }}</td>
                <td class="text-center">{{ $row->jam_keluar ?? '-' }}</td>
                <td class="text-center text-uppercase">{{ $row->absen_via }}</td>
                <td class="text-center fw-bold">{{ $row->status }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <script nonce="{{ $cspNonce ?? '' }}">
        document.getElementById('btn-print-report')?.addEventListener('click', () => window.print());
    </script>
</body>
</html>
