@extends('layouts.app')

@section('title', 'Master Mapel — SMK AL-MANAR')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h3 class="fw-bold text-dark mb-1">Master Mapel &amp; Jadwal</h3>
        <p class="text-muted small mb-0">Pengaturan mata pelajaran dengan multi-jadwal (PIC guru, hari, jam, dan kelas).</p>
    </div>
    @canMenu('master_mapel', 'create')
    <button id="btn-open-add-mapel" type="button" class="btn btn-primary fw-semibold">
        + Tambah Mapel
    </button>
    @endcanMenu
</div>

<div class="box">
    @include('partials.table-search', ['action' => route('v1.mapel.index'), 'placeholder' => 'Cari nama mapel, jenis, guru, hari, atau kelas...'])

    <div tabindex="0" role="region" aria-label="Tabel Master Mapel" class="table-wrapper mb-3">
        <table class="modern-table">
            <thead>
                <tr>
                    <th>Aksi</th>
                    <th>Jenis</th>
                    <th>Nama Mapel</th>
                    <th>Jadwal (Hari, Jam, PIC Guru, Kelas)</th>
                </tr>
            </thead>
            <tbody>
                @forelse($mapelList as $mapel)
                @php
                    $scheduleSummary = $mapel->jadwals->map(function ($j) {
                        $kelasStr = $j->kelas->map(fn ($k) => $k->nama_kelas.' '.$k->jurusan)->implode(', ');
                        return sprintf(
                            '%s %s-%s | %s | %s',
                            $j->hari,
                            substr((string) $j->jam_mulai, 0, 5),
                            substr((string) $j->jam_selesai, 0, 5),
                            $j->picGuru?->nama_lengkap ?? '-',
                            $kelasStr ?: '-'
                        );
                    })->implode(' ; ');

                    $editSchedules = $mapel->jadwals->map(fn ($j) => [
                        'pic_guru_uid' => $j->pic_guru_uid,
                        'hari' => $j->hari,
                        'jam_mulai' => substr((string) $j->jam_mulai, 0, 5),
                        'jam_selesai' => substr((string) $j->jam_selesai, 0, 5),
                        'kelas_uid' => $j->kelas->first()?->uid,
                    ])->values()->all();
                @endphp
                <tr>
                    <td>
                        <div class="d-flex align-items-center gap-1">
                            @if(auth()->user()->hasPermission('master_mapel', 'read'))
                            <button type="button"
                                    class="btn btn-sm btn-outline-secondary p-1 px-2 js-view-row"
                                    data-view-title="Detail Jadwal Mapel"
                                    data-view-json="{{ json_encode([
                                        'Jenis' => $mapel->jenis,
                                        'Nama Mapel' => $mapel->nama_mapel,
                                        'Total Jadwal' => $mapel->jadwals->count().' Sesi',
                                        'Daftar Jadwal' => $scheduleSummary ?: '-',
                                    ]) }}"
                                    aria-label="Lihat detail" title="Lihat detail">
                                <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                </svg>
                            </button>
                            @endif

                            @if(auth()->user()->hasPermission('master_mapel', 'update'))
                            <button type="button"
                                    class="btn btn-sm btn-outline-primary p-1 px-2 js-edit-mapel"
                                    data-edit-url="{{ route('v1.mapel.update', $mapel) }}"
                                    data-mapel-json="{{ json_encode([
                                        'jenis' => $mapel->jenis,
                                        'nama_mapel' => $mapel->nama_mapel,
                                        'schedules' => $editSchedules,
                                    ]) }}"
                                    aria-label="Edit data" title="Edit data">
                                <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" />
                                </svg>
                            </button>
                            @endif

                            @if(auth()->user()->hasPermission('master_mapel', 'delete'))
                            <form method="POST" action="{{ route('v1.mapel.destroy', $mapel) }}" data-confirm="Hapus jadwal mapel ini?" class="d-inline">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger p-1 px-2" aria-label="Hapus data" title="Hapus data">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                    </svg>
                                </button>
                            </form>
                            @endif
                        </div>
                    </td>
                    <td>
                        <span class="badge {{ $mapel->jenis === 'Produktif' ? 'bg-primary' : 'bg-secondary' }}">
                            {{ $mapel->jenis }}
                        </span>
                    </td>
                    <td class="fw-semibold">{{ $mapel->nama_mapel }}</td>
                    <td>
                        <div class="d-flex flex-column gap-1">
                            @forelse($mapel->jadwals as $j)
                                <div class="small">
                                    <span class="badge bg-dark">{{ $j->hari }} {{ substr((string) $j->jam_mulai, 0, 5) }}-{{ substr((string) $j->jam_selesai, 0, 5) }}</span>
                                    <span class="fw-semibold ms-1">{{ $j->picGuru?->nama_lengkap ?? '-' }}</span>
                                    @foreach($j->kelas as $k)
                                        <span class="badge bg-light text-dark border ms-1">{{ $k->nama_kelas }} {{ $k->jurusan }}</span>
                                    @endforeach
                                </div>
                            @empty
                                <span class="text-muted small">-</span>
                            @endforelse
                        </div>
                    </td>
                </tr>
                @empty
                <tr><td colspan="4" class="text-center text-muted py-4">Belum ada jadwal mata pelajaran.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div>{{ $mapelList->links() }}</div>
</div>

<!-- Add Modal -->
<dialog id="modal-add-mapel" closedby="any" aria-labelledby="add-mapel-title" style="max-width: min(95vw, 48rem);">
    <form method="POST" action="{{ route('v1.mapel.store') }}">
        @csrf
        <div class="dialog-header">
            <h1 id="add-mapel-title" class="h5 fw-bold mb-0">Tambah Jadwal Mapel</h1>
            <button type="button" command="close" commandfor="modal-add-mapel" class="btn btn-sm btn-outline-secondary" aria-label="Tutup">✕</button>
        </div>
        <div class="dialog-body" style="max-height:70vh;overflow-y:auto;">
            <div class="row g-3 mb-3">
                <div class="col-md-4">
                    <label for="add_jenis" class="form-label small fw-semibold">Jenis Mapel</label>
                    <select id="add_jenis" name="jenis" class="form-select" required autofocus>
                        <option value="Produktif">Produktif</option>
                        <option value="Umum">Umum</option>
                    </select>
                </div>
                <div class="col-md-8">
                    <label for="add_nama_mapel" class="form-label small fw-semibold">Nama Mata Pelajaran</label>
                    <input id="add_nama_mapel" name="nama_mapel" type="text" class="form-control" required placeholder="Contoh: Pemrograman Web">
                </div>
            </div>

            <div class="d-flex justify-content-between align-items-center mb-2">
                <h2 class="h6 fw-bold mb-0">Daftar Jadwal</h2>
                <button type="button" class="btn btn-sm btn-outline-primary fw-semibold js-add-schedule" data-target="add-schedule-list">
                    + Tambah Jadwal
                </button>
            </div>
            <div id="add-schedule-list" class="d-flex flex-column gap-3"></div>
        </div>
        <div class="dialog-footer">
            <button type="button" command="close" commandfor="modal-add-mapel" class="btn btn-outline-secondary">Batal</button>
            <button type="submit" class="btn btn-primary fw-semibold px-4">Simpan</button>
        </div>
    </form>
</dialog>

<!-- Edit Modal -->
<dialog id="modal-edit-mapel" closedby="any" aria-labelledby="edit-mapel-title" style="max-width: min(95vw, 48rem);">
    <form method="POST" action="">
        @csrf @method('PUT')
        <div class="dialog-header">
            <h1 id="edit-mapel-title" class="h5 fw-bold mb-0">Edit Jadwal Mapel</h1>
            <button type="button" command="close" commandfor="modal-edit-mapel" class="btn btn-sm btn-outline-secondary" aria-label="Tutup">✕</button>
        </div>
        <div class="dialog-body" style="max-height:70vh;overflow-y:auto;">
            <div class="row g-3 mb-3">
                <div class="col-md-4">
                    <label for="edit_jenis" class="form-label small fw-semibold">Jenis Mapel</label>
                    <select id="edit_jenis" name="jenis" class="form-select" required autofocus>
                        <option value="Produktif">Produktif</option>
                        <option value="Umum">Umum</option>
                    </select>
                </div>
                <div class="col-md-8">
                    <label for="edit_nama_mapel" class="form-label small fw-semibold">Nama Mata Pelajaran</label>
                    <input id="edit_nama_mapel" name="nama_mapel" type="text" class="form-control" required>
                </div>
            </div>

            <div class="d-flex justify-content-between align-items-center mb-2">
                <h2 class="h6 fw-bold mb-0">Daftar Jadwal</h2>
                <button type="button" class="btn btn-sm btn-outline-primary fw-semibold js-add-schedule" data-target="edit-schedule-list">
                    + Tambah Jadwal
                </button>
            </div>
            <div id="edit-schedule-list" class="d-flex flex-column gap-3"></div>
        </div>
        <div class="dialog-footer">
            <button type="button" command="close" commandfor="modal-edit-mapel" class="btn btn-outline-secondary">Batal</button>
            <button type="submit" class="btn btn-primary fw-semibold px-4">Simpan Perubahan</button>
        </div>
    </form>
</dialog>
@endsection

@push('scripts')
<script nonce="{{ $cspNonce ?? '' }}">
(function () {
    const guruList = @json($guruList->map(fn ($g) => ['uid' => $g->uid, 'label' => $g->nama_lengkap.' ('.$g->nomer_induk.')'])->values());
    const kelasList = @json($kelasList->map(fn ($k) => ['uid' => $k->uid, 'label' => $k->nama_kelas.' '.$k->jurusan])->values());
    const days = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];

    function createScheduleCard(container, idx, preset = {}) {
        const card = document.createElement('div');
        card.className = 'p-3 rounded-3 border bg-light position-relative schedule-row';

        const header = document.createElement('div');
        header.className = 'd-flex justify-content-between align-items-center mb-2';
        const title = document.createElement('span');
        title.className = 'small fw-bold text-dark schedule-title';
        title.textContent = 'Jadwal #' + (idx + 1);

        const removeBtn = document.createElement('button');
        removeBtn.type = 'button';
        removeBtn.className = 'btn btn-sm btn-outline-danger py-0 px-2 js-remove-schedule';
        removeBtn.textContent = 'Hapus';
        removeBtn.addEventListener('click', () => {
            if (container.querySelectorAll('.schedule-row').length > 1) {
                card.remove();
                reindexContainer(container);
            }
        });
        header.append(title, removeBtn);

        const row = document.createElement('div');
        row.className = 'row g-2';

        // PIC Guru
        const colGuru = document.createElement('div');
        colGuru.className = 'col-md-6';
        colGuru.innerHTML = `<label class="form-label small fw-semibold mb-1">PIC Guru</label>`;
        const selGuru = document.createElement('select');
        selGuru.name = `schedules[${idx}][pic_guru_uid]`;
        selGuru.className = 'form-select form-select-sm';
        selGuru.required = true;
        if (guruList.length === 0) {
            const opt = document.createElement('option');
            opt.value = '';
            opt.textContent = '-- Belum ada user grup Guru --';
            selGuru.appendChild(opt);
        } else {
            guruList.forEach((g) => {
                const opt = document.createElement('option');
                opt.value = g.uid;
                opt.textContent = g.label;
                if (preset.pic_guru_uid === g.uid) opt.selected = true;
                selGuru.appendChild(opt);
            });
        }
        colGuru.appendChild(selGuru);

        // Hari
        const colHari = document.createElement('div');
        colHari.className = 'col-md-6';
        colHari.innerHTML = `<label class="form-label small fw-semibold mb-1">Hari</label>`;
        const selHari = document.createElement('select');
        selHari.name = `schedules[${idx}][hari]`;
        selHari.className = 'form-select form-select-sm';
        selHari.required = true;
        days.forEach((d) => {
            const opt = document.createElement('option');
            opt.value = d;
            opt.textContent = d;
            if ((preset.hari || 'Senin') === d) opt.selected = true;
            selHari.appendChild(opt);
        });
        colHari.appendChild(selHari);

        // Jam Mulai
        const colMulai = document.createElement('div');
        colMulai.className = 'col-md-6';
        colMulai.innerHTML = `<label class="form-label small fw-semibold mb-1">Jam Mulai</label>`;
        const inpMulai = document.createElement('input');
        inpMulai.type = 'time';
        inpMulai.name = `schedules[${idx}][jam_mulai]`;
        inpMulai.className = 'form-control form-control-sm';
        inpMulai.value = preset.jam_mulai || '07:15';
        inpMulai.required = true;
        colMulai.appendChild(inpMulai);

        // Jam Selesai
        const colSelesai = document.createElement('div');
        colSelesai.className = 'col-md-6';
        colSelesai.innerHTML = `<label class="form-label small fw-semibold mb-1">Jam Selesai</label>`;
        const inpSelesai = document.createElement('input');
        inpSelesai.type = 'time';
        inpSelesai.name = `schedules[${idx}][jam_selesai]`;
        inpSelesai.className = 'form-control form-control-sm';
        inpSelesai.value = preset.jam_selesai || '08:45';
        inpSelesai.required = true;
        colSelesai.appendChild(inpSelesai);

        // Kelas dropdown
        const colKelas = document.createElement('div');
        colKelas.className = 'col-12 mt-2';
        colKelas.innerHTML = `<label class="form-label small fw-semibold mb-1">Kelas</label>`;
        const selKelas = document.createElement('select');
        selKelas.name = `schedules[${idx}][kelas_uid]`;
        selKelas.className = 'form-select form-select-sm';
        selKelas.required = true;
        kelasList.forEach((k) => {
            const opt = document.createElement('option');
            opt.value = k.uid;
            opt.textContent = k.label;
            if (preset.kelas_uid === k.uid) opt.selected = true;
            selKelas.appendChild(opt);
        });
        colKelas.appendChild(selKelas);

        row.append(colGuru, colHari, colMulai, colSelesai, colKelas);
        card.append(header, row);
        container.appendChild(card);
        reindexContainer(container);
    }

    function reindexContainer(container) {
        const cards = container.querySelectorAll('.schedule-row');
        cards.forEach((card, i) => {
            const t = card.querySelector('.schedule-title');
            if (t) t.textContent = 'Jadwal #' + (i + 1);
            const rm = card.querySelector('.js-remove-schedule');
            if (rm) rm.disabled = cards.length <= 1;

            card.querySelectorAll('[name]').forEach((el) => {
                el.name = el.name.replace(/schedules\[\d+\]/, `schedules[${i}]`);
            });
        });
    }

    document.getElementById('btn-open-add-mapel')?.addEventListener('click', () => {
        const list = document.getElementById('add-schedule-list');
        if (list) {
            list.innerHTML = '';
            createScheduleCard(list, 0);
        }
        document.getElementById('modal-add-mapel')?.showModal();
    });

    document.querySelectorAll('.js-add-schedule').forEach((btn) => {
        btn.addEventListener('click', () => {
            const target = document.getElementById(btn.getAttribute('data-target'));
            if (!target) return;
            const idx = target.querySelectorAll('.schedule-row').length;
            createScheduleCard(target, idx);
        });
    });

    document.addEventListener('click', (e) => {
        const editBtn = e.target.closest('.js-edit-mapel');
        if (!editBtn) return;
        const dialog = document.getElementById('modal-edit-mapel');
        const form = dialog?.querySelector('form');
        const list = document.getElementById('edit-schedule-list');
        if (!dialog || !form || !list) return;

        form.setAttribute('action', editBtn.getAttribute('data-edit-url') || '');
        let data = {};
        try { data = JSON.parse(editBtn.getAttribute('data-mapel-json') || '{}'); } catch {}

        document.getElementById('edit_jenis').value = data.jenis || 'Produktif';
        document.getElementById('edit_nama_mapel').value = data.nama_mapel || '';

        list.innerHTML = '';
        const schedules = Array.isArray(data.schedules) && data.schedules.length > 0 ? data.schedules : [{}];
        schedules.forEach((sc, idx) => createScheduleCard(list, idx, sc));

        dialog.showModal();
    });
})();
</script>
@endpush
