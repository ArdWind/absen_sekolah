@extends('layouts.app')

@section('title', 'Role Access Matrix — SMK My School')

@section('content')
<div class="mb-4">
    <h3 class="fw-bold text-dark mb-1">Role / User Group Access Matrix</h3>
    <p class="text-muted small mb-0">Atur hak akses menu dan aksi CRUD secara dinamis per User Group.</p>
</div>

<div class="box mb-4">
    <form method="GET" action="{{ route('v1.role-access.index') }}" class="row g-3 align-items-end">
        <div class="col-md-4">
            <label for="user_group_uid" class="form-label small fw-semibold">Pilih User Group</label>
            <select id="user_group_uid" name="user_group_uid" data-auto-submit="true" class="form-select">
                @foreach($groups as $group)
                    <option value="{{ $group->uid }}" @selected($selectedGroup?->uid === $group->uid)>{{ $group->user_group }}</option>
                @endforeach
            </select>
        </div>
    </form>
</div>

@if($selectedGroup)
<div class="box">
    <form method="POST" action="{{ route('v1.role-access.update') }}">
        @csrf
        <input type="hidden" name="user_group_uid" value="{{ $selectedGroup->uid }}">

        <div tabindex="0" role="region" aria-label="Matriks Hak Akses" class="table-wrapper mb-3">
            <table class="modern-table">
                <thead>
                    <tr>
                        <th>Menu</th>
                        <th class="text-center">Menu Access</th>
                        <th class="text-center">Create</th>
                        <th class="text-center">Read</th>
                        <th class="text-center">Update</th>
                        <th class="text-center">Delete</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($menus as $menu)
                        @php $acc = $accessMap->get($menu->uid); @endphp
                        <tr>
                            <td data-label="Menu" class="fw-semibold">{{ $menu->menu_name }} <span class="text-muted small font-monospace">({{ $menu->menu_code }})</span></td>
                            <td data-label="Menu Access" class="text-center"><input type="checkbox" switch name="permissions[{{ $menu->uid }}][can_access]" value="1" @checked($acc?->can_access)></td>
                            <td data-label="Create" class="text-center"><input type="checkbox" switch name="permissions[{{ $menu->uid }}][can_create]" value="1" @checked($acc?->can_create)></td>
                            <td data-label="Read" class="text-center"><input type="checkbox" switch name="permissions[{{ $menu->uid }}][can_read]" value="1" @checked($acc?->can_read)></td>
                            <td data-label="Update" class="text-center"><input type="checkbox" switch name="permissions[{{ $menu->uid }}][can_update]" value="1" @checked($acc?->can_update)></td>
                            <td data-label="Delete" class="text-center"><input type="checkbox" switch name="permissions[{{ $menu->uid }}][can_delete]" value="1" @checked($acc?->can_delete)></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="text-end">
            <button type="submit" class="btn btn-primary px-4 fw-semibold">Save Permissions</button>
        </div>
    </form>
</div>
@endif
@endsection
