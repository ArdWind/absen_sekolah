@extends('layouts.app')

@section('title', 'Master Absensi — SMK AL-MANAR')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h3 class="fw-bold text-dark mb-1">Master Absensi &amp; Laporan</h3>
        <p class="text-muted small mb-0">Riwayat kehadiran dari Kiosk dan input koreksi presensi.</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        @canMenu('master_absensi', 'read')
        <a href="{{ route('v1.master-absensi.rekap', request()->query()) }}" class="btn btn-sm btn-dark fw-semibold">Rekap Kehadiran</a>
        <a href="{{ route('v1.master-absensi.cetak', request()->query()) }}" target="_blank" class="btn btn-sm btn-success fw-semibold">Cetak Laporan</a>
        <a href="{{ route('v1.master-absensi.export-csv', request()->query()) }}" class="btn btn-sm btn-outline-secondary fw-semibold">Export CSV</a>
        @endcanMenu
        @canMenu('master_absensi', 'create')
        <button type="button" command="show-modal" commandfor="modal-add-absen" class="btn btn-sm btn-primary fw-semibold">+ Input Manual</button>
        @endcanMenu
    </div>
</div>

<div class="box">
    @include('partials.table-search', ['action' => route('v1.master-absensi.index'), 'placeholder' => 'Cari nama, NIS, kelas, tanggal, metode, status...'])

    <div tabindex="0" role="region" aria-label="Tabel Master Absensi" class="table-wrapper mb-3">
        <table class="modern-table">
            <thead>
                <tr>
                    <th>Aksi</th>
                    <th>Status</th>
                    <th>Tanggal</th>
                    <th>Nomor Induk</th>
                    <th>Nama</th>
                    <th>Kelas</th>
                    <th>Masuk / Keluar</th>
                    <th>Via</th>
                    <th>Keterangan</th>
                </tr>
            </thead>
            <tbody>
                @forelse($absensi as $row)
                <tr>
                    <td>
                        @include('partials.action-buttons', [
                            'canRead' => auth()->user()->hasPermission('master_absensi', 'read'),
                            'viewTitle' => 'Detail Presensi',
                            'viewData' => [
                                'Tanggal' => $row->tanggal->format('d/m/Y'),
                                'Nomor Induk' => $row->nomer_induk,
                                'Nama' => $row->user?->nama_lengkap ?? '-',
                                'Kelas' => $row->user?->kelas ? $row->user->kelas->nama_kelas.' '.$row->user->kelas->jurusan : '-',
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
                    <td>{{ $row->tanggal->format('d/m/Y') }}</td>
                    <td class="font-monospace small">{{ $row->nomer_induk }}</td>
                    <td class="fw-semibold">{{ $row->user?->nama_lengkap ?? '-' }}</td>
                    <td>{{ $row->user?->kelas ? $row->user->kelas->nama_kelas.' '.$row->user->kelas->jurusan : '-' }}</td>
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
@endsection
