@extends('layouts.app')

@section('title', 'Data Kelas — SMK My School')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h3 class="fw-bold text-dark mb-1">Data Kelas</h3>
        <p class="text-muted small mb-0">Manajemen kelas, jurusan, dan wali kelas.</p>
    </div>
    @canMenu('kelas', 'create')
    <button type="button" command="show-modal" commandfor="modal-add-kelas" class="btn btn-primary fw-semibold">
        + Tambah Kelas
    </button>
    @endcanMenu
</div>

<div class="box">
    @include('partials.table-search', ['action' => route('v1.kelas.index'), 'placeholder' => 'Cari kelas, jurusan, atau wali kelas...'])

    <div tabindex="0" role="region" aria-label="Daftar Kelas" class="table-wrapper mb-3">
        <table class="modern-table">
            <thead>
                <tr>
                    <th>Aksi</th>
                    <th>Kelas</th>
                    <th>Jurusan</th>
                    <th>Wali Kelas</th>
                    <th>Jumlah User</th>
                </tr>
            </thead>
            <tbody>
                @forelse($kelasList as $kelas)
                <tr>
                    <td>
                        @include('partials.action-buttons', [
                            'canRead' => auth()->user()->hasPermission('kelas', 'read'),
                            'viewTitle' => 'Detail Kelas',
                            'viewData' => [
                                'Nama Kelas' => $kelas->nama_kelas,
                                'Jurusan' => $kelas->jurusan,
                                'Wali Kelas' => $kelas->wali_kelas ?? '-',
                                'Jumlah User' => $kelas->users_count,
                            ],
                            'canUpdate' => auth()->user()->hasPermission('kelas', 'update'),
                            'editModal' => 'modal-edit-kelas',
                            'editUrl' => route('v1.kelas.update', $kelas),
                            'editData' => [
                                'nama_kelas' => $kelas->nama_kelas,
                                'jurusan' => $kelas->jurusan,
                                'wali_kelas' => $kelas->wali_kelas ?? '',
                            ],
                            'canDelete' => auth()->user()->hasPermission('kelas', 'delete'),
                            'deleteUrl' => route('v1.kelas.destroy', $kelas),
                            'deleteConfirm' => 'Hapus kelas ini?',
                        ])
                    </td>
                    <td class="fw-semibold">{{ $kelas->nama_kelas }}</td>
                    <td>{{ $kelas->jurusan }}</td>
                    <td>{{ $kelas->wali_kelas ?? '-' }}</td>
                    <td>
                        <a href="{{ route('v1.master-user.index', ['tab' => 'semua', 'kelas_uid' => $kelas->uid]) }}"
                           class="badge bg-primary text-decoration-none px-2 py-1"
                           title="Lihat daftar user di kelas ini">
                            {{ $kelas->users_count }} User
                        </a>
                    </td>
                </tr>
                @empty
                <tr><td colspan="5" class="text-center text-muted py-4">Tidak ada data kelas.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div>{{ $kelasList->links() }}</div>
</div>

<dialog id="modal-add-kelas" closedby="any" aria-labelledby="add-kelas-title">
    <form method="POST" action="{{ route('v1.kelas.store') }}">
        @csrf
        <div class="dialog-header">
            <h1 id="add-kelas-title" class="h5 fw-bold mb-0">Tambah Kelas</h1>
            <button type="button" command="close" commandfor="modal-add-kelas" class="btn btn-sm btn-outline-secondary" aria-label="Tutup">✕</button>
        </div>
        <div class="dialog-body">
            <div class="row g-3">
                <div class="col-md-6">
                    <label for="nama_kelas" class="form-label small fw-semibold">Nama Kelas</label>
                    <input id="nama_kelas" name="nama_kelas" type="text" class="form-control" required autofocus placeholder="Contoh: X, XI, XII">
                </div>
                <div class="col-md-6">
                    <label for="jurusan" class="form-label small fw-semibold">Jurusan</label>
                    <input id="jurusan" name="jurusan" type="text" class="form-control" required placeholder="Contoh: TKJ, TKR, AKL">
                </div>
                <div class="col-12">
                    <label for="wali_kelas" class="form-label small fw-semibold">Wali Kelas</label>
                    <input id="wali_kelas" name="wali_kelas" type="text" class="form-control" placeholder="Nama lengkap wali kelas">
                </div>
            </div>
        </div>
        <div class="dialog-footer">
            <button type="button" command="close" commandfor="modal-add-kelas" class="btn btn-outline-secondary">Batal</button>
            <button type="submit" class="btn btn-primary fw-semibold px-4">Simpan</button>
        </div>
    </form>
</dialog>

<dialog id="modal-edit-kelas" closedby="any" aria-labelledby="edit-kelas-title">
    <form method="POST" action="">
        @csrf @method('PUT')
        <div class="dialog-header">
            <h1 id="edit-kelas-title" class="h5 fw-bold mb-0">Edit Kelas</h1>
            <button type="button" command="close" commandfor="modal-edit-kelas" class="btn btn-sm btn-outline-secondary" aria-label="Tutup">✕</button>
        </div>
        <div class="dialog-body">
            <div class="row g-3">
                <div class="col-md-6">
                    <label for="edit_nama_kelas" class="form-label small fw-semibold">Nama Kelas</label>
                    <input id="edit_nama_kelas" name="nama_kelas" type="text" class="form-control" required autofocus>
                </div>
                <div class="col-md-6">
                    <label for="edit_jurusan" class="form-label small fw-semibold">Jurusan</label>
                    <input id="edit_jurusan" name="jurusan" type="text" class="form-control" required>
                </div>
                <div class="col-12">
                    <label for="edit_wali_kelas" class="form-label small fw-semibold">Wali Kelas</label>
                    <input id="edit_wali_kelas" name="wali_kelas" type="text" class="form-control">
                </div>
            </div>
        </div>
        <div class="dialog-footer">
            <button type="button" command="close" commandfor="modal-edit-kelas" class="btn btn-outline-secondary">Batal</button>
            <button type="submit" class="btn btn-primary fw-semibold px-4">Simpan Perubahan</button>
        </div>
    </form>
</dialog>
@endsection
