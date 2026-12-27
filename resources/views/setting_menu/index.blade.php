@extends('layouts.app')

@section('title', 'Setting Menu — SMK My School')

@push('styles')
<style>
    .icon-picker-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(76px, 1fr));
        gap: 8px;
        max-height: 210px;
        overflow-y: auto;
        padding: 10px;
        border: 1px solid #dee2e6;
        border-radius: 10px;
        background: #f8fafc;
    }
    .icon-tile {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 4px;
        padding: 8px 4px;
        border: 1px solid #dee2e6;
        border-radius: 8px;
        background: #ffffff;
        color: #334155;
        cursor: pointer;
        transition: all 0.15s ease;
    }
    .icon-tile:hover {
        border-color: #0d6efd;
        color: #0d6efd;
        background: #eff6ff;
    }
    .icon-tile.active {
        border-color: #0d6efd;
        background: #0d6efd;
        color: #ffffff;
    }
    .icon-tile i {
        font-size: 1.25rem;
        line-height: 1;
    }
    .icon-tile span {
        font-size: 0.68rem;
        line-height: 1.1;
        text-align: center;
    }
    .route-search-wrap {
        position: relative;
    }
    .route-search-dropdown {
        position: absolute;
        top: 100%;
        left: 0;
        right: 0;
        z-index: 20;
        max-height: 210px;
        overflow-y: auto;
        background: #ffffff;
        border: 1px solid #cbd5e1;
        border-radius: 10px;
        box-shadow: 0 12px 24px rgba(15, 23, 42, 0.14);
        margin-top: 4px;
    }
    .route-search-item {
        display: block;
        width: 100%;
        text-align: left;
        border: 0;
        background: transparent;
        padding: 8px 12px;
        font-size: 0.85rem;
        color: #1e293b;
        cursor: pointer;
    }
    .route-search-item:hover,
    .route-search-item.active {
        background: #eff6ff;
        color: #0d6efd;
    }
</style>
@endpush

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h3 class="fw-bold text-dark mb-1">Setting Menu</h3>
        <p class="text-muted small mb-0">Atur urutan, grup, halaman tujuan, dan icon submenu navigasi.</p>
    </div>
    @canMenu('setting_menu', 'create')
        <button type="button" id="btn-add-menu" command="show-modal" commandfor="dialog-create-menu" class="btn btn-primary fw-semibold px-3">
            + Tambah Menu
        </button>
    @endcanMenu
</div>

<div class="box">
    @include('partials.table-search', ['action' => route('v1.setting-menu.index'), 'placeholder' => 'Cari nama menu, grup, atau halaman tujuan...'])

    <div tabindex="0" role="region" aria-label="Tabel Setting Menu" class="table-wrapper mb-3">
        <table class="modern-table">
            <thead>
                <tr>
                    <th>Aksi</th>
                    <th>Urutan</th>
                    <th>Grup</th>
                    <th>Nama Menu</th>
                    <th>Icon</th>
                    <th>Halaman Tujuan</th>
                </tr>
            </thead>
            <tbody>
                @forelse($menus as $menu)
                <tr>
                    <td>
                        <div class="d-inline-flex gap-1 align-items-center">
                            @canMenu('setting_menu', 'update')
                                <button type="button"
                                        class="btn btn-sm btn-outline-primary btn-edit-menu"
                                        title="Edit Menu"
                                        aria-label="Edit Menu"
                                        data-uid="{{ $menu->uid }}"
                                        data-name="{{ $menu->menu_name }}"
                                        data-group="{{ $menu->menu_group ?? '' }}"
                                        data-target-type="{{ $menu->custom_url ? 'url' : 'route' }}"
                                        data-route="{{ $menu->route_name ?? '' }}"
                                        data-url="{{ $menu->custom_url ?? '' }}"
                                        data-icon="{{ $menu->icon ?? '' }}"
                                        data-order="{{ $menu->menu_order }}">
                                    <i class="bi bi-pencil" aria-hidden="true"></i>
                                </button>
                            @endcanMenu
                            @canMenu('setting_menu', 'delete')
                                @if(! in_array($menu->menu_code, ['dashboard', 'setting_menu', 'auth_config', 'user_group', 'audit_trail'], true))
                                    <form method="POST" action="{{ route('v1.setting-menu.destroy', $menu->uid) }}" class="d-inline" data-confirm="Apakah Anda yakin ingin menghapus menu {{ $menu->menu_name }}?">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus Menu" aria-label="Hapus Menu">
                                            <i class="bi bi-trash" aria-hidden="true"></i>
                                        </button>
                                    </form>
                                @endif
                            @endcanMenu
                        </div>
                    </td>
                    <td>
                        <div class="d-inline-flex align-items-center gap-1">
                            <span class="badge bg-dark font-monospace">{{ $menu->menu_order }}</span>
                            @canMenu('setting_menu', 'update')
                                <form method="POST" action="{{ route('v1.setting-menu.reorder', $menu->uid) }}" class="d-inline">
                                    @csrf
                                    <input type="hidden" name="direction" value="up">
                                    <button type="submit" class="btn btn-sm btn-outline-secondary py-0 px-1" title="Naikkan Urutan" aria-label="Naikkan Urutan">&#9650;</button>
                                </form>
                                <form method="POST" action="{{ route('v1.setting-menu.reorder', $menu->uid) }}" class="d-inline">
                                    @csrf
                                    <input type="hidden" name="direction" value="down">
                                    <button type="submit" class="btn btn-sm btn-outline-secondary py-0 px-1" title="Turunkan Urutan" aria-label="Turunkan Urutan">&#9660;</button>
                                </form>
                            @endcanMenu
                        </div>
                    </td>
                    <td>
                        <span class="badge {{ $menu->menu_group ? 'bg-info text-dark' : 'bg-secondary' }}">
                            {{ $groups[$menu->menu_group ?? ''] ?? ucwords(str_replace('_', ' ', $menu->menu_group)) }}
                        </span>
                    </td>
                    <td class="fw-semibold">{{ $menu->menu_name }}</td>
                    <td>
                        @if($menu->menu_group && $menu->icon)
                            <span class="d-inline-flex align-items-center gap-2">
                                <i class="bi {{ $menu->icon }} fs-5 text-primary" aria-hidden="true"></i>
                                <span class="small text-muted">{{ $icons[$menu->icon] ?? '' }}</span>
                            </span>
                        @elseif(! $menu->menu_group)
                            <span class="text-muted small">-</span>
                        @else
                            <span class="text-muted small">Tanpa Icon</span>
                        @endif
                    </td>
                    <td class="small text-muted">
                        @if($menu->custom_url)
                            <span class="badge bg-light text-dark border me-1">Link</span>{{ $menu->custom_url }}
                        @else
                            {{ $routes[$menu->route_name ?? ''] ?? ($menu->route_name ?? '-') }}
                        @endif
                    </td>
                </tr>
                @empty
                <tr><td colspan="6" class="text-center text-muted py-4">Belum ada data menu.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div>{{ $menus->links() }}</div>
</div>

<!-- Create Menu Dialog -->
<dialog id="dialog-create-menu" aria-labelledby="create-menu-title">
    <div class="dialog-header">
        <h1 id="create-menu-title" class="h6 fw-bold text-dark mb-0">Tambah Menu Baru</h1>
        <button type="button" command="close" commandfor="dialog-create-menu" class="btn-close" aria-label="Tutup"></button>
    </div>
    <form method="POST" action="{{ route('v1.setting-menu.store') }}">
        @csrf
        <div class="dialog-body">
            <div class="row g-3">
                <div class="col-md-8">
                    <label for="create-menu-name" class="form-label small fw-semibold">Nama Menu</label>
                    <input id="create-menu-name" type="text" name="menu_name" class="form-control" required autofocus>
                </div>
                <div class="col-md-4">
                    <label for="create-menu-order" class="form-label small fw-semibold">Urutan</label>
                    <input id="create-menu-order" type="number" name="menu_order" class="form-control" value="12" min="0" max="999" required>
                </div>
                <div class="col-md-6">
                    <label for="create-menu-group" class="form-label small fw-semibold">Grup Menu</label>
                    <select id="create-menu-group" name="menu_group" class="form-select menu-group-select" data-prefix="create">
                        @foreach($groups as $val => $label)
                            <option value="{{ $val }}" {{ $val === 'admin_tools' ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                        <option value="__new__">+ Buat Grup Baru...</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Jenis Tujuan</label>
                    <div class="d-flex gap-3 pt-1">
                        <label class="form-check-label small" style="cursor:pointer;">
                            <input type="radio" name="target_type" value="route" class="form-check-input target-type-radio" data-prefix="create" checked> Halaman Aplikasi
                        </label>
                        <label class="form-check-label small" style="cursor:pointer;">
                            <input type="radio" name="target_type" value="url" class="form-check-input target-type-radio" data-prefix="create"> Link / URL
                        </label>
                    </div>
                </div>
                <div class="col-12" id="create-route-wrap">
                    <label for="create-route-search" class="form-label small fw-semibold">Pilih Halaman</label>
                    <div class="route-search-wrap">
                        <input type="hidden" id="create-menu-route" name="route_name" required>
                        <input id="create-route-search" type="text" class="form-control route-search-input" data-prefix="create" autocomplete="off" placeholder="Ketik untuk mencari halaman...">
                        <div id="create-route-dropdown" class="route-search-dropdown d-none"></div>
                    </div>
                </div>
                <div class="col-12 d-none" id="create-url-wrap">
                    <label for="create-menu-url" class="form-label small fw-semibold">Link Tujuan</label>
                    <input id="create-menu-url" type="text" name="custom_url" class="form-control" placeholder="Tempel link di sini (contoh: https://... atau /halaman)">
                </div>
                <div class="col-12 d-none" id="create-new-group-wrap">
                    <label for="create-new-group-name" class="form-label small fw-semibold">Nama Grup Baru</label>
                    <input id="create-new-group-name" type="text" name="new_group_name" class="form-control" placeholder="Contoh: Laporan & Rekap">
                </div>
                <div class="col-12" id="create-icon-section">
                    <label class="form-label small fw-semibold">Icon Submenu</label>
                    <input type="hidden" id="create-menu-icon" name="icon" value="">
                    <div class="d-flex align-items-center gap-2 mb-2">
                        <button type="button" class="btn btn-outline-secondary btn-sm d-inline-flex align-items-center gap-2 btn-toggle-icon-grid" data-target="create-icon-grid">
                            <i id="create-icon-preview" class="bi bi-dash" aria-hidden="true"></i>
                            <span id="create-icon-label">Pilih Icon</span>
                        </button>
                        <button type="button" class="btn btn-link btn-sm text-muted text-decoration-none btn-clear-icon" data-prefix="create">Tanpa Icon</button>
                    </div>
                    <div id="create-icon-grid" class="icon-picker-grid d-none">
                        @foreach($icons as $cls => $desc)
                            <button type="button" class="icon-tile" data-prefix="create" data-icon="{{ $cls }}" data-label="{{ $desc }}">
                                <i class="bi {{ $cls }}" aria-hidden="true"></i>
                                <span>{{ $desc }}</span>
                            </button>
                        @endforeach
                    </div>
                    <div class="form-text small">Icon hanya digunakan untuk submenu di dalam grup.</div>
                </div>
            </div>
        </div>
        <div class="dialog-footer">
            <button type="button" command="close" commandfor="dialog-create-menu" class="btn btn-outline-secondary">Batal</button>
            <button type="submit" class="btn btn-primary fw-semibold">Simpan Menu</button>
        </div>
    </form>
</dialog>

<!-- Edit Menu Dialog -->
<dialog id="dialog-edit-menu" aria-labelledby="edit-menu-title">
    <div class="dialog-header">
        <h1 id="edit-menu-title" class="h6 fw-bold text-dark mb-0">Edit Menu</h1>
        <button type="button" command="close" commandfor="dialog-edit-menu" class="btn-close" aria-label="Tutup"></button>
    </div>
    <form id="form-edit-menu" method="POST">
        @csrf
        @method('PUT')
        <div class="dialog-body">
            <div class="row g-3">
                <div class="col-md-8">
                    <label for="edit-menu-name" class="form-label small fw-semibold">Nama Menu</label>
                    <input id="edit-menu-name" type="text" name="menu_name" class="form-control" required autofocus>
                </div>
                <div class="col-md-4">
                    <label for="edit-menu-order" class="form-label small fw-semibold">Urutan</label>
                    <input id="edit-menu-order" type="number" name="menu_order" class="form-control" min="0" max="999" required>
                </div>
                <div class="col-md-6">
                    <label for="edit-menu-group" class="form-label small fw-semibold">Grup Menu</label>
                    <select id="edit-menu-group" name="menu_group" class="form-select menu-group-select" data-prefix="edit">
                        @foreach($groups as $val => $label)
                            <option value="{{ $val }}">{{ $label }}</option>
                        @endforeach
                        <option value="__new__">+ Buat Grup Baru...</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Jenis Tujuan</label>
                    <div class="d-flex gap-3 pt-1">
                        <label class="form-check-label small" style="cursor:pointer;">
                            <input type="radio" name="target_type" value="route" class="form-check-input target-type-radio" data-prefix="edit" checked> Halaman Aplikasi
                        </label>
                        <label class="form-check-label small" style="cursor:pointer;">
                            <input type="radio" name="target_type" value="url" class="form-check-input target-type-radio" data-prefix="edit"> Link / URL
                        </label>
                    </div>
                </div>
                <div class="col-12" id="edit-route-wrap">
                    <label for="edit-route-search" class="form-label small fw-semibold">Pilih Halaman</label>
                    <div class="route-search-wrap">
                        <input type="hidden" id="edit-menu-route" name="route_name" required>
                        <input id="edit-route-search" type="text" class="form-control route-search-input" data-prefix="edit" autocomplete="off" placeholder="Ketik untuk mencari halaman...">
                        <div id="edit-route-dropdown" class="route-search-dropdown d-none"></div>
                    </div>
                </div>
                <div class="col-12 d-none" id="edit-url-wrap">
                    <label for="edit-menu-url" class="form-label small fw-semibold">Link Tujuan</label>
                    <input id="edit-menu-url" type="text" name="custom_url" class="form-control" placeholder="Tempel link di sini (contoh: https://... atau /halaman)">
                </div>
                <div class="col-12 d-none" id="edit-new-group-wrap">
                    <label for="edit-new-group-name" class="form-label small fw-semibold">Nama Grup Baru</label>
                    <input id="edit-new-group-name" type="text" name="new_group_name" class="form-control" placeholder="Contoh: Laporan & Rekap">
                </div>
                <div class="col-12" id="edit-icon-section">
                    <label class="form-label small fw-semibold">Icon Submenu</label>
                    <input type="hidden" id="edit-menu-icon" name="icon" value="">
                    <div class="d-flex align-items-center gap-2 mb-2">
                        <button type="button" class="btn btn-outline-secondary btn-sm d-inline-flex align-items-center gap-2 btn-toggle-icon-grid" data-target="edit-icon-grid">
                            <i id="edit-icon-preview" class="bi bi-dash" aria-hidden="true"></i>
                            <span id="edit-icon-label">Pilih Icon</span>
                        </button>
                        <button type="button" class="btn btn-link btn-sm text-muted text-decoration-none btn-clear-icon" data-prefix="edit">Tanpa Icon</button>
                    </div>
                    <div id="edit-icon-grid" class="icon-picker-grid d-none">
                        @foreach($icons as $cls => $desc)
                            <button type="button" class="icon-tile" data-prefix="edit" data-icon="{{ $cls }}" data-label="{{ $desc }}">
                                <i class="bi {{ $cls }}" aria-hidden="true"></i>
                                <span>{{ $desc }}</span>
                            </button>
                        @endforeach
                    </div>
                    <div class="form-text small">Icon hanya digunakan untuk submenu di dalam grup.</div>
                </div>
            </div>
        </div>
        <div class="dialog-footer">
            <button type="button" command="close" commandfor="dialog-edit-menu" class="btn btn-outline-secondary">Batal</button>
            <button type="submit" class="btn btn-primary fw-semibold">Simpan Perubahan</button>
        </div>
    </form>
</dialog>
@endsection

@push('scripts')
<script nonce="{{ $cspNonce ?? '' }}">
    const iconLabels = @json($icons);
    const routeOptions = @json($routes);

    function renderRouteDropdown(prefix, query = '') {
        const dropdown = document.getElementById(prefix + '-route-dropdown');
        const hiddenInput = document.getElementById(prefix + '-menu-route');
        const searchInput = document.getElementById(prefix + '-route-search');
        if (!dropdown || !hiddenInput || !searchInput) return;

        const q = query.trim().toLowerCase();
        const entries = Object.entries(routeOptions).filter(([name, label]) =>
            !q || name.toLowerCase().includes(q) || label.toLowerCase().includes(q)
        );

        dropdown.innerHTML = '';
        if (entries.length === 0) {
            dropdown.innerHTML = '<div class="px-3 py-2 small text-muted">Halaman tidak ditemukan.</div>';
        } else {
            entries.forEach(([name, label]) => {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'route-search-item' + (hiddenInput.value === name ? ' active' : '');
                btn.textContent = label;
                btn.addEventListener('click', () => {
                    hiddenInput.value = name;
                    searchInput.value = label;
                    dropdown.classList.add('d-none');
                });
                dropdown.appendChild(btn);
            });
        }
        dropdown.classList.remove('d-none');
    }

    function setRouteSelection(prefix, routeName) {
        const hiddenInput = document.getElementById(prefix + '-menu-route');
        const searchInput = document.getElementById(prefix + '-route-search');
        if (hiddenInput) hiddenInput.value = routeName || '';
        if (searchInput) searchInput.value = routeName ? (routeOptions[routeName] || routeName) : '';
    }

    document.querySelectorAll('.route-search-input').forEach(inp => {
        const prefix = inp.dataset.prefix;
        inp.addEventListener('focus', () => renderRouteDropdown(prefix, inp.value));
        inp.addEventListener('input', () => {
            const hiddenInput = document.getElementById(prefix + '-menu-route');
            if (hiddenInput) hiddenInput.value = '';
            renderRouteDropdown(prefix, inp.value);
        });
    });

    document.addEventListener('click', (e) => {
        if (!e.target.closest('.route-search-wrap')) {
            document.querySelectorAll('.route-search-dropdown').forEach(d => d.classList.add('d-none'));
        }
    });

    function setIconSelection(prefix, iconClass) {
        const input = document.getElementById(prefix + '-menu-icon');
        const preview = document.getElementById(prefix + '-icon-preview');
        const label = document.getElementById(prefix + '-icon-label');
        if (input) input.value = iconClass || '';
        if (preview) preview.className = iconClass ? ('bi ' + iconClass) : 'bi bi-dash';
        if (label) label.textContent = iconClass ? (iconLabels[iconClass] || iconClass) : 'Pilih Icon';

        document.querySelectorAll(`.icon-tile[data-prefix="${prefix}"]`).forEach(tile => {
            tile.classList.toggle('active', tile.dataset.icon === (iconClass || ''));
        });
    }

    function syncGroupAndIconState(groupSelect) {
        const prefix = groupSelect.dataset.prefix;
        const newWrap = document.getElementById(prefix + '-new-group-wrap');
        const newInput = document.getElementById(prefix + '-new-group-name');
        const iconSection = document.getElementById(prefix + '-icon-section');

        const isNew = groupSelect.value === '__new__';
        newWrap?.classList.toggle('d-none', !isNew);
        if (newInput) newInput.required = isNew;

        const isSubmenu = groupSelect.value !== '';
        iconSection?.classList.toggle('d-none', !isSubmenu);
        if (!isSubmenu) {
            setIconSelection(prefix, '');
        }
    }

    function syncTargetType(prefix, targetType) {
        const routeWrap = document.getElementById(prefix + '-route-wrap');
        const urlWrap = document.getElementById(prefix + '-url-wrap');
        const routeSel = document.getElementById(prefix + '-menu-route');
        const routeSearch = document.getElementById(prefix + '-route-search');
        const urlInput = document.getElementById(prefix + '-menu-url');
        const isUrl = targetType === 'url';

        routeWrap?.classList.toggle('d-none', isUrl);
        urlWrap?.classList.toggle('d-none', !isUrl);
        if (routeSel) routeSel.required = !isUrl;
        if (routeSearch) routeSearch.required = !isUrl;
        if (urlInput) urlInput.required = isUrl;
    }

    document.querySelectorAll('.target-type-radio').forEach(radio => {
        radio.addEventListener('change', (e) => syncTargetType(e.target.dataset.prefix, e.target.value));
    });

    document.querySelectorAll('.menu-group-select').forEach(sel => {
        syncGroupAndIconState(sel);
        sel.addEventListener('change', () => syncGroupAndIconState(sel));
    });

    document.querySelectorAll('.btn-toggle-icon-grid').forEach(btn => {
        btn.addEventListener('click', () => {
            document.getElementById(btn.dataset.target)?.classList.toggle('d-none');
        });
    });

    document.querySelectorAll('.icon-tile').forEach(tile => {
        tile.addEventListener('click', () => {
            const prefix = tile.dataset.prefix;
            setIconSelection(prefix, tile.dataset.icon);
            document.getElementById(prefix + '-icon-grid')?.classList.add('d-none');
        });
    });

    document.querySelectorAll('.btn-clear-icon').forEach(btn => {
        btn.addEventListener('click', () => {
            const prefix = btn.dataset.prefix;
            setIconSelection(prefix, '');
            document.getElementById(prefix + '-icon-grid')?.classList.add('d-none');
        });
    });

    document.querySelectorAll('.btn-edit-menu').forEach(btn => {
        btn.addEventListener('click', () => {
            const form = document.getElementById('form-edit-menu');
            form.action = '{{ url('/v1/admin/setting-menu') }}/' + btn.dataset.uid;
            document.getElementById('edit-menu-name').value = btn.dataset.name;
            document.getElementById('edit-menu-order').value = btn.dataset.order;

            const groupSel = document.getElementById('edit-menu-group');
            groupSel.value = btn.dataset.group;

            const tType = btn.dataset.targetType || 'route';
            document.querySelectorAll('.target-type-radio[data-prefix="edit"]').forEach(r => {
                r.checked = (r.value === tType);
            });
            syncTargetType('edit', tType);

            setRouteSelection('edit', btn.dataset.route);
            document.getElementById('edit-menu-url').value = btn.dataset.url;
            document.getElementById('edit-new-group-name').value = '';

            syncGroupAndIconState(groupSel);
            setIconSelection('edit', btn.dataset.icon);
            document.getElementById('edit-icon-grid')?.classList.add('d-none');

            document.getElementById('dialog-edit-menu').showModal();
        });
    });

    if (!('commandForElement' in HTMLButtonElement.prototype)) {
        document.getElementById('btn-add-menu')?.addEventListener('click', () => {
            document.getElementById('dialog-create-menu')?.showModal();
        });
        document.querySelectorAll('[command="close"]').forEach(btn => {
            btn.addEventListener('click', () => {
                document.getElementById(btn.getAttribute('commandfor'))?.close();
            });
        });
    }
</script>
@endpush
