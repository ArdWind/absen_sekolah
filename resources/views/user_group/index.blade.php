@extends('layouts.app')

@section('title', 'User Group — SMK My School')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h3 class="fw-bold text-dark mb-1">User Group</h3>
        <p class="text-muted small mb-0">Kelola kategori grup pengguna secara modular.</p>
    </div>
    @canMenu('user_group', 'create')
    <button type="button" command="show-modal" commandfor="modal-add-group" class="btn btn-primary fw-semibold">
        + Tambah Group
    </button>
    @endcanMenu
</div>

<div class="box">
    @include('partials.table-search', ['action' => route('v1.user-group.index'), 'placeholder' => 'Cari nama grup...'])

    <div tabindex="0" role="region" aria-label="Daftar User Group" class="table-wrapper mb-3">
        <table class="modern-table">
            <thead>
                <tr>
                    <th>Aksi</th>
                    <th>Tipe</th>
                    <th>Nama Grup</th>
                    <th>Jumlah User</th>
                </tr>
            </thead>
            <tbody>
                @forelse($groups as $group)
                <tr>
                    <td>
                        @include('partials.action-buttons', [
                            'canRead' => auth()->user()->hasPermission('user_group', 'read'),
                            'viewTitle' => 'Detail User Group',
                            'viewData' => [
                                'Nama Grup' => $group->user_group,
                                'Administrator' => $group->is_admin_group ? 'Ya' : 'Tidak',
                                'Perangkat Absensi' => $group->is_device_group ? 'Ya' : 'Tidak',
                                'Jumlah User' => $group->users_count,
                            ],
                            'canUpdate' => auth()->user()->hasPermission('user_group', 'update'),
                            'editModal' => 'modal-edit-group',
                            'editUrl' => route('v1.user-group.update', $group),
                            'editData' => [
                                'user_group' => $group->user_group,
                                'is_admin_group' => $group->is_admin_group,
                                'is_device_group' => $group->is_device_group,
                            ],
                            'canDelete' => auth()->user()->hasPermission('user_group', 'delete'),
                            'deleteUrl' => route('v1.user-group.destroy', $group),
                            'deleteConfirm' => 'Hapus grup ini?',
                        ])
                    </td>
                    <td>
                        @if($group->is_admin_group)
                            <span class="badge bg-primary">Administrator</span>
                        @elseif($group->is_device_group)
                            <span class="badge bg-success">Perangkat Absensi</span>
                        @else
                            <span class="badge bg-secondary">Standard User</span>
                        @endif
                    </td>
                    <td class="fw-semibold">{{ $group->user_group }}</td>
                    <td>
                        @php
                            $targetTab = ($group->is_admin_group || $group->is_device_group)
                                ? 'sistem'
                                : (in_array(strtolower($group->user_group), ['murid', 'siswa'], true) ? 'siswa' : 'karyawan');
                        @endphp
                        <a href="{{ route('v1.master-user.index', ['tab' => $targetTab, 'user_group_uid' => $group->uid]) }}"
                           class="badge bg-primary text-decoration-none px-2 py-1"
                           title="Lihat daftar user di grup ini">
                            {{ $group->users_count }} User
                        </a>
                    </td>
                </tr>
                @empty
                <tr><td colspan="4" class="text-center text-muted py-4">Tidak ada data grup.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div>{{ $groups->links() }}</div>
</div>

<dialog id="modal-add-group" closedby="any" aria-labelledby="add-group-title">
    <form method="POST" action="{{ route('v1.user-group.store') }}">
        @csrf
        <div class="dialog-header">
            <h1 id="add-group-title" class="h5 fw-bold mb-0">Tambah User Group</h1>
            <button type="button" command="close" commandfor="modal-add-group" class="btn btn-sm btn-outline-secondary" aria-label="Tutup">✕</button>
        </div>
        <div class="dialog-body">
            <div class="mb-3">
                <label for="group_name" class="form-label small fw-semibold">Nama Grup</label>
                <input id="group_name" name="user_group" type="text" class="form-control" required autofocus placeholder="Contoh: Guru, Karyawan, Murid">
            </div>
            <div class="d-flex flex-column gap-2">
                <label class="d-flex align-items-center justify-content-between p-2 border rounded bg-light small">
                    <span>Full Access (Administrator)</span>
                    <input type="checkbox" switch name="is_admin_group" value="1">
                </label>
                <label class="d-flex align-items-center justify-content-between p-2 border rounded bg-light small">
                    <span>Akun Perangkat Absensi (Device)</span>
                    <input type="checkbox" switch name="is_device_group" value="1">
                </label>
            </div>
        </div>
        <div class="dialog-footer">
            <button type="button" command="close" commandfor="modal-add-group" class="btn btn-outline-secondary">Batal</button>
            <button type="submit" class="btn btn-primary fw-semibold px-4">Simpan</button>
        </div>
    </form>
</dialog>

<dialog id="modal-edit-group" closedby="any" aria-labelledby="edit-group-title">
    <form method="POST" action="">
        @csrf @method('PUT')
        <div class="dialog-header">
            <h1 id="edit-group-title" class="h5 fw-bold mb-0">Edit User Group</h1>
            <button type="button" command="close" commandfor="modal-edit-group" class="btn btn-sm btn-outline-secondary" aria-label="Tutup">✕</button>
        </div>
        <div class="dialog-body">
            <div class="mb-3">
                <label for="edit_group_name" class="form-label small fw-semibold">Nama Grup</label>
                <input id="edit_group_name" name="user_group" type="text" class="form-control" required autofocus>
            </div>
            <div class="d-flex flex-column gap-2">
                <label class="d-flex align-items-center justify-content-between p-2 border rounded bg-light small">
                    <span>Full Access (Administrator)</span>
                    <input type="checkbox" switch name="is_admin_group" value="1">
                </label>
                <label class="d-flex align-items-center justify-content-between p-2 border rounded bg-light small">
                    <span>Akun Perangkat Absensi (Device)</span>
                    <input type="checkbox" switch name="is_device_group" value="1">
                </label>
            </div>
        </div>
        <div class="dialog-footer">
            <button type="button" command="close" commandfor="modal-edit-group" class="btn btn-outline-secondary">Batal</button>
            <button type="submit" class="btn btn-primary fw-semibold px-4">Simpan Perubahan</button>
        </div>
    </form>
</dialog>
@endsection
