@extends('layouts.app')

@section('title', 'Approve Izin — SMK My School')

@section('content')
<div class="mb-4">
    <h3 class="fw-bold text-dark mb-1">Approve Permohonan Izin</h3>
    <p class="text-muted small mb-0">Daftar permohonan izin yang memerlukan persetujuan Anda.</p>
</div>

<div class="box">
    @include('partials.table-search', ['action' => route('v1.approve-izin.index'), 'placeholder' => 'Cari nama pemohon, nomor induk, tanggal, jenis izin, atau status...'])

    <div tabindex="0" role="region" aria-label="Tabel Approve Izin" class="table-wrapper mb-3">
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
                    <th>Lampiran</th>
                </tr>
            </thead>
            <tbody>
                @forelse($izins as $izin)
                <tr>
                    <td>
                        <div class="d-flex align-items-center gap-1">
                            <button type="button"
                                    class="btn btn-sm btn-outline-secondary p-1 px-2 js-open-approve-detail"
                                    data-approve-url="{{ route('v1.approve-izin.approve', $izin) }}"
                                    data-reject-url="{{ route('v1.approve-izin.reject', $izin) }}"
                                    data-detail-json="{{ json_encode([
                                        'Nomor Induk' => $izin->nomer_induk,
                                        'Nama User' => $izin->nama_user,
                                        'Tanggal Izin' => $izin->izin_tanggal->translatedFormat('d M Y'),
                                        'Jenis Izin' => $izin->jenis_izin,
                                        'Approver' => $izin->approver_name ?? '-',
                                        'Status' => $izin->status_approval,
                                        'Approve At' => $izin->approved_at ? $izin->approved_at->translatedFormat('d M Y H:i') : '-',
                                        'Keterangan' => $izin->keterangan ?? '-',
                                        'Alasan Reject' => $izin->reject_reason ?? '-',
                                        'lampiran_url' => $izin->lampiran ? route('v1.izin.lampiran', $izin) : null,
                                        'existing_absensi' => $existingAbsensiMap[$izin->uid] ?? null,
                                    ]) }}"
                                    aria-label="Lihat detail &amp; approval"
                                    title="Lihat detail &amp; approval">
                                <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                </svg>
                            </button>

                            @if(auth()->user()->isAdmin() && $izin->status_approval === 'Disetujui')
                            <button type="button"
                                    class="btn btn-sm btn-outline-primary p-1 px-2 js-edit-row"
                                    data-edit-modal="modal-edit-approve-izin"
                                    data-edit-url="{{ route('v1.izin.update', $izin) }}"
                                    data-edit-json="{{ json_encode([
                                        'izin_tanggal' => $izin->izin_tanggal->toDateString(),
                                        'jenis_izin' => $izin->jenis_izin,
                                        'status_approval' => $izin->status_approval,
                                        'keterangan' => $izin->keterangan ?? '',
                                        'reject_reason' => $izin->reject_reason ?? '',
                                    ]) }}"
                                    aria-label="Edit data"
                                    title="Edit data">
                                <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" />
                                </svg>
                            </button>

                            <form method="POST" action="{{ route('v1.izin.destroy', $izin) }}" data-confirm="Hapus permohonan izin ini?" class="d-inline">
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
                    <td>
                        @if($izin->lampiran)
                            <a href="{{ route('v1.izin.lampiran', $izin) }}" target="_blank" class="badge bg-info text-dark text-decoration-none">Lihat File</a>
                        @else
                            <span class="text-muted small">-</span>
                        @endif
                    </td>
                </tr>
                @empty
                <tr><td colspan="9" class="text-center text-muted py-4">Tidak ada permohonan izin untuk diproses.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div>{{ $izins->links() }}</div>
</div>

<!-- Detail & Approve/Reject Modal -->
<dialog id="modal-approve-detail" closedby="any" aria-labelledby="approve-detail-title">
    <div class="dialog-header">
        <h1 id="approve-detail-title" class="h5 fw-bold mb-0">Detail Permohonan Izin</h1>
        <button type="button" command="close" commandfor="modal-approve-detail" class="btn btn-sm btn-outline-secondary" aria-label="Tutup">✕</button>
    </div>
    <div class="dialog-body">
        <div id="approve-detail-grid" class="row g-2 mb-3"></div>

        <div id="approve-lampiran-wrap" class="d-none mb-3">
            <a id="approve-lampiran-link" href="#" target="_blank" class="btn btn-sm btn-outline-info fw-semibold">Buka Lampiran</a>
        </div>

        <form id="form-reject-izin" method="POST" action="" class="border-top pt-3 mt-2">
            @csrf
            <label for="reject_reason" class="form-label small fw-semibold">Alasan Reject (Wajib diisi jika menolak)</label>
            <textarea id="reject_reason" name="reject_reason" rows="2" class="form-control form-control-sm" placeholder="Tuliskan alasan penolakan..." required></textarea>
        </form>
    </div>
    <div class="dialog-footer justify-content-between">
        <button type="button" command="close" commandfor="modal-approve-detail" class="btn btn-outline-secondary btn-sm" autofocus>Tutup</button>
        <div class="d-flex gap-2">
            <button type="submit" form="form-reject-izin" class="btn btn-danger btn-sm px-3 fw-semibold">Reject</button>
            <form id="form-approve-izin" method="POST" action="" class="d-inline">
                @csrf
                <input type="hidden" id="approve-force-replace" name="force_replace" value="0">
                <button type="submit" class="btn btn-success btn-sm px-3 fw-semibold">Approve</button>
            </form>
        </div>
    </div>
</dialog>

<dialog id="modal-conflict-approve" closedby="any" aria-labelledby="conflict-approve-title" style="max-width: min(92vw, 30rem);">
    <div class="dialog-header">
        <h1 id="conflict-approve-title" class="h6 fw-bold text-dark mb-0">Terdeteksi Data Absensi</h1>
        <button type="button" command="close" commandfor="modal-conflict-approve" class="btn btn-sm btn-outline-secondary" aria-label="Tutup">✕</button>
    </div>
    <div class="dialog-body">
        <p id="conflict-approve-text" class="small text-dark mb-0"></p>
    </div>
    <div class="dialog-footer d-flex flex-wrap justify-content-end gap-2">
        <button type="button" command="close" commandfor="modal-conflict-approve" class="btn btn-outline-secondary btn-sm">Batal</button>
        <button type="button" id="btn-conflict-reject" class="btn btn-danger btn-sm fw-semibold">Reject Izin (Pertahankan Absen)</button>
        <button type="button" id="btn-conflict-force" class="btn btn-success btn-sm fw-semibold">Setujui &amp; Gantikan Absen</button>
    </div>
</dialog>

@if(auth()->user()->isAdmin())
<dialog id="modal-edit-approve-izin" aria-labelledby="edit-approve-izin-title">
    <form method="POST" action="" enctype="multipart/form-data">
        @csrf @method('PUT')
        <div class="dialog-header">
            <h1 id="edit-approve-izin-title" class="h5 fw-bold mb-0">Edit Permohonan Izin</h1>
            <button type="button" command="close" commandfor="modal-edit-approve-izin" class="btn btn-sm btn-outline-secondary" aria-label="Tutup">✕</button>
        </div>
        <div class="dialog-body">
            <div class="row g-3">
                <div class="col-md-4">
                    <label for="edit_a_tanggal" class="form-label small fw-semibold">Tanggal Izin</label>
                    <input id="edit_a_tanggal" name="izin_tanggal" type="date" class="form-control" required autofocus>
                </div>
                <div class="col-md-4">
                    <label for="edit_a_jenis" class="form-label small fw-semibold">Jenis Izin</label>
                    <select id="edit_a_jenis" name="jenis_izin" class="form-select" required>
                        <option value="Izin">Izin</option>
                        <option value="Sakit">Sakit</option>
                        <option value="Dispensasi">Dispensasi</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label for="edit_a_status" class="form-label small fw-semibold">Status Approval</label>
                    <select id="edit_a_status" name="status_approval" class="form-select" required>
                        <option value="Pending">Pending</option>
                        <option value="Disetujui">Disetujui</option>
                        <option value="Ditolak">Ditolak</option>
                    </select>
                </div>
                <div class="col-12">
                    <label for="edit_a_ket" class="form-label small fw-semibold">Keterangan</label>
                    <textarea id="edit_a_ket" name="keterangan" rows="2" class="form-control"></textarea>
                </div>
                <div class="col-12">
                    <label for="edit_a_reject" class="form-label small fw-semibold">Alasan Reject (Jika Ditolak)</label>
                    <textarea id="edit_a_reject" name="reject_reason" rows="2" class="form-control" placeholder="Opsional"></textarea>
                </div>
            </div>
        </div>
        <div class="dialog-footer">
            <button type="button" command="close" commandfor="modal-edit-approve-izin" class="btn btn-outline-secondary">Batal</button>
            <button type="submit" class="btn btn-primary fw-semibold px-4">Simpan Perubahan</button>
        </div>
    </form>
</dialog>
@endif
@endsection

@push('scripts')
<script nonce="{{ $cspNonce ?? '' }}">
(function () {
    let activeExistingAbsensi = null;

    document.addEventListener('click', (e) => {
        const btn = e.target.closest('.js-open-approve-detail');
        if (!btn) return;

        const dialog = document.getElementById('modal-approve-detail');
        const grid = document.getElementById('approve-detail-grid');
        const formApprove = document.getElementById('form-approve-izin');
        const formReject = document.getElementById('form-reject-izin');
        const lampiranWrap = document.getElementById('approve-lampiran-wrap');
        const lampiranLink = document.getElementById('approve-lampiran-link');
        if (!dialog || !grid) return;

        formApprove?.setAttribute('action', btn.getAttribute('data-approve-url') || '');
        formReject?.setAttribute('action', btn.getAttribute('data-reject-url') || '');
        document.getElementById('approve-force-replace').value = '0';
        document.getElementById('reject_reason').value = '';

        let data = {};
        try { data = JSON.parse(btn.getAttribute('data-detail-json') || '{}'); } catch {}
        activeExistingAbsensi = data.existing_absensi || null;

        if (data.lampiran_url) {
            lampiranWrap?.classList.remove('d-none');
            lampiranLink?.setAttribute('href', data.lampiran_url);
        } else {
            lampiranWrap?.classList.add('d-none');
        }

        grid.innerHTML = '';
        Object.entries(data).forEach(([k, v]) => {
            if (k === 'lampiran_url' || k === 'existing_absensi') return;
            const col = document.createElement('div');
            col.className = 'col-12 col-sm-6';
            const card = document.createElement('div');
            card.className = 'p-2 px-3 rounded-3 border bg-light h-100';
            const lbl = document.createElement('div');
            lbl.className = 'text-muted';
            lbl.style.fontSize = '0.72rem';
            lbl.style.fontWeight = '600';
            lbl.style.textTransform = 'uppercase';
            lbl.textContent = k;
            const val = document.createElement('div');
            val.className = 'fw-semibold text-dark small mt-1 text-break';
            val.textContent = v === null || v === undefined || v === '' ? '-' : String(v);
            card.append(lbl, val);
            col.appendChild(card);
            grid.appendChild(col);
        });

        dialog.showModal();
    });

    document.getElementById('form-approve-izin')?.addEventListener('submit', (e) => {
        const forceInput = document.getElementById('approve-force-replace');
        if (activeExistingAbsensi && forceInput && forceInput.value !== '1') {
            e.preventDefault();
            const txt = document.getElementById('conflict-approve-text');
            if (txt) {
                txt.textContent = `Pada tanggal izin ini user sudah tercatat absen (Status: ${activeExistingAbsensi.status}, Masuk: ${activeExistingAbsensi.jam_masuk}, Keluar: ${activeExistingAbsensi.jam_keluar}). Pilih Reject Izin untuk mempertahankan data absen, atau Setujui untuk menghapus jam absen dan menggantinya dengan keterangan izin.`;
            }
            document.getElementById('modal-conflict-approve')?.showModal();
        }
    });

    document.getElementById('btn-conflict-reject')?.addEventListener('click', () => {
        document.getElementById('modal-conflict-approve')?.close();
        document.getElementById('reject_reason').value = 'User sudah melakukan absensi pada tanggal tersebut.';
        document.getElementById('form-reject-izin')?.submit();
    });

    document.getElementById('btn-conflict-force')?.addEventListener('click', () => {
        document.getElementById('modal-conflict-approve')?.close();
        document.getElementById('approve-force-replace').value = '1';
        document.getElementById('form-approve-izin')?.submit();
    });
})();
</script>
@endpush
