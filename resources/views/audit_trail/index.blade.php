@extends('layouts.app')

@section('title', 'Audit Trail — SMK My School')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h3 class="fw-bold text-dark mb-1">Audit Trail Sistem</h3>
        <p class="text-muted small mb-0">Riwayat aktivitas PIC di dalam sistem.</p>
    </div>
    @if(auth()->user()->hasPermission('audit_trail', 'read'))
        <button type="button" id="btn-open-export-pdf" command="show-modal" commandfor="dialog-export-audit-pdf" class="btn btn-danger fw-semibold px-3">
            Export PDF
        </button>
    @endif
</div>

<div class="box">
    @include('partials.table-search', ['action' => route('v1.audit-trail.index'), 'placeholder' => 'Cari PIC, aksi, waktu, atau detail...'])

    <div tabindex="0" role="region" aria-label="Tabel Audit Trail" class="table-wrapper mb-3">
        <table class="modern-table">
            <thead>
                <tr>
                    <th>Aksi</th>
                    <th>Waktu</th>
                    <th>Tipe Aksi</th>
                    <th>PIC</th>
                    <th>Detail Catatan</th>
                </tr>
            </thead>
            <tbody>
                @forelse($logs as $log)
                <tr>
                    <td>
                        @include('partials.action-buttons', [
                            'canRead' => auth()->user()->hasPermission('audit_trail', 'read'),
                            'viewTitle' => 'Detail Audit Trail',
                            'viewData' => [
                                'Waktu' => $log->time_stamp->translatedFormat('d M Y H:i'),
                                'Tipe Aksi' => $log->action,
                                'PIC' => $log->user_name,
                                'Detail' => $log->note,
                            ],
                        ])
                    </td>
                    <td class="font-monospace small">{{ $log->time_stamp->translatedFormat('d M Y H:i') }}</td>
                    <td><span class="badge bg-secondary">{{ $log->action }}</span></td>
                    <td class="fw-semibold">{{ $log->user_name }}</td>
                    <td>{{ $log->note }}</td>
                </tr>
                @empty
                <tr><td colspan="5" class="text-center text-muted py-4">Belum ada log aktivitas.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div>{{ $logs->links() }}</div>
</div>

@if(auth()->user()->hasPermission('audit_trail', 'read'))
<dialog id="dialog-export-audit-pdf" aria-labelledby="export-audit-title">
    <div class="dialog-header">
        <h1 id="export-audit-title" class="h6 fw-bold text-dark mb-0">Export Laporan Audit Trail (PDF)</h1>
        <button type="button" command="close" commandfor="dialog-export-audit-pdf" class="btn-close" aria-label="Tutup"></button>
    </div>
    <form method="GET" action="{{ route('v1.audit-trail.export-pdf') }}" target="_blank" id="form-export-audit-pdf">
        <div class="dialog-body">
            <p class="small text-muted mb-3">Pilih rentang tanggal untuk mencetak laporan resmi audit trail.</p>
            <div class="row g-3">
                <div class="col-md-6">
                    <label for="export-start-date" class="form-label small fw-semibold">Tanggal Mulai</label>
                    <input id="export-start-date" type="date" name="start_date" class="form-control" value="{{ now()->subDays(7)->toDateString() }}" required autofocus>
                </div>
                <div class="col-md-6">
                    <label for="export-end-date" class="form-label small fw-semibold">Tanggal Selesai</label>
                    <input id="export-end-date" type="date" name="end_date" class="form-control" value="{{ now()->toDateString() }}" required>
                </div>
                <div class="col-12">
                    <label for="export-action-filter" class="form-label small fw-semibold">Filter Tipe Aksi (Opsional)</label>
                    <select id="export-action-filter" name="action" class="form-select">
                        <option value="">Semua Tipe Aksi</option>
                        @foreach($actions as $act)
                            <option value="{{ $act }}">{{ $act }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>
        <div class="dialog-footer">
            <button type="button" command="close" commandfor="dialog-export-audit-pdf" class="btn btn-outline-secondary">Batal</button>
            <button type="submit" class="btn btn-danger fw-semibold">Generate Laporan PDF</button>
        </div>
    </form>
</dialog>

<script nonce="{{ $cspNonce ?? '' }}">
    if (!('commandForElement' in HTMLButtonElement.prototype)) {
        document.getElementById('btn-open-export-pdf')?.addEventListener('click', () => {
            document.getElementById('dialog-export-audit-pdf')?.showModal();
        });
        document.querySelectorAll('[command="close"][commandfor="dialog-export-audit-pdf"]').forEach(btn => {
            btn.addEventListener('click', () => document.getElementById('dialog-export-audit-pdf')?.close());
        });
    }
    document.getElementById('form-export-audit-pdf')?.addEventListener('submit', () => {
        setTimeout(() => document.getElementById('dialog-export-audit-pdf')?.close(), 150);
    });
</script>
@endif
@endsection
