@extends('layouts.app')

@section('title', 'Generate ID QR Card — SMK My School')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4 no-print">
    <div>
        <h3 class="fw-bold text-dark mb-1">Generate ID QR Card</h3>
        <p class="text-muted small mb-0">Pratinjau, simpan gambar PNG, atau cetak kartu identitas ukuran CR80.</p>
    </div>
    <div class="d-flex gap-2">
        <button id="btn-download-card" type="button" class="btn btn-primary fw-semibold">Simpan PNG</button>
        <button id="btn-print-card" type="button" class="btn btn-dark fw-semibold">Print CR80</button>
    </div>
</div>

@if($users->count() > 1)
<div class="box mb-4 no-print" style="max-width: 440px;">
    <form method="GET" action="{{ route('v1.qr-card.index') }}">
        <label for="user_uid" class="form-label small fw-semibold">Pilih Pengguna</label>
        <select id="user_uid" name="user_uid" data-auto-submit="true" class="form-select">
            @foreach($users as $u)
                <option value="{{ $u->uid }}" @selected($selectedUser->uid === $u->uid)>{{ $u->nomer_induk }} — {{ $u->nama_lengkap }}</option>
            @endforeach
        </select>
    </form>
</div>
@endif

<div id="id-card-preview" class="text-white rounded-4 p-4 shadow-lg" style="width:340px;background:linear-gradient(135deg,#1d2940,#2b3a55);border:1px solid #334155;">
    <div class="d-flex justify-content-between align-items-center border-bottom border-secondary pb-3 mb-3">
        <div class="d-flex align-items-center gap-2">
            <img src="{{ asset('assets/logo.png') }}" alt="Logo" style="width:36px;">
            <div>
                <div class="small text-info text-uppercase" style="font-size:10px;letter-spacing:1px;">Kartu Identitas</div>
                <div class="fw-bold small">SMK My School</div>
            </div>
        </div>
        <span class="badge bg-primary">{{ $selectedUser->userGroup?->user_group }}</span>
    </div>

    <div class="bg-white rounded-3 p-3 d-flex justify-content-center mb-3">
        <div id="qr-svg-box" style="width:170px;height:170px;">{!! $qrSvg !!}</div>
    </div>

    <div class="text-center">
        <div class="fs-5 fw-bold">{{ $selectedUser->nama_lengkap }}</div>
        <div class="font-monospace small text-info">{{ $selectedUser->nomer_induk }}</div>
        @if($selectedUser->kelas)
            <div class="small text-light opacity-75">Kelas {{ $selectedUser->kelas->nama_kelas }} {{ $selectedUser->kelas->jurusan }}</div>
        @endif
    </div>
</div>
@endsection

@push('scripts')
<script nonce="{{ $cspNonce ?? '' }}">
document.getElementById('btn-print-card')?.addEventListener('click', () => window.print());
document.getElementById('btn-download-card')?.addEventListener('click', () => {
    const svg = document.querySelector('#qr-svg-box svg');
    if (!svg) return;
    const svgData = new XMLSerializer().serializeToString(svg);
    const img = new Image();
    img.onload = function () {
        const canvas = document.createElement('canvas');
        canvas.width = 400;
        canvas.height = 460;
        const ctx = canvas.getContext('2d');
        ctx.fillStyle = '#1d2940';
        ctx.fillRect(0, 0, canvas.width, canvas.height);
        ctx.fillStyle = '#ffffff';
        ctx.fillRect(60, 50, 280, 280);
        ctx.drawImage(img, 75, 65, 250, 250);
        ctx.fillStyle = '#ffffff';
        ctx.font = 'bold 18px sans-serif';
        ctx.textAlign = 'center';
        ctx.fillText(@json($selectedUser->nama_lengkap), 200, 375);
        ctx.fillStyle = '#93c5fd';
        ctx.font = '14px monospace';
        ctx.fillText(@json($selectedUser->nomer_induk), 200, 405);
        const link = document.createElement('a');
        link.download = 'qr-card-{{ $selectedUser->nomer_induk }}.png';
        link.href = canvas.toDataURL('image/png');
        link.click();
    };
    img.src = 'data:image/svg+xml;base64,' + btoa(unescape(encodeURIComponent(svgData)));
});
</script>
@endpush
