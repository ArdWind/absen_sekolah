@extends('layouts.app')

@section('title', 'Master Jadwal — SMK My School')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h3 class="fw-bold text-dark mb-1">Master Jadwal Kelas</h3>
        <p class="text-muted small mb-0">Pengaturan jadwal pelajaran, pembiasaan, dan istirahat per kelas.</p>
    </div>
    @canMenu('master_jadwal', 'create')
        <button type="button" id="btn-add-jadwal" command="show-modal" commandfor="dialog-create-jadwal" class="btn btn-primary fw-semibold px-3">
            + Tambah Jadwal
        </button>
    @endcanMenu
</div>

<div class="box">
    <form method="GET" action="{{ route('v1.jadwal.index') }}" class="row g-2 align-items-end mb-3">
        <div class="col-md-4">
            <label for="filter-kelas" class="form-label small fw-semibold mb-1">Pilih Kelas</label>
            <select id="filter-kelas" name="kelas_uid" class="form-select auto-submit-select">
                @foreach($kelasList as $k)
                    <option value="{{ $k->uid }}" {{ $selectedKelasUid === $k->uid ? 'selected' : '' }}>
                        {{ $k->nama_kelas }} {{ $k->jurusan }}
                    </option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3">
            <label for="filter-hari" class="form-label small fw-semibold mb-1">Hari</label>
            <select id="filter-hari" name="hari" class="form-select auto-submit-select">
                <option value="">Semua Hari</option>
                @foreach($hariList as $h)
                    <option value="{{ $h }}" {{ $selectedHari === $h ? 'selected' : '' }}>{{ $h }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-5">
            <label for="filter-q" class="form-label small fw-semibold mb-1">Cari Sesi / Mapel</label>
            <div class="input-group">
                <input id="filter-q" type="text" name="q" class="form-control" value="{{ request('q') }}" placeholder="Cari mapel, jam ke, atau keterangan...">
                <button type="submit" class="btn btn-input-icon" aria-label="Cari" title="Cari">
                    <i class="bi bi-search" aria-hidden="true"></i>
                </button>
            </div>
        </div>
    </form>

    <div tabindex="0" role="region" aria-label="Tabel Master Jadwal" class="table-wrapper mb-3">
        <table class="modern-table">
            <thead>
                <tr>
                    <th>Aksi</th>
                    <th>Hari</th>
                    <th>Jam Ke</th>
                    <th>Waktu</th>
                    <th>Tipe</th>
                    <th>Mapel / Keterangan</th>
                    <th>Guru Pengampu</th>
                </tr>
            </thead>
            <tbody>
                @forelse($jadwalList as $j)
                @php
                    $tipeBadge = match($j->tipe) {
                        'Istirahat' => 'bg-warning text-dark',
                        'Pembiasaan' => 'bg-info text-dark',
                        default => 'bg-success',
                    };
                    $mapelLabel = $j->mapel ? "{$j->mapel->kode_mapel} — {$j->mapel->nama_mapel}" : ($j->keterangan ?? $j->tipe);
                @endphp
                <tr>
                    <td>
                        <div class="d-inline-flex gap-1 align-items-center">
                            @include('partials.action-buttons', [
                                'canRead' => auth()->user()->hasPermission('master_jadwal', 'read'),
                                'viewTitle' => 'Detail Jadwal Kelas',
                                'viewData' => [
                                    'Kelas' => ($j->kelas?->nama_kelas ?? '').' '.($j->kelas?->jurusan ?? ''),
                                    'Hari' => $j->hari,
                                    'Jam Ke' => $j->jam_ke ?? '-',
                                    'Waktu' => substr($j->jam_mulai, 0, 5).' - '.substr($j->jam_selesai, 0, 5),
                                    'Tipe' => $j->tipe,
                                    'Mapel / Keterangan' => $mapelLabel,
                                    'Guru Pengampu' => $j->mapel?->guru?->nama_lengkap ?? '-',
                                ],
                                'canUpdate' => false,
                                'canDelete' => auth()->user()->hasPermission('master_jadwal', 'delete'),
                                'deleteUrl' => route('v1.jadwal.destroy', $j),
                                'deleteConfirm' => "Apakah Anda yakin ingin menghapus jadwal {$j->hari} ({$mapelLabel})?",
                            ])
                            @canMenu('master_jadwal', 'update')
                                <button type="button"
                                        class="btn btn-sm btn-outline-primary p-1 px-2 btn-edit-jadwal"
                                        title="Edit Jadwal"
                                        aria-label="Edit Jadwal"
                                        data-uid="{{ $j->uid }}"
                                        data-kelas="{{ $j->kelas_uid }}"
                                        data-hari="{{ $j->hari }}"
                                        data-jam-ke="{{ $j->jam_ke ?? '' }}"
                                        data-mulai="{{ substr($j->jam_mulai, 0, 5) }}"
                                        data-selesai="{{ substr($j->jam_selesai, 0, 5) }}"
                                        data-tipe="{{ $j->tipe }}"
                                        data-mapel="{{ $j->mapel_uid ?? '' }}"
                                        data-ket="{{ $j->keterangan ?? '' }}">
                                    <i class="bi bi-pencil" aria-hidden="true"></i>
                                </button>
                            @endcanMenu
                        </div>
                    </td>
                    <td class="fw-semibold">{{ $j->hari }}</td>
                    <td class="font-monospace">{{ $j->jam_ke ?? '-' }}</td>
                    <td class="font-monospace small">{{ substr($j->jam_mulai, 0, 5) }} - {{ substr($j->jam_selesai, 0, 5) }}</td>
                    <td><span class="badge {{ $tipeBadge }}">{{ $j->tipe }}</span></td>
                    <td class="fw-semibold">{{ $mapelLabel }}</td>
                    <td>{{ $j->mapel?->guru?->nama_lengkap ?? '-' }}</td>
                </tr>
                @empty
                <tr><td colspan="7" class="text-center text-muted py-4">Belum ada jadwal untuk kelas ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div>{{ $jadwalList->links() }}</div>
</div>

<!-- Create Jadwal Dialog -->
<dialog id="dialog-create-jadwal" aria-labelledby="create-jadwal-title">
    <div class="dialog-header">
        <h1 id="create-jadwal-title" class="h6 fw-bold text-dark mb-0">Tambah Jadwal Kelas</h1>
        <button type="button" command="close" commandfor="dialog-create-jadwal" class="btn-close" aria-label="Tutup"></button>
    </div>
    <form method="POST" action="{{ route('v1.jadwal.store') }}">
        @csrf
        <div class="dialog-body">
            <div class="row g-3">
                <div class="col-md-6">
                    <label for="create-jadwal-kelas" class="form-label small fw-semibold">Kelas</label>
                    <select id="create-jadwal-kelas" name="kelas_uid" class="form-select" required>
                        @foreach($kelasList as $k)
                            <option value="{{ $k->uid }}" {{ $selectedKelasUid === $k->uid ? 'selected' : '' }}>
                                {{ $k->nama_kelas }} {{ $k->jurusan }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6">
                    <label for="create-jadwal-hari" class="form-label small fw-semibold">Hari</label>
                    <select id="create-jadwal-hari" name="hari" class="form-select" required>
                        @foreach($hariList as $h)
                            <option value="{{ $h }}" {{ $selectedHari === $h ? 'selected' : '' }}>{{ $h }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label for="create-jadwal-jamke" class="form-label small fw-semibold">Jam Ke</label>
                    <input id="create-jadwal-jamke" type="text" name="jam_ke" class="form-control" placeholder="JP 1 / -">
                </div>
                <div class="col-md-4">
                    <label for="create-jadwal-mulai" class="form-label small fw-semibold">Jam Mulai</label>
                    <input id="create-jadwal-mulai" type="time" name="jam_mulai" class="form-control" required>
                </div>
                <div class="col-md-4">
                    <label for="create-jadwal-selesai" class="form-label small fw-semibold">Jam Selesai</label>
                    <input id="create-jadwal-selesai" type="time" name="jam_selesai" class="form-control" required>
                </div>
                <div class="col-md-5">
                    <label for="create-jadwal-tipe" class="form-label small fw-semibold">Tipe Sesi</label>
                    <select id="create-jadwal-tipe" name="tipe" class="form-select jadwal-tipe-select" data-prefix="create">
                        @foreach($tipeList as $t)
                            <option value="{{ $t }}">{{ $t }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-7" id="create-mapel-wrap">
                    <label for="create-jadwal-mapel" class="form-label small fw-semibold">Mata Pelajaran</label>
                    <select id="create-jadwal-mapel" name="mapel_uid" class="form-select">
                        <option value="">-- Pilih Mapel --</option>
                        @foreach($mapelList as $m)
                            <option value="{{ $m->uid }}">[{{ $m->kode_mapel }}] {{ $m->nama_mapel }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12">
                    <label for="create-jadwal-ket" class="form-label small fw-semibold">Keterangan (Opsional)</label>
                    <input id="create-jadwal-ket" type="text" name="keterangan" class="form-control" placeholder="Contoh: Upacara Bendera / Istirahat 1">
                </div>
            </div>
        </div>
        <div class="dialog-footer">
            <button type="button" command="close" commandfor="dialog-create-jadwal" class="btn btn-outline-secondary">Batal</button>
            <button type="submit" class="btn btn-primary fw-semibold">Simpan Jadwal</button>
        </div>
    </form>
</dialog>

<!-- Edit Jadwal Dialog -->
<dialog id="dialog-edit-jadwal" aria-labelledby="edit-jadwal-title">
    <div class="dialog-header">
        <h1 id="edit-jadwal-title" class="h6 fw-bold text-dark mb-0">Edit Jadwal Kelas</h1>
        <button type="button" command="close" commandfor="dialog-edit-jadwal" class="btn-close" aria-label="Tutup"></button>
    </div>
    <form id="form-edit-jadwal" method="POST">
        @csrf
        @method('PUT')
        <div class="dialog-body">
            <div class="row g-3">
                <div class="col-md-6">
                    <label for="edit-jadwal-kelas" class="form-label small fw-semibold">Kelas</label>
                    <select id="edit-jadwal-kelas" name="kelas_uid" class="form-select" required>
                        @foreach($kelasList as $k)
                            <option value="{{ $k->uid }}">{{ $k->nama_kelas }} {{ $k->jurusan }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6">
                    <label for="edit-jadwal-hari" class="form-label small fw-semibold">Hari</label>
                    <select id="edit-jadwal-hari" name="hari" class="form-select" required>
                        @foreach($hariList as $h)
                            <option value="{{ $h }}">{{ $h }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label for="edit-jadwal-jamke" class="form-label small fw-semibold">Jam Ke</label>
                    <input id="edit-jadwal-jamke" type="text" name="jam_ke" class="form-control">
                </div>
                <div class="col-md-4">
                    <label for="edit-jadwal-mulai" class="form-label small fw-semibold">Jam Mulai</label>
                    <input id="edit-jadwal-mulai" type="time" name="jam_mulai" class="form-control" required>
                </div>
                <div class="col-md-4">
                    <label for="edit-jadwal-selesai" class="form-label small fw-semibold">Jam Selesai</label>
                    <input id="edit-jadwal-selesai" type="time" name="jam_selesai" class="form-control" required>
                </div>
                <div class="col-md-5">
                    <label for="edit-jadwal-tipe" class="form-label small fw-semibold">Tipe Sesi</label>
                    <select id="edit-jadwal-tipe" name="tipe" class="form-select jadwal-tipe-select" data-prefix="edit">
                        @foreach($tipeList as $t)
                            <option value="{{ $t }}">{{ $t }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-7" id="edit-mapel-wrap">
                    <label for="edit-jadwal-mapel" class="form-label small fw-semibold">Mata Pelajaran</label>
                    <select id="edit-jadwal-mapel" name="mapel_uid" class="form-select">
                        <option value="">-- Pilih Mapel --</option>
                        @foreach($mapelList as $m)
                            <option value="{{ $m->uid }}">[{{ $m->kode_mapel }}] {{ $m->nama_mapel }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12">
                    <label for="edit-jadwal-ket" class="form-label small fw-semibold">Keterangan (Opsional)</label>
                    <input id="edit-jadwal-ket" type="text" name="keterangan" class="form-control">
                </div>
            </div>
        </div>
        <div class="dialog-footer">
            <button type="button" command="close" commandfor="dialog-edit-jadwal" class="btn btn-outline-secondary">Batal</button>
            <button type="submit" class="btn btn-primary fw-semibold">Simpan Perubahan</button>
        </div>
    </form>
</dialog>
@endsection

@push('scripts')
<script nonce="{{ $cspNonce ?? '' }}">
    function syncJadwalTipe(sel) {
        const prefix = sel.dataset.prefix;
        const wrap = document.getElementById(prefix + '-mapel-wrap');
        const mapelSel = document.getElementById(prefix + '-jadwal-mapel');
        const isPelajaran = sel.value === 'Pelajaran';
        wrap?.classList.toggle('d-none', !isPelajaran);
        if (mapelSel) mapelSel.required = isPelajaran;
    }

    document.querySelectorAll('.jadwal-tipe-select').forEach(sel => {
        syncJadwalTipe(sel);
        sel.addEventListener('change', () => syncJadwalTipe(sel));
    });

    document.querySelectorAll('.btn-edit-jadwal').forEach(btn => {
        btn.addEventListener('click', () => {
            const form = document.getElementById('form-edit-jadwal');
            form.action = '{{ url('/v1/master-jadwal') }}/' + btn.dataset.uid;
            document.getElementById('edit-jadwal-kelas').value = btn.dataset.kelas;
            document.getElementById('edit-jadwal-hari').value = btn.dataset.hari;
            document.getElementById('edit-jadwal-jamke').value = btn.dataset.jamKe;
            document.getElementById('edit-jadwal-mulai').value = btn.dataset.mulai;
            document.getElementById('edit-jadwal-selesai').value = btn.dataset.selesai;

            const tipeSel = document.getElementById('edit-jadwal-tipe');
            tipeSel.value = btn.dataset.tipe;
            syncJadwalTipe(tipeSel);

            document.getElementById('edit-jadwal-mapel').value = btn.dataset.mapel;
            document.getElementById('edit-jadwal-ket').value = btn.dataset.ket;
            document.getElementById('dialog-edit-jadwal').showModal();
        });
    });

    if (!('commandForElement' in HTMLButtonElement.prototype)) {
        document.getElementById('btn-add-jadwal')?.addEventListener('click', () => document.getElementById('dialog-create-jadwal')?.showModal());
        document.querySelectorAll('[command="close"]').forEach(btn => {
            btn.addEventListener('click', () => document.getElementById(btn.getAttribute('commandfor'))?.close());
        });
    }
</script>
@endpush
