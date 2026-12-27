@extends('layouts.app')

@section('title', 'Master Mapel — SMK My School')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h3 class="fw-bold text-dark mb-1">Master Mata Pelajaran</h3>
        <p class="text-muted small mb-0">Daftar mata pelajaran, kode mapel, jurusan, dan guru pengampu.</p>
    </div>
    @canMenu('master_mapel', 'create')
        <button type="button" id="btn-add-mapel" command="show-modal" commandfor="dialog-create-mapel" class="btn btn-primary fw-semibold px-3">
            + Tambah Mapel
        </button>
    @endcanMenu
</div>

<div class="box">
    @include('partials.table-search', ['action' => route('v1.mapel.index'), 'placeholder' => 'Cari kode mapel, nama mapel, jenis, jurusan, atau guru...'])

    <div tabindex="0" role="region" aria-label="Tabel Master Mapel" class="table-wrapper mb-3">
        <table class="modern-table">
            <thead>
                <tr>
                    <th>Aksi</th>
                    <th>Kode Mapel</th>
                    <th>Jenis</th>
                    <th>Nama Mata Pelajaran</th>
                    <th>Jurusan</th>
                    <th>Guru Pengampu</th>
                </tr>
            </thead>
            <tbody>
                @forelse($mapelList as $mapel)
                <tr>
                    <td>
                        <div class="d-inline-flex gap-1 align-items-center">
                            @include('partials.action-buttons', [
                                'canRead' => auth()->user()->hasPermission('master_mapel', 'read'),
                                'viewTitle' => 'Detail Mata Pelajaran',
                                'viewData' => [
                                    'Kode Mapel' => $mapel->kode_mapel,
                                    'Jenis' => $mapel->jenis,
                                    'Nama Mapel' => $mapel->nama_mapel,
                                    'Jurusan' => $mapel->jurusan ?? 'Semua Jurusan',
                                    'Guru Pengampu' => $mapel->guru?->nama_lengkap ?? '-',
                                ],
                                'canUpdate' => false,
                                'canDelete' => auth()->user()->hasPermission('master_mapel', 'delete'),
                                'deleteUrl' => route('v1.mapel.destroy', $mapel),
                                'deleteConfirm' => "Apakah Anda yakin ingin menghapus mapel {$mapel->nama_mapel}?",
                            ])
                            @canMenu('master_mapel', 'update')
                                <button type="button"
                                        class="btn btn-sm btn-outline-primary p-1 px-2 btn-edit-mapel"
                                        title="Edit Mapel"
                                        aria-label="Edit Mapel"
                                        data-uid="{{ $mapel->uid }}"
                                        data-kode="{{ $mapel->kode_mapel }}"
                                        data-jenis="{{ $mapel->jenis }}"
                                        data-nama="{{ $mapel->nama_mapel }}"
                                        data-jurusan="{{ $mapel->jurusan ?? '' }}"
                                        data-guru="{{ $mapel->guru_uid ?? '' }}">
                                    <i class="bi bi-pencil" aria-hidden="true"></i>
                                </button>
                            @endcanMenu
                        </div>
                    </td>
                    <td class="font-monospace fw-semibold">{{ $mapel->kode_mapel }}</td>
                    <td>
                        <span class="badge {{ $mapel->jenis === 'Produktif' ? 'bg-success' : 'bg-info text-dark' }}">
                            {{ $mapel->jenis }}
                        </span>
                    </td>
                    <td class="fw-semibold">{{ $mapel->nama_mapel }}</td>
                    <td>{{ $mapel->jurusan ?? 'Semua Jurusan' }}</td>
                    <td>{{ $mapel->guru?->nama_lengkap ?? '-' }}</td>
                </tr>
                @empty
                <tr><td colspan="6" class="text-center text-muted py-4">Belum ada data mata pelajaran.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div>{{ $mapelList->links() }}</div>
</div>

<!-- Create Mapel Dialog -->
<dialog id="dialog-create-mapel" aria-labelledby="create-mapel-title">
    <div class="dialog-header">
        <h1 id="create-mapel-title" class="h6 fw-bold text-dark mb-0">Tambah Mata Pelajaran</h1>
        <button type="button" command="close" commandfor="dialog-create-mapel" class="btn-close" aria-label="Tutup"></button>
    </div>
    <form method="POST" action="{{ route('v1.mapel.store') }}">
        @csrf
        <div class="dialog-body">
            <div class="row g-3">
                <div class="col-md-5">
                    <label for="create-kode-mapel" class="form-label small fw-semibold">Kode Mapel</label>
                    <input id="create-kode-mapel" type="text" name="kode_mapel" class="form-control" placeholder="Contoh: TKJ-01" required autofocus>
                </div>
                <div class="col-md-7">
                    <label for="create-jenis-mapel" class="form-label small fw-semibold">Jenis</label>
                    <select id="create-jenis-mapel" name="jenis" class="form-select mapel-jenis-select" data-jurusan-wrap="create-jurusan-wrap">
                        <option value="Umum">Umum</option>
                        <option value="Produktif">Produktif</option>
                    </select>
                </div>
                <div class="col-12">
                    <label for="create-nama-mapel" class="form-label small fw-semibold">Nama Mata Pelajaran</label>
                    <input id="create-nama-mapel" type="text" name="nama_mapel" class="form-control" required>
                </div>
                <div class="col-md-6 d-none" id="create-jurusan-wrap">
                    <label for="create-jurusan-mapel" class="form-label small fw-semibold">Jurusan</label>
                    <select id="create-jurusan-mapel" name="jurusan" class="form-select">
                        <option value="">-- Pilih Jurusan --</option>
                        <option value="TKJ">TKJ</option>
                        <option value="AKL">AKL</option>
                        <option value="TKR">TKR</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <label for="create-guru-mapel" class="form-label small fw-semibold">Guru Pengampu</label>
                    <select id="create-guru-mapel" name="guru_uid" class="form-select">
                        <option value="">-- Pilih Guru --</option>
                        @foreach($guruList as $g)
                            <option value="{{ $g->uid }}">{{ $g->nama_lengkap }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>
        <div class="dialog-footer">
            <button type="button" command="close" commandfor="dialog-create-mapel" class="btn btn-outline-secondary">Batal</button>
            <button type="submit" class="btn btn-primary fw-semibold">Simpan Mapel</button>
        </div>
    </form>
</dialog>

<!-- Edit Mapel Dialog -->
<dialog id="dialog-edit-mapel" aria-labelledby="edit-mapel-title">
    <div class="dialog-header">
        <h1 id="edit-mapel-title" class="h6 fw-bold text-dark mb-0">Edit Mata Pelajaran</h1>
        <button type="button" command="close" commandfor="dialog-edit-mapel" class="btn-close" aria-label="Tutup"></button>
    </div>
    <form id="form-edit-mapel" method="POST">
        @csrf
        @method('PUT')
        <div class="dialog-body">
            <div class="row g-3">
                <div class="col-md-5">
                    <label for="edit-kode-mapel" class="form-label small fw-semibold">Kode Mapel</label>
                    <input id="edit-kode-mapel" type="text" name="kode_mapel" class="form-control" required autofocus>
                </div>
                <div class="col-md-7">
                    <label for="edit-jenis-mapel" class="form-label small fw-semibold">Jenis</label>
                    <select id="edit-jenis-mapel" name="jenis" class="form-select mapel-jenis-select" data-jurusan-wrap="edit-jurusan-wrap">
                        <option value="Umum">Umum</option>
                        <option value="Produktif">Produktif</option>
                    </select>
                </div>
                <div class="col-12">
                    <label for="edit-nama-mapel" class="form-label small fw-semibold">Nama Mata Pelajaran</label>
                    <input id="edit-nama-mapel" type="text" name="nama_mapel" class="form-control" required>
                </div>
                <div class="col-md-6 d-none" id="edit-jurusan-wrap">
                    <label for="edit-jurusan-mapel" class="form-label small fw-semibold">Jurusan</label>
                    <select id="edit-jurusan-mapel" name="jurusan" class="form-select">
                        <option value="">-- Pilih Jurusan --</option>
                        <option value="TKJ">TKJ</option>
                        <option value="AKL">AKL</option>
                        <option value="TKR">TKR</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <label for="edit-guru-mapel" class="form-label small fw-semibold">Guru Pengampu</label>
                    <select id="edit-guru-mapel" name="guru_uid" class="form-select">
                        <option value="">-- Pilih Guru --</option>
                        @foreach($guruList as $g)
                            <option value="{{ $g->uid }}">{{ $g->nama_lengkap }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>
        <div class="dialog-footer">
            <button type="button" command="close" commandfor="dialog-edit-mapel" class="btn btn-outline-secondary">Batal</button>
            <button type="submit" class="btn btn-primary fw-semibold">Simpan Perubahan</button>
        </div>
    </form>
</dialog>
@endsection

@push('scripts')
<script nonce="{{ $cspNonce ?? '' }}">
    function syncJurusanWrap(sel) {
        const wrap = document.getElementById(sel.dataset.jurusanWrap);
        if (wrap) wrap.classList.toggle('d-none', sel.value !== 'Produktif');
    }

    document.querySelectorAll('.mapel-jenis-select').forEach(sel => {
        syncJurusanWrap(sel);
        sel.addEventListener('change', () => syncJurusanWrap(sel));
    });

    document.querySelectorAll('.btn-edit-mapel').forEach(btn => {
        btn.addEventListener('click', () => {
            const form = document.getElementById('form-edit-mapel');
            form.action = '{{ url('/v1/master-mapel') }}/' + btn.dataset.uid;
            document.getElementById('edit-kode-mapel').value = btn.dataset.kode;
            const jenisSel = document.getElementById('edit-jenis-mapel');
            jenisSel.value = btn.dataset.jenis;
            syncJurusanWrap(jenisSel);
            document.getElementById('edit-nama-mapel').value = btn.dataset.nama;
            document.getElementById('edit-jurusan-mapel').value = btn.dataset.jurusan;
            document.getElementById('edit-guru-mapel').value = btn.dataset.guru;
            document.getElementById('dialog-edit-mapel').showModal();
        });
    });

    if (!('commandForElement' in HTMLButtonElement.prototype)) {
        document.getElementById('btn-add-mapel')?.addEventListener('click', () => document.getElementById('dialog-create-mapel')?.showModal());
        document.querySelectorAll('[command="close"]').forEach(btn => {
            btn.addEventListener('click', () => document.getElementById(btn.getAttribute('commandfor'))?.close());
        });
    }
</script>
@endpush
