@extends('layouts.app')

@section('title', 'Ajukan Izin — SMK My School')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h3 class="fw-bold text-dark mb-1">Permohonan Izin</h3>
        <p class="text-muted small mb-0">Pengajuan izin, sakit, atau dispensasi.</p>
    </div>
    @canMenu('permohonan_izin', 'create')
    <button type="button" command="show-modal" commandfor="modal-add-izin" class="btn btn-primary fw-semibold">
        + Ajukan Izin
    </button>
    @endcanMenu
</div>

<div class="box">
    @include('partials.table-search', ['action' => route('v1.izin.index'), 'placeholder' => 'Cari nama, NIS, tanggal, jenis izin, status, atau keterangan...'])

    <div tabindex="0" role="region" aria-label="Tabel Permohonan Izin" class="table-wrapper mb-3">
        <table class="modern-table">
            <thead>
                <tr>
                    <th>Aksi</th>
                    <th>Status</th>
                    <th>Approver</th>
                    <th>Approve At</th>
                    <th>Tanggal Izin</th>
                    <th>Nomor Induk</th>
                    <th>Nama User</th>
                    <th>Jenis Izin</th>
                    <th>Keterangan</th>
                    <th>Lampiran</th>
                </tr>
            </thead>
            <tbody>
                @forelse($izins as $izin)
                <tr>
                    <td>
                        @include('partials.action-buttons', [
                            'canRead' => auth()->user()->hasPermission('permohonan_izin', 'read'),
                            'viewTitle' => 'Detail Permohonan Izin',
                            'viewData' => [
                                'Tanggal Izin' => $izin->izin_tanggal->translatedFormat('d M Y'),
                                'Nomor Induk' => $izin->nomer_induk,
                                'Nama User' => $izin->nama_user,
                                'Jenis Izin' => $izin->jenis_izin,
                                'Approver' => $izin->approver_name ?? '-',
                                'Status Approval' => $izin->status_approval,
                                'Approve At' => $izin->approved_at ? $izin->approved_at->translatedFormat('d M Y H:i') : '-',
                                'Keterangan' => $izin->keterangan ?? '-',
                                'Alasan Reject' => $izin->reject_reason ?? '-',
                                'Lampiran' => $izin->lampiran ? basename($izin->lampiran) : '-',
                            ],
                            'canUpdate' => auth()->user()->hasPermission('permohonan_izin', 'update'),
                            'editModal' => 'modal-edit-izin',
                            'editUrl' => route('v1.izin.update', $izin),
                            'editData' => [
                                'izin_tanggal' => $izin->izin_tanggal->toDateString(),
                                'jenis_izin' => $izin->jenis_izin,
                                'status_approval' => $izin->status_approval,
                                'keterangan' => $izin->keterangan ?? '',
                            ],
                            'canDelete' => auth()->user()->hasPermission('permohonan_izin', 'delete'),
                            'deleteUrl' => route('v1.izin.destroy', $izin),
                            'deleteConfirm' => 'Hapus permohonan izin ini?',
                        ])
                    </td>
                    <td>
                        <span class="badge {{ $izin->status_approval === 'Disetujui' ? 'bg-success' : ($izin->status_approval === 'Ditolak' ? 'bg-danger' : 'bg-warning text-dark') }}">
                            {{ $izin->status_approval }}
                        </span>
                    </td>
                    <td>{{ $izin->approver_name ?? '-' }}</td>
                    <td class="font-monospace small">{{ $izin->approved_at ? $izin->approved_at->translatedFormat('d M Y H:i') : '-' }}</td>
                    <td>{{ $izin->izin_tanggal->translatedFormat('d M Y') }}</td>
                    <td class="font-monospace small">{{ $izin->nomer_induk }}</td>
                    <td class="fw-semibold">{{ $izin->nama_user }}</td>
                    <td><span class="badge bg-secondary">{{ $izin->jenis_izin }}</span></td>
                    <td>{{ \Illuminate\Support\Str::limit($izin->keterangan ?? '-', 45) }}</td>
                    <td>
                        @if($izin->lampiran)
                            <a href="{{ route('v1.izin.lampiran', $izin) }}" target="_blank" class="badge bg-info text-dark text-decoration-none">
                                Lihat File
                            </a>
                        @else
                            <span class="text-muted small">-</span>
                        @endif
                    </td>
                </tr>
                @empty
                <tr><td colspan="10" class="text-center text-muted py-4">Belum ada permohonan izin.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div>{{ $izins->links() }}</div>
</div>

<dialog id="modal-add-izin" aria-labelledby="add-izin-title">
    <form method="POST" action="{{ route('v1.izin.store') }}" enctype="multipart/form-data">
        @csrf
        <div class="dialog-header">
            <h1 id="add-izin-title" class="h5 fw-bold mb-0">Ajukan Permohonan Izin</h1>
            <button type="button" command="close" commandfor="modal-add-izin" class="btn btn-sm btn-outline-secondary" aria-label="Tutup">✕</button>
        </div>
        <div class="dialog-body">
            <div class="row g-3">
                <div class="col-12">
                    <div class="p-2 px-3 rounded border bg-light small">
                        <span class="text-muted">Pemohon:</span>
                        <strong class="ms-1">{{ auth()->user()->nama_lengkap }}</strong>
                        <span class="text-muted font-monospace ms-1">({{ auth()->user()->nomer_induk }})</span>
                    </div>
                </div>
                <div class="col-md-6">
                    <label for="izin_tanggal" class="form-label small fw-semibold">Tanggal Izin</label>
                    <input id="izin_tanggal" name="izin_tanggal" type="date" value="{{ now()->toDateString() }}" class="form-control" required autofocus>
                </div>
                <div class="col-md-6">
                    <label for="jenis_izin" class="form-label small fw-semibold">Jenis Izin</label>
                    <select id="jenis_izin" name="jenis_izin" class="form-select" required>
                        <option value="Izin">Izin</option>
                        <option value="Sakit">Sakit</option>
                        <option value="Dispensasi">Dispensasi</option>
                    </select>
                </div>
                <div class="col-12">
                    <label for="izin_keterangan" class="form-label small fw-semibold">Keterangan</label>
                    <textarea id="izin_keterangan" name="keterangan" rows="2" class="form-control" placeholder="Alasan izin atau sakit..."></textarea>
                </div>
                <div class="col-12">
                    <label for="izin_lampiran" class="form-label small fw-semibold">Lampiran (JPG / PNG / PDF, maks. 5 MB)</label>
                    <input id="izin_lampiran" name="lampiran" type="file" accept=".jpg,.jpeg,.png,.pdf" class="form-control">
                </div>
            </div>
        </div>
        <div class="dialog-footer">
            <button type="button" command="close" commandfor="modal-add-izin" class="btn btn-outline-secondary">Batal</button>
            <button type="submit" class="btn btn-primary fw-semibold px-4">Kirim Permohonan</button>
        </div>
    </form>
</dialog>

<dialog id="modal-edit-izin" aria-labelledby="edit-izin-title">
    <form method="POST" action="" enctype="multipart/form-data">
        @csrf @method('PUT')
        <div class="dialog-header">
            <h1 id="edit-izin-title" class="h5 fw-bold mb-0">Edit / Approval Permohonan Izin</h1>
            <button type="button" command="close" commandfor="modal-edit-izin" class="btn btn-sm btn-outline-secondary" aria-label="Tutup">✕</button>
        </div>
        <div class="dialog-body">
            <div class="row g-3">
                <div class="col-md-4">
                    <label for="edit_izin_tanggal" class="form-label small fw-semibold">Tanggal Izin</label>
                    <input id="edit_izin_tanggal" name="izin_tanggal" type="date" class="form-control" required autofocus>
                </div>
                <div class="col-md-4">
                    <label for="edit_jenis_izin" class="form-label small fw-semibold">Jenis Izin</label>
                    <select id="edit_jenis_izin" name="jenis_izin" class="form-select" required>
                        <option value="Izin">Izin</option>
                        <option value="Sakit">Sakit</option>
                        <option value="Dispensasi">Dispensasi</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label for="edit_status_approval" class="form-label small fw-semibold">Status Approval</label>
                    <select id="edit_status_approval" name="status_approval" class="form-select" required>
                        <option value="Pending">Pending</option>
                        <option value="Disetujui">Disetujui</option>
                        <option value="Ditolak">Ditolak</option>
                    </select>
                </div>
                <div class="col-12">
                    <label for="edit_izin_keterangan" class="form-label small fw-semibold">Keterangan</label>
                    <textarea id="edit_izin_keterangan" name="keterangan" rows="2" class="form-control"></textarea>
                </div>
                <div class="col-12">
                    <label for="edit_izin_lampiran" class="form-label small fw-semibold">Ganti Lampiran (Opsional)</label>
                    <input id="edit_izin_lampiran" name="lampiran" type="file" accept=".jpg,.jpeg,.png,.pdf" class="form-control">
                </div>
            </div>
        </div>
        <div class="dialog-footer">
            <button type="button" command="close" commandfor="modal-edit-izin" class="btn btn-outline-secondary">Batal</button>
            <button type="submit" class="btn btn-primary fw-semibold px-4">Simpan Perubahan</button>
        </div>
    </form>
</dialog>
@endsection
