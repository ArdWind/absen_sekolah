@extends('layouts.app')

@section('title', 'Rekap Presensi — SMK My School')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold text-dark mb-1">Rekap Presensi</h3>
        <p class="text-muted small mb-0">Periode {{ $start }} s/d {{ $end }}</p>
    </div>
    <a href="{{ route('v1.master-absensi.index') }}" class="btn btn-outline-secondary btn-sm fw-semibold">Kembali</a>
</div>

<div class="box">
    @include('partials.table-search', ['action' => route('v1.master-absensi.rekap'), 'placeholder' => 'Cari nama, NIS, atau kelas...'])

    <div tabindex="0" role="region" aria-label="Tabel Rekap Presensi" class="table-wrapper mb-3">
        <table class="modern-table">
            <thead>
                <tr>
                    <th>Aksi</th>
                    <th>Nomor Induk</th>
                    <th>Nama</th>
                    <th>Kelas</th>
                    <th class="text-center">Hadir</th>
                    <th class="text-center">Terlambat</th>
                    <th class="text-center">Izin</th>
                    <th class="text-center">Sakit</th>
                    <th class="text-center">Alfa</th>
                </tr>
            </thead>
            <tbody>
                @forelse($users as $u)
                    @php $c = $counts->get($u->nomer_induk); @endphp
                    <tr>
                        <td>
                            @include('partials.action-buttons', [
                                'viewTitle' => 'Detail Rekap Presensi',
                                'viewData' => [
                                    'Nomor Induk' => $u->nomer_induk,
                                    'Nama' => $u->nama_lengkap,
                                    'Kelas' => $u->kelas ? $u->kelas->nama_kelas.' '.$u->kelas->jurusan : '-',
                                    'Hadir' => $c->hadir ?? 0,
                                    'Terlambat' => $c->terlambat ?? 0,
                                    'Izin' => $c->izin ?? 0,
                                    'Sakit' => $c->sakit ?? 0,
                                    'Alfa' => $c->alfa ?? 0,
                                ],
                            ])
                        </td>
                        <td class="font-monospace small">{{ $u->nomer_induk }}</td>
                        <td class="fw-semibold">{{ $u->nama_lengkap }}</td>
                        <td>{{ $u->kelas ? $u->kelas->nama_kelas.' '.$u->kelas->jurusan : '-' }}</td>
                        <td class="text-center fw-bold text-success">{{ $c->hadir ?? 0 }}</td>
                        <td class="text-center fw-bold text-warning">{{ $c->terlambat ?? 0 }}</td>
                        <td class="text-center">{{ $c->izin ?? 0 }}</td>
                        <td class="text-center">{{ $c->sakit ?? 0 }}</td>
                        <td class="text-center text-danger fw-bold">{{ $c->alfa ?? 0 }}</td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="text-center text-muted py-4">Tidak ada data rekap.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div>{{ $users->links() }}</div>
</div>
@endsection
