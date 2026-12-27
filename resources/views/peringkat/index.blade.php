@extends('layouts.app')

@section('title', 'Peringkat Kehadiran — SMK My School')

@section('content')
<div class="mb-4">
    <h3 class="fw-bold text-dark mb-1">Peringkat Kedisiplinan Kehadiran</h3>
    <p class="text-muted small mb-0">Periode {{ $start }} s/d {{ $end }} (Tepat Waktu = 10 poin, Terlambat = 5 poin).</p>
</div>

<div class="box">
    @include('partials.table-search', ['action' => route('v1.peringkat.index'), 'placeholder' => 'Cari nama, NIS, atau kelas...'])

    <div tabindex="0" role="region" aria-label="Tabel Peringkat Kehadiran" class="table-wrapper mb-3">
        <table class="modern-table">
            <thead>
                <tr>
                    <th>Aksi</th>
                    <th>Peringkat</th>
                    <th>Nomor Induk</th>
                    <th>Nama</th>
                    <th>Kelas</th>
                    <th class="text-center">Tepat Waktu</th>
                    <th class="text-center">Terlambat</th>
                    <th class="text-center">Skor</th>
                </tr>
            </thead>
            <tbody>
                @forelse($ranked as $idx => $u)
                @php $rank = ($ranked->currentPage() - 1) * $ranked->perPage() + $idx + 1; @endphp
                <tr>
                    <td>
                        @include('partials.action-buttons', [
                            'viewTitle' => 'Detail Peringkat',
                            'viewData' => [
                                'Peringkat' => '#'.$rank,
                                'Nomor Induk' => $u->nomer_induk,
                                'Nama' => $u->nama_lengkap,
                                'Kelas' => $u->kelas ? $u->kelas->nama_kelas.' '.$u->kelas->jurusan : '-',
                                'Tepat Waktu' => $u->tepat_waktu,
                                'Terlambat' => $u->terlambat_count,
                                'Skor' => $u->skor,
                            ],
                        ])
                    </td>
                    <td class="fw-bold">#{{ $rank }}</td>
                    <td class="font-monospace small">{{ $u->nomer_induk }}</td>
                    <td class="fw-semibold">{{ $u->nama_lengkap }}</td>
                    <td>{{ $u->kelas ? $u->kelas->nama_kelas.' '.$u->kelas->jurusan : '-' }}</td>
                    <td class="text-center text-success fw-bold">{{ $u->tepat_waktu }}</td>
                    <td class="text-center text-warning fw-bold">{{ $u->terlambat_count }}</td>
                    <td class="text-center fw-bold text-primary">{{ $u->skor }}</td>
                </tr>
                @empty
                <tr><td colspan="8" class="text-center text-muted py-4">Tidak ada data peringkat.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div>{{ $ranked->links() }}</div>
</div>
@endsection
