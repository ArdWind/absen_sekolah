@extends('layouts.app')

@section('title', 'Audit Trail — SMK AL-MANAR')

@section('content')
<div class="mb-4">
    <h3 class="fw-bold text-dark mb-1">Audit Trail Sistem</h3>
    <p class="text-muted small mb-0">Riwayat aktivitas pengguna di dalam sistem.</p>
</div>

<div class="box">
    @include('partials.table-search', ['action' => route('audit-trail.index'), 'placeholder' => 'Cari pelaku, aksi, waktu, atau detail...'])

    <div tabindex="0" role="region" aria-label="Tabel Audit Trail" class="table-wrapper mb-3">
        <table class="modern-table">
            <thead>
                <tr>
                    <th>Aksi</th>
                    <th>Waktu</th>
                    <th>Tipe Aksi</th>
                    <th>Pelaku</th>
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
                                'Waktu' => $log->time_stamp->format('d/m/Y H:i:s'),
                                'Tipe Aksi' => $log->action,
                                'Pelaku' => $log->user_name,
                                'Detail' => $log->note,
                            ],
                        ])
                    </td>
                    <td class="font-monospace small">{{ $log->time_stamp->format('d/m/Y H:i:s') }}</td>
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
@endsection
