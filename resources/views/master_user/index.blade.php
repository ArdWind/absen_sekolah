@extends('layouts.app')

@section('title', 'Master User — SMK My School')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h3 class="fw-bold text-dark mb-1">Master User</h3>
        <p class="text-muted small mb-0">Data siswa, guru, karyawan, dan akun perangkat absensi.</p>
    </div>
    @canMenu('master_user', 'create')
    <button type="button" command="show-modal" commandfor="modal-add-user" class="btn btn-primary fw-semibold">
        + Tambah User
    </button>
    @endcanMenu
</div>

<div class="box">
    <ul class="nav nav-tabs mb-3" role="tablist">
        @if(in_array('semua', $allowedTabs, true))
        <li class="nav-item">
            <a class="nav-link fw-semibold {{ $activeTab === 'semua' ? 'active' : '' }}"
               href="{{ route('v1.master-user.index', ['tab' => 'semua']) }}">Semua</a>
        </li>
        @endif
        @if(in_array('siswa', $allowedTabs, true))
        <li class="nav-item">
            <a class="nav-link fw-semibold {{ $activeTab === 'siswa' ? 'active' : '' }}"
               href="{{ route('v1.master-user.index', ['tab' => 'siswa']) }}">Siswa</a>
        </li>
        @endif
        @if(in_array('karyawan', $allowedTabs, true))
        <li class="nav-item">
            <a class="nav-link fw-semibold {{ $activeTab === 'karyawan' ? 'active' : '' }}"
               href="{{ route('v1.master-user.index', ['tab' => 'karyawan']) }}">Karyawan</a>
        </li>
        @endif
        @if(in_array('sistem', $allowedTabs, true))
        <li class="nav-item">
            <a class="nav-link fw-semibold {{ $activeTab === 'sistem' ? 'active' : '' }}"
               href="{{ route('v1.master-user.index', ['tab' => 'sistem']) }}">Sistem (Admin &amp; Device)</a>
        </li>
        @endif
    </ul>

    <form method="GET" action="{{ route('v1.master-user.index') }}" class="row g-2 align-items-center mb-3">
        <input type="hidden" name="tab" value="{{ $activeTab }}">

        @if($activeTab === 'siswa')
            <div class="col-md-4">
                <select name="kelas_uid" class="form-select form-select-sm" data-auto-submit="true" aria-label="Filter Kelas">
                    <option value="">Semua Kelas</option>
                    @foreach($kelasList as $k)
                        <option value="{{ $k->uid }}" @selected(request('kelas_uid') === $k->uid)>{{ $k->nama_kelas }} {{ $k->jurusan }}</option>
                    @endforeach
                </select>
            </div>
        @else
            <div class="col-md-4">
                <select name="user_group_uid" class="form-select form-select-sm" data-auto-submit="true" aria-label="Filter Grup">
                    <option value="">Semua Grup</option>
                    @foreach($groups as $g)
                        @php
                            $isSys = $g->is_admin_group || $g->is_device_group;
                            $isStu = in_array(strtolower($g->user_group), ['murid', 'siswa'], true);
                        @endphp
                        @if(($activeTab === 'sistem' && $isSys) || ($activeTab === 'karyawan' && ! $isSys && ! $isStu))
                            <option value="{{ $g->uid }}" @selected(request('user_group_uid') === $g->uid)>{{ $g->user_group }}</option>
                        @endif
                    @endforeach
                </select>
            </div>
        @endif

        <div class="col-md-8">
            <div class="input-group input-group-sm">
                <input name="q" type="search" value="{{ request('q') }}" class="form-control" placeholder="Cari NIS, nama, grup, kelas, QR ID..." aria-label="Cari data">
                @if(request()->filled('q') || request()->filled('kelas_uid') || request()->filled('user_group_uid'))
                    <a href="{{ route('v1.master-user.index', ['tab' => $activeTab]) }}" class="btn btn-input-icon d-flex align-items-center" aria-label="Reset filter" title="Reset filter">
                        <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </a>
                @endif
                <button type="submit" class="btn btn-input-icon d-flex align-items-center" aria-label="Cari" title="Cari">
                    <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m1.85-5.15a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                </button>
            </div>
        </div>
    </form>

    <div tabindex="0" role="region" aria-label="Tabel Master User" class="table-wrapper mb-3">
        <table class="modern-table">
            <thead>
                <tr>
                    <th>Aksi</th>
                    <th>Status Wajah</th>
                    <th>Nomor Induk</th>
                    <th>Nama Lengkap</th>
                    <th>Grup / Kelas</th>
                    <th>QR ID</th>
                    <th>ID Card</th>
                </tr>
            </thead>
            <tbody>
                @forelse($users as $u)
                <tr>
                    <td>
                        @include('partials.action-buttons', [
                            'canRead' => auth()->user()->hasPermission('master_user', 'read'),
                            'viewTitle' => 'Detail User',
                            'viewData' => [
                                'Nomor Induk' => $u->nomer_induk,
                                'Nama Lengkap' => $u->nama_lengkap,
                                'User Group' => $u->userGroup?->user_group ?? '-',
                                'Kelas' => $u->kelas ? $u->kelas->nama_kelas.' '.$u->kelas->jurusan : '-',
                                'Status Wajah' => $u->id_face ? 'Terdaftar' : 'Belum',
                                'QR ID' => $u->id_qr,
                                'Status ID Card' => $u->id_emoney ? 'Terdaftar' : 'Belum',
                                'Email' => $u->notif_mail ?? '-',
                                'WhatsApp' => $u->notif_wa ?? '-',
                            ],
                            'canUpdate' => auth()->user()->hasPermission('master_user', 'update'),
                            'editModal' => 'modal-edit-user',
                            'editUrl' => route('v1.master-user.update', $u),
                            'editData' => [
                                'nomer_induk' => $u->nomer_induk,
                                'nama_lengkap' => $u->nama_lengkap,
                                'user_group_uid' => $u->user_group_uid,
                                'kelas_uid' => $u->kelas_uid ?? '',
                                'jenis_kelamin' => $u->jenis_kelamin ?? '',
                                'id_emoney' => $u->id_emoney ?? '',
                                'notif_mail' => $u->notif_mail ?? '',
                                'notif_wa' => $u->notif_wa ?? '',
                            ],
                            'canDelete' => auth()->user()->hasPermission('master_user', 'delete'),
                            'deleteUrl' => route('v1.master-user.destroy', $u),
                            'deleteConfirm' => 'Hapus user ini?',
                        ])
                    </td>
                    <td>
                        @if($u->id_face)
                            <span class="badge bg-success">Terdaftar</span>
                        @else
                            <span class="badge bg-light text-dark border">Belum</span>
                        @endif
                    </td>
                    <td class="font-monospace small">{{ $u->nomer_induk }}</td>
                    <td class="fw-semibold">{{ $u->nama_lengkap }}</td>
                    <td>
                        <span class="badge bg-secondary">{{ $u->userGroup?->user_group }}</span>
                        @if($u->kelas)
                            <span class="text-muted small ms-1">{{ $u->kelas->nama_kelas }} {{ $u->kelas->jurusan }}</span>
                        @endif
                    </td>
                    <td class="font-monospace small">
                        <button type="button"
                                class="btn btn-sm btn-outline-dark font-monospace py-0 px-2 js-open-qr-card"
                                data-qr-url="{{ route('v1.master-user.qr-card', $u) }}"
                                title="Lihat &amp; Simpan ID Card QR">
                            {{ $u->id_qr }}
                        </button>
                    </td>
                    <td>
                        @if($u->id_emoney)
                            <span class="badge bg-success">Terdaftar</span>
                        @else
                            <span class="badge bg-light text-dark border">Belum</span>
                        @endif
                    </td>
                </tr>
                @empty
                <tr><td colspan="7" class="text-center text-muted py-4">Tidak ada data user.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div>{{ $users->links() }}</div>
</div>

<dialog id="modal-add-user" aria-labelledby="add-user-title">
    <form method="POST" action="{{ route('v1.master-user.store') }}">
        @csrf
        <div class="dialog-header">
            <h1 id="add-user-title" class="h5 fw-bold mb-0">Tambah User Baru</h1>
            <button type="button" command="close" commandfor="modal-add-user" class="btn btn-sm btn-outline-secondary" aria-label="Tutup">✕</button>
        </div>
        <div class="dialog-body">
            <div class="row g-3">
                <div class="col-md-6">
                    <label for="nomer_induk" class="form-label small fw-semibold">Nomor Induk (NIS/NIP)</label>
                    <input id="nomer_induk" name="nomer_induk" type="text" class="form-control" required autofocus>
                </div>
                <div class="col-md-6">
                    <label for="nama_lengkap" class="form-label small fw-semibold">Nama Lengkap</label>
                    <input id="nama_lengkap" name="nama_lengkap" type="text" class="form-control" required>
                </div>
                <div class="col-md-6">
                    <label for="user_group_uid" class="form-label small fw-semibold">User Group</label>
                    <select id="user_group_uid" name="user_group_uid" class="form-select" required>
                        @foreach($groups as $g)
                            <option value="{{ $g->uid }}">{{ $g->user_group }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6">
                    <label for="kelas_uid" class="form-label small fw-semibold">Kelas</label>
                    <select id="kelas_uid" name="kelas_uid" class="form-select">
                        <option value="">- Tidak ada -</option>
                        @foreach($kelasList as $k)
                            <option value="{{ $k->uid }}">{{ $k->nama_kelas }} {{ $k->jurusan }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6">
                    <label for="jenis_kelamin" class="form-label small fw-semibold">Jenis Kelamin</label>
                    <select id="jenis_kelamin" name="jenis_kelamin" class="form-select">
                        <option value="">- Pilih -</option>
                        <option value="L">Laki-laki</option>
                        <option value="P">Perempuan</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <label for="password" class="form-label small fw-semibold">Password</label>
                    <input id="password" name="password" type="password" class="form-control" required>
                </div>
                <div class="col-md-6">
                    <label for="notif_mail" class="form-label small fw-semibold">Email Notifikasi</label>
                    <input id="notif_mail" name="notif_mail" type="email" class="form-control" placeholder="nama@sekolah.sch.id">
                </div>
                <div class="col-md-6">
                    <label for="notif_wa" class="form-label small fw-semibold">No. WhatsApp</label>
                    <input id="notif_wa" name="notif_wa" type="text" class="form-control" placeholder="628123456789">
                </div>
                <div class="col-12">
                    <label for="id_emoney" class="form-label small fw-semibold">ID Card (Opsional)</label>
                    <input id="id_emoney" name="id_emoney" type="password" autocomplete="off" class="form-control font-monospace" placeholder="Tap/scan kartu jika ingin mendaftarkan">
                </div>
            </div>
        </div>
        <div class="dialog-footer">
            <button type="button" command="close" commandfor="modal-add-user" class="btn btn-outline-secondary">Batal</button>
            <button type="submit" class="btn btn-primary fw-semibold px-4">Simpan</button>
        </div>
    </form>
</dialog>

<dialog id="modal-edit-user" aria-labelledby="edit-user-title">
    <form method="POST" action="">
        @csrf @method('PUT')
        <div class="dialog-header">
            <h1 id="edit-user-title" class="h5 fw-bold mb-0">Edit User</h1>
            <button type="button" command="close" commandfor="modal-edit-user" class="btn btn-sm btn-outline-secondary" aria-label="Tutup">✕</button>
        </div>
        <div class="dialog-body">
            <div class="row g-3">
                <div class="col-md-6">
                    <label for="edit_nomer_induk" class="form-label small fw-semibold">Nomor Induk (NIS/NIP)</label>
                    <input id="edit_nomer_induk" name="nomer_induk" type="text" class="form-control" required autofocus>
                </div>
                <div class="col-md-6">
                    <label for="edit_nama_lengkap" class="form-label small fw-semibold">Nama Lengkap</label>
                    <input id="edit_nama_lengkap" name="nama_lengkap" type="text" class="form-control" required>
                </div>
                <div class="col-md-6">
                    <label for="edit_user_group_uid" class="form-label small fw-semibold">User Group</label>
                    <select id="edit_user_group_uid" name="user_group_uid" class="form-select" required>
                        @foreach($groups as $g)
                            <option value="{{ $g->uid }}">{{ $g->user_group }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6">
                    <label for="edit_kelas_uid" class="form-label small fw-semibold">Kelas</label>
                    <select id="edit_kelas_uid" name="kelas_uid" class="form-select">
                        <option value="">- Tidak ada -</option>
                        @foreach($kelasList as $k)
                            <option value="{{ $k->uid }}">{{ $k->nama_kelas }} {{ $k->jurusan }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6">
                    <label for="edit_jenis_kelamin" class="form-label small fw-semibold">Jenis Kelamin</label>
                    <select id="edit_jenis_kelamin" name="jenis_kelamin" class="form-select">
                        <option value="">- Pilih -</option>
                        <option value="L">Laki-laki</option>
                        <option value="P">Perempuan</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <label for="edit_password" class="form-label small fw-semibold">Password Baru (Opsional)</label>
                    <input id="edit_password" name="password" type="password" class="form-control" placeholder="Kosongkan jika tidak diubah">
                </div>
                <div class="col-md-6">
                    <label for="edit_notif_mail" class="form-label small fw-semibold">Email Notifikasi</label>
                    <input id="edit_notif_mail" name="notif_mail" type="email" class="form-control" placeholder="nama@sekolah.sch.id">
                </div>
                <div class="col-md-6">
                    <label for="edit_notif_wa" class="form-label small fw-semibold">No. WhatsApp</label>
                    <input id="edit_notif_wa" name="notif_wa" type="text" class="form-control" placeholder="628123456789">
                </div>
                <div class="col-12">
                    <label for="edit_id_emoney" class="form-label small fw-semibold">ID Card (Opsional)</label>
                    <input id="edit_id_emoney" name="id_emoney" type="password" autocomplete="off" class="form-control font-monospace" placeholder="Kosongkan untuk menghapus / tap kartu baru">
                </div>
            </div>
        </div>
        <div class="dialog-footer">
            <button type="button" command="close" commandfor="modal-edit-user" class="btn btn-outline-secondary">Batal</button>
            <button type="submit" class="btn btn-primary fw-semibold px-4">Simpan Perubahan</button>
        </div>
    </form>
</dialog>

<dialog id="modal-qr-card" closedby="any" aria-labelledby="qr-card-modal-title" style="max-width: 400px;">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1 id="qr-card-modal-title" class="h6 fw-bold mb-0">Kartu Identitas QR</h1>
        <button type="button" command="close" commandfor="modal-qr-card" class="btn btn-sm btn-outline-secondary" autofocus aria-label="Tutup">✕</button>
    </div>

    <div class="d-flex justify-content-center mb-3">
        <div id="vertical-id-card" class="position-relative overflow-hidden shadow"
             style="width:275px;height:425px;aspect-ratio:55/85;border-radius:16px;background:#ffffff;display:flex;flex-direction:column;justify-content:space-between;border:1px solid #cbd5e1;">
            <!-- Top Curved Header -->
            <div class="px-3 pt-3 pb-4 text-white position-relative" style="background:#1d2940;border-bottom-left-radius:50% 18px;border-bottom-right-radius:50% 18px;">
                <div class="d-flex justify-content-between align-items-center">
                    <div class="d-flex align-items-center gap-2">
                        <img id="card-logo-img" src="{{ asset('assets/logo.png') }}" alt="Logo" style="width:34px;height:34px;object-fit:contain;">
                        <div>
                            <div class="fw-bold" style="font-size:11px;line-height:1.2;">SMK My School</div>
                            <div style="font-size:8px;letter-spacing:0.8px;color:#cbd5e1;">ISLAMIC SCHOOL</div>
                        </div>
                    </div>
                    <span id="card-group-badge" class="badge bg-primary" style="font-size:9px;">-</span>
                </div>
            </div>

            <!-- White Body & QR -->
            <div class="px-3 py-2 d-flex flex-column align-items-center justify-content-center flex-grow-1 bg-white text-dark">
                <div class="bg-white rounded-3 p-2 border shadow-sm mb-2 d-flex align-items-center justify-content-center" style="width:168px;height:168px;">
                    <div id="card-qr-svg" style="width:150px;height:150px;"></div>
                </div>
                <div id="card-user-name" class="fw-bold text-center text-uppercase px-1" style="font-size:14px;line-height:1.2;color:#1d2940;">-</div>
                <div id="card-user-nis" class="font-monospace mt-1" style="font-size:11px;color:#0d6efd;font-weight:600;">-</div>
                <div id="card-user-kelas" class="mt-1" style="font-size:10px;color:#64748b;"></div>
                <div id="card-user-qr-text" class="font-monospace mt-1 px-2 py-0 rounded border" style="font-size:9px;background:#f8fafc;color:#475569;">-</div>
            </div>

            <!-- Bottom Bar -->
            <div class="py-2 text-center fw-semibold text-white" style="background:#1d2940;font-size:9px;letter-spacing:1.2px;">
                KARTU PRESENSI DIGITAL
            </div>
        </div>
    </div>

    <div class="d-flex justify-content-center gap-2">
        <button id="btn-save-id-card" type="button" class="btn btn-primary btn-sm fw-semibold px-3">Simpan ID Card (PNG)</button>
        <button type="button" command="close" commandfor="modal-qr-card" class="btn btn-outline-secondary btn-sm px-3">Tutup</button>
    </div>
</dialog>
@endsection

@push('scripts')
<script nonce="{{ $cspNonce ?? '' }}">
(function () {
    let currentCard = null;
    let currentSvg = '';

    document.addEventListener('click', async (e) => {
        const btn = e.target.closest('.js-open-qr-card');
        if (!btn) return;
        const url = btn.getAttribute('data-qr-url');
        if (!url) return;

        const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
        if (!res.ok) {
            window.showModernToast?.('Gagal memuat ID Card QR.', 'error');
            return;
        }
        const data = await res.json();
        currentCard = data.user;
        currentSvg = data.qr_svg;

        document.getElementById('card-group-badge').textContent = currentCard.group;
        document.getElementById('card-qr-svg').innerHTML = currentSvg;
        document.getElementById('card-user-name').textContent = currentCard.nama_lengkap;
        document.getElementById('card-user-nis').textContent = currentCard.nomer_induk;
        document.getElementById('card-user-kelas').textContent = currentCard.kelas || '';
        document.getElementById('card-user-qr-text').textContent = currentCard.id_qr;

        document.getElementById('modal-qr-card').showModal();
    });

    function roundRect(ctx, x, y, w, h, r) {
        ctx.beginPath();
        ctx.moveTo(x + r, y);
        ctx.arcTo(x + w, y, x + w, y + h, r);
        ctx.arcTo(x + w, y + h, x, y + h, r);
        ctx.arcTo(x, y + h, x, y, r);
        ctx.arcTo(x, y, x + w, y, r);
        ctx.closePath();
    }

    document.getElementById('btn-save-id-card')?.addEventListener('click', async () => {
        if (!currentCard || !currentSvg) return;

        // Exact 55 x 85 mm CR80 vertical ratio (650 x 1004 px @ ~300 DPI)
        const W = 650;
        const H = 1004;
        const canvas = document.createElement('canvas');
        canvas.width = W;
        canvas.height = H;
        const ctx = canvas.getContext('2d');

        // Card white base
        roundRect(ctx, 0, 0, W, H, 36);
        ctx.clip();
        ctx.fillStyle = '#ffffff';
        ctx.fillRect(0, 0, W, H);

        // Curved navy top header
        ctx.fillStyle = '#1d2940';
        ctx.beginPath();
        ctx.moveTo(0, 0);
        ctx.lineTo(W, 0);
        ctx.lineTo(W, 150);
        ctx.quadraticCurveTo(W / 2, 195, 0, 150);
        ctx.closePath();
        ctx.fill();

        // Draw logo
        const logoImg = document.getElementById('card-logo-img');
        if (logoImg && logoImg.complete) {
            ctx.drawImage(logoImg, 36, 32, 80, 80);
        }

        // School title
        ctx.fillStyle = '#ffffff';
        ctx.font = 'bold 26px "Segoe UI", Arial, sans-serif';
        ctx.textAlign = 'left';
        ctx.fillText('SMK My School', 130, 66);
        ctx.fillStyle = '#cbd5e1';
        ctx.font = '18px "Segoe UI", Arial, sans-serif';
        ctx.fillText('ISLAMIC SCHOOL', 130, 96);

        // Group badge
        const badgeText = currentCard.group || '-';
        ctx.font = 'bold 20px "Segoe UI", Arial, sans-serif';
        const badgeW = Math.max(100, ctx.measureText(badgeText).width + 36);
        ctx.fillStyle = '#0d6efd';
        roundRect(ctx, W - badgeW - 32, 50, badgeW, 42, 10);
        ctx.fill();
        ctx.fillStyle = '#ffffff';
        ctx.textAlign = 'center';
        ctx.fillText(badgeText, W - badgeW / 2 - 32, 78);

        // White QR box with subtle border
        ctx.fillStyle = '#ffffff';
        ctx.strokeStyle = '#cbd5e1';
        ctx.lineWidth = 3;
        roundRect(ctx, 125, 220, 400, 400, 24);
        ctx.fill();
        ctx.stroke();

        // Render QR SVG onto canvas (force explicit square width/height so SVG doesn't squish)
        const sizedSvg = currentSvg.includes('width=')
            ? currentSvg
            : currentSvg.replace('<svg ', '<svg width="360" height="360" ');
        const svgBlob = new Blob([sizedSvg], { type: 'image/svg+xml;charset=utf-8' });
        const svgUrl = URL.createObjectURL(svgBlob);
        await new Promise((resolve) => {
            const qrImg = new Image();
            qrImg.onload = () => {
                ctx.drawImage(qrImg, 145, 240, 360, 360);
                URL.revokeObjectURL(svgUrl);
                resolve();
            };
            qrImg.onerror = () => { URL.revokeObjectURL(svgUrl); resolve(); };
            qrImg.src = svgUrl;
        });

        // User name (uppercase, wrapped if long)
        ctx.fillStyle = '#1d2940';
        ctx.font = 'bold 32px "Segoe UI", Arial, sans-serif';
        ctx.textAlign = 'center';
        const words = String(currentCard.nama_lengkap || '').toUpperCase().split(' ');
        let line = '';
        let y = 678;
        for (const word of words) {
            const test = line ? line + ' ' + word : word;
            if (ctx.measureText(test).width > 560 && line) {
                ctx.fillText(line, W / 2, y);
                line = word;
                y += 40;
            } else {
                line = test;
            }
        }
        if (line) ctx.fillText(line, W / 2, y);

        // NIS & Kelas & QR code text
        ctx.fillStyle = '#0d6efd';
        ctx.font = 'bold 26px monospace';
        ctx.fillText(currentCard.nomer_induk || '', W / 2, y + 46);

        if (currentCard.kelas) {
            ctx.fillStyle = '#64748b';
            ctx.font = '24px "Segoe UI", Arial, sans-serif';
            ctx.fillText(currentCard.kelas, W / 2, y + 84);
        }

        ctx.fillStyle = '#f8fafc';
        ctx.strokeStyle = '#cbd5e1';
        ctx.lineWidth = 2;
        roundRect(ctx, 185, y + 106, 280, 42, 10);
        ctx.fill();
        ctx.stroke();
        ctx.fillStyle = '#475569';
        ctx.font = '20px monospace';
        ctx.fillText(currentCard.id_qr || '', W / 2, y + 134);

        // Bottom navy bar
        ctx.fillStyle = '#1d2940';
        ctx.fillRect(0, H - 64, W, 64);
        ctx.fillStyle = '#ffffff';
        ctx.font = 'bold 20px "Segoe UI", Arial, sans-serif';
        ctx.fillText('KARTU PRESENSI DIGITAL', W / 2, H - 24);

        const link = document.createElement('a');
        link.download = 'id-card-' + (currentCard.nomer_induk || 'user') + '-55x85mm.png';
        link.href = canvas.toDataURL('image/png');
        link.click();
    });
})();
</script>
@endpush
