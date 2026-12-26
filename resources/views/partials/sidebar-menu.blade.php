@php
    $menusByCode = ($sidebarMenus ?? collect())->keyBy('menu_code');
    $groups = [
        [
            'id' => 'master-data',
            'label' => 'Master Data',
            'items' => [
                ['code' => 'master_absensi', 'route' => 'master-absensi.index'],
                ['code' => 'kelas', 'route' => 'kelas.index'],
                ['code' => 'master_mapel', 'route' => 'mapel.index'],
                ['code' => 'master_user', 'route' => 'master-user.index'],
            ],
        ],
        [
            'id' => 'perizinan',
            'label' => 'Perizinan',
            'items' => [
                ['code' => 'permohonan_izin', 'route' => 'izin.index'],
                ['code' => 'approve_izin', 'route' => 'approve-izin.index'],
            ],
        ],
        [
            'id' => 'admin-tools',
            'label' => 'Admin Tools',
            'items' => [
                ['code' => 'auth_config', 'route' => 'auth-config.index'],
                ['code' => 'user_group', 'route' => 'user-group.index'],
            ],
        ],
    ];
@endphp

@if($menusByCode->has('dashboard'))
    <a href="{{ route('dashboard') }}" class="sidebar-top-link {{ request()->routeIs('dashboard*') ? 'active' : '' }}">
        {{ $menusByCode->get('dashboard')->menu_name }}
    </a>
@endif

@foreach($groups as $grp)
    @php
        $visibleItems = collect($grp['items'])->filter(fn ($it) => $menusByCode->has($it['code']) && Route::has($it['route']));
        $isGroupActive = $visibleItems->contains(fn ($it) => request()->routeIs($it['route'].'*'));
        $collapseId = 'nav-grp-'.$grp['id'].'-'.uniqid();
    @endphp
    @if($visibleItems->isNotEmpty())
        <div class="sidebar-group">
            <button type="button"
                    class="sidebar-group-toggle"
                    data-bs-toggle="collapse"
                    data-bs-target="#{{ $collapseId }}"
                    aria-expanded="{{ $isGroupActive ? 'true' : 'false' }}">
                <span>{{ $grp['label'] }}</span>
                <svg class="sidebar-chevron" xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                </svg>
            </button>
            <div id="{{ $collapseId }}" class="collapse {{ $isGroupActive ? 'show' : '' }} sidebar-submenu">
                @foreach($visibleItems as $it)
                    <a href="{{ route($it['route']) }}" class="{{ request()->routeIs($it['route'].'*') ? 'active' : '' }}">
                        {{ $menusByCode->get($it['code'])->menu_name }}
                    </a>
                @endforeach
            </div>
        </div>
    @endif
@endforeach

@if($menusByCode->has('audit_trail'))
    <a href="{{ route('audit-trail.index') }}" class="sidebar-top-link {{ request()->routeIs('audit-trail.index*') ? 'active' : '' }}">
        {{ $menusByCode->get('audit_trail')->menu_name }}
    </a>
@endif

@if(auth()->user()->isAdmin())
    <a href="{{ route('kiosk.index') }}" class="sidebar-top-link text-info border-top border-secondary pt-3 mt-3">
        Buka Mode Kiosk
    </a>
@endif
