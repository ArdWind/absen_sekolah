@extends('layouts.app')

@section('title', 'Master Absensi — SMK My School')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h3 class="fw-bold text-dark mb-1">Master Absensi &amp; Laporan</h3>
        <p class="text-muted small mb-0">Riwayat kehadiran dari mesin absensi dan input koreksi presensi.</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        @canMenu('master_absensi', 'read')
        <button type="button" id="btn-open-export-report" command="show-modal" commandfor="modal-export-absensi-report" class="btn btn-sm btn-success fw-semibold px-3">Export Report</button>
        @endcanMenu
        @canMenu('master_absensi', 'create')
        <button type="button" command="show-modal" commandfor="modal-add-absen" class="btn btn-sm btn-primary fw-semibold px-3">+ Input Manual</button>
        @endcanMenu
    </div>
</div>

<div class="box">
    @include('partials.table-search', ['action' => route('v1.master-absensi.index'), 'placeholder' => 'Cari nama, nomor induk, grup/kelas, tanggal, metode, atau status...'])

    <div tabindex="0" role="region" aria-label="Tabel Master Absensi" class="table-wrapper mb-3">
        <table class="modern-table table-sm" style="font-size:.86rem;">
            <thead>
                <tr>
                    <th>Aksi</th>
                    <th>Status</th>
                    <th>Tanggal</th>
                    <th>Nomor Induk</th>
                    <th>Nama</th>
                    <th>Grup / Kelas</th>
                    <th>Masuk / Keluar</th>
                    <th>Via</th>
                    <th>Keterangan</th>
                </tr>
            </thead>
            <tbody>
                @forelse($absensi as $row)
                @php
                    $grupKelasLabel = $row->user?->kelas
                        ? (($row->user->userGroup?->user_group ? $row->user->userGroup->user_group.' • ' : '').$row->user->kelas->nama_kelas.' '.$row->user->kelas->jurusan)
                        : ($row->user?->userGroup?->user_group ?? '-');
                @endphp
                <tr>
                    <td>
                        @include('partials.action-buttons', [
                            'canRead' => auth()->user()->hasPermission('master_absensi', 'read'),
                            'viewTitle' => 'Detail Presensi',
                            'viewData' => [
                                'Tanggal' => $row->tanggal->translatedFormat('d M Y'),
                                'Nomor Induk' => $row->nomer_induk,
                                'Nama' => $row->user?->nama_lengkap ?? '-',
                                'Grup / Kelas' => $grupKelasLabel,
                                'Jam Masuk' => $row->jam_masuk ?? '-',
                                'Jam Keluar' => $row->jam_keluar ?? '-',
                                'Metode' => strtoupper($row->absen_via),
                                'Status' => $row->status,
                                'Keterangan' => $row->keterangan ?? '-',
                            ],
                            'canUpdate' => auth()->user()->hasPermission('master_absensi', 'update'),
                            'editModal' => 'modal-edit-absen',
                            'editUrl' => route('v1.master-absensi.update', $row),
                            'editData' => [
                                'jam_masuk' => $row->jam_masuk,
                                'jam_keluar' => $row->jam_keluar,
                                'status' => $row->status,
                                'keterangan' => $row->keterangan,
                            ],
                            'canDelete' => auth()->user()->hasPermission('master_absensi', 'delete'),
                            'deleteUrl' => route('v1.master-absensi.destroy', $row),
                            'deleteConfirm' => 'Hapus data presensi ini?',
                        ])
                    </td>
                    <td>
                        <span class="badge {{ $row->status === 'Hadir' ? 'bg-success' : ($row->status === 'Terlambat' ? 'bg-warning text-dark' : ($row->status === 'Dispensasi' ? 'bg-info text-dark' : ($row->status === 'Sakit' ? 'bg-danger' : 'bg-secondary'))) }}">
                            {{ $row->status }}
                        </span>
                    </td>
                    <td>{{ $row->tanggal->translatedFormat('d M Y') }}</td>
                    <td class="font-monospace small">{{ $row->nomer_induk }}</td>
                    <td class="fw-semibold">{{ $row->user?->nama_lengkap ?? '-' }}</td>
                    <td>{{ $grupKelasLabel }}</td>
                    <td class="font-monospace small">{{ $row->jam_masuk ?? '--:--' }} / {{ $row->jam_keluar ?? '--:--' }}</td>
                    <td><span class="badge bg-secondary text-uppercase">{{ $row->absen_via }}</span></td>
                    <td class="small">{{ \Illuminate\Support\Str::limit($row->keterangan ?? '-', 40) }}</td>
                </tr>
                @empty
                <tr><td colspan="9" class="text-center text-muted py-4">Tidak ada data presensi.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div>{{ $absensi->links() }}</div>
</div>

<dialog id="modal-add-absen" closedby="any" aria-labelledby="add-absen-title">
    <form method="POST" action="{{ route('v1.master-absensi.store') }}">
        @csrf
        <div class="dialog-header">
            <h1 id="add-absen-title" class="h5 fw-bold mb-0">Input Presensi Manual</h1>
            <button type="button" command="close" commandfor="modal-add-absen" class="btn btn-sm btn-outline-secondary" aria-label="Tutup">✕</button>
        </div>
        <div class="dialog-body">
            <div class="row g-3">
                <div class="col-12">
                    <label for="manual_nomer_induk" class="form-label small fw-semibold">Pengguna</label>
                    <select id="manual_nomer_induk" name="nomer_induk" class="form-select" required autofocus>
                        @foreach($usersList as $u)
                            <option value="{{ $u->nomer_induk }}">{{ $u->nomer_induk }} — {{ $u->nama_lengkap }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6">
                    <label for="manual_tanggal" class="form-label small fw-semibold">Tanggal</label>
                    <input id="manual_tanggal" name="tanggal" type="date" value="{{ now()->toDateString() }}" class="form-control" required>
                </div>
                <div class="col-md-6">
                    <label for="manual_status" class="form-label small fw-semibold">Status</label>
                    <select id="manual_status" name="status" class="form-select">
                        @foreach(['Hadir', 'Terlambat', 'Izin', 'Sakit', 'Dispensasi', 'Alfa'] as $s)
                            <option value="{{ $s }}">{{ $s }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6">
                    <label for="manual_jam_masuk" class="form-label small fw-semibold">Jam Masuk</label>
                    <input id="manual_jam_masuk" name="jam_masuk" type="time" value="07:00" class="form-control">
                </div>
                <div class="col-md-6">
                    <label for="manual_jam_keluar" class="form-label small fw-semibold">Jam Keluar</label>
                    <input id="manual_jam_keluar" name="jam_keluar" type="time" class="form-control">
                </div>
                <div class="col-12">
                    <label for="manual_keterangan" class="form-label small fw-semibold">Keterangan</label>
                    <input id="manual_keterangan" name="keterangan" type="text" class="form-control" placeholder="Catatan tambahan (opsional)">
                </div>
            </div>
        </div>
        <div class="dialog-footer">
            <button type="button" command="close" commandfor="modal-add-absen" class="btn btn-outline-secondary">Batal</button>
            <button type="submit" class="btn btn-primary fw-semibold px-4">Simpan</button>
        </div>
    </form>
</dialog>

<dialog id="modal-edit-absen" closedby="any" aria-labelledby="edit-absen-title">
    <form method="POST" action="">
        @csrf @method('PUT')
        <div class="dialog-header">
            <h1 id="edit-absen-title" class="h5 fw-bold mb-0">Edit Presensi</h1>
            <button type="button" command="close" commandfor="modal-edit-absen" class="btn btn-sm btn-outline-secondary" aria-label="Tutup">✕</button>
        </div>
        <div class="dialog-body">
            <div class="row g-3">
                <div class="col-md-6">
                    <label for="edit_jam_masuk" class="form-label small fw-semibold">Jam Masuk</label>
                    <input id="edit_jam_masuk" name="jam_masuk" type="time" step="1" class="form-control" autofocus>
                </div>
                <div class="col-md-6">
                    <label for="edit_jam_keluar" class="form-label small fw-semibold">Jam Keluar</label>
                    <input id="edit_jam_keluar" name="jam_keluar" type="time" step="1" class="form-control">
                </div>
                <div class="col-md-6">
                    <label for="edit_status" class="form-label small fw-semibold">Status</label>
                    <select id="edit_status" name="status" class="form-select">
                        @foreach(['Hadir', 'Terlambat', 'Izin', 'Sakit', 'Dispensasi', 'Alfa'] as $s)
                            <option value="{{ $s }}">{{ $s }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6">
                    <label for="edit_keterangan" class="form-label small fw-semibold">Keterangan</label>
                    <input id="edit_keterangan" name="keterangan" type="text" class="form-control" placeholder="Catatan tambahan">
                </div>
            </div>
        </div>
        <div class="dialog-footer">
            <button type="button" command="close" commandfor="modal-edit-absen" class="btn btn-outline-secondary">Batal</button>
            <button type="submit" class="btn btn-primary fw-semibold px-4">Simpan Perubahan</button>
        </div>
    </form>
</dialog>

@canMenu('master_absensi', 'read')
<dialog id="modal-export-absensi-report" closedby="any" aria-labelledby="export-absensi-title" style="max-width: min(92vw, 32rem);">
    <div class="dialog-header">
        <h1 id="export-absensi-title" class="h6 fw-bold text-dark mb-0">Export Report Presensi</h1>
        <button type="button" command="close" commandfor="modal-export-absensi-report" class="btn-close" aria-label="Tutup"></button>
    </div>
    <form method="GET" action="{{ route('v1.master-absensi.cetak') }}" target="_blank" id="form-export-absensi-report">
        <div class="dialog-body">
            <p class="small text-muted mb-3">Pilih rentang tanggal untuk menampilkan laporan resmi presensi.</p>
            <div class="row g-3">
                <div class="col-md-6">
                    <label for="report-start-date" class="form-label small fw-semibold">Tanggal Mulai</label>
                    <input id="report-start-date" type="date" name="start_date" class="form-control" value="{{ now()->startOfMonth()->toDateString() }}" required autofocus>
                </div>
                <div class="col-md-6">
                    <label for="report-end-date" class="form-label small fw-semibold">Tanggal Selesai</label>
                    <input id="report-end-date" type="date" name="end_date" class="form-control" value="{{ now()->toDateString() }}" required>
                </div>
                <div class="col-md-4">
                    <label for="report-group" class="form-label small fw-semibold">Grup / Kategori</label>
                    <select id="report-group" name="user_group_uid" class="form-select">
                        <option value="">Semua Grup</option>
                        @foreach($groupList as $g)
                            <option value="{{ $g->uid }}">{{ $g->user_group }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label for="report-kelas" class="form-label small fw-semibold">Kelas (Opsional)</label>
                    <select id="report-kelas" name="kelas_uid" class="form-select">
                        <option value="">Semua Kelas</option>
                        @foreach($kelasList as $k)
                            <option value="{{ $k->uid }}">{{ $k->nama_kelas }} {{ $k->jurusan }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label for="report-status" class="form-label small fw-semibold">Status (Opsional)</label>
                    <select id="report-status" name="status" class="form-select">
                        <option value="">Semua Status</option>
                        @foreach(['Hadir', 'Terlambat', 'Izin', 'Sakit', 'Dispensasi', 'Alfa'] as $s)
                            <option value="{{ $s }}">{{ $s }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>
        <div class="dialog-footer">
            <button type="button" command="close" commandfor="modal-export-absensi-report" class="btn btn-outline-secondary">Batal</button>
            <button type="submit" class="btn btn-success fw-semibold px-4">Tampilkan Report</button>
        </div>
    </form>
</dialog>

<script nonce="{{ $cspNonce ?? '' }}">
    if (!('commandForElement' in HTMLButtonElement.prototype)) {
        document.getElementById('btn-open-export-report')?.addEventListener('click', () => {
            document.getElementById('modal-export-absensi-report')?.showModal();
        });
        document.querySelectorAll('[command="close"][commandfor="modal-export-absensi-report"]').forEach(btn => {
            btn.addEventListener('click', () => document.getElementById('modal-export-absensi-report')?.close());
        });
    }
    document.getElementById('form-export-absensi-report')?.addEventListener('submit', () => {
        setTimeout(() => document.getElementById('modal-export-absensi-report')?.close(), 150);
    });
</script>
@endcanMenu
@endsection
