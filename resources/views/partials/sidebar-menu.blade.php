@php
    $orderedMenus = ($sidebarMenus ?? collect())->sortBy('menu_order')->values();

    $fallbackRoutes = [
        'dashboard' => 'v1.dashboard',
        'master_absensi' => 'v1.master-absensi.index',
        'kelas' => 'v1.kelas.index',
        'master_mapel' => 'v1.mapel.index',
        'master_jadwal' => 'v1.jadwal.index',
        'master_user' => 'v1.master-user.index',
        'permohonan_izin' => 'v1.izin.index',
        'approve_izin' => 'v1.approve-izin.index',
        'auth_config' => 'v1.auth-config.index',
        'user_group' => 'v1.user-group.index',
        'setting_menu' => 'v1.setting-menu.index',
        'audit_trail' => 'v1.audit-trail.index',
    ];

    $groupLabels = [
        'master_data' => 'Master Data',
        'perizinan' => 'Perizinan',
        'admin_tools' => 'Admin Tools',
    ];

    $resolveHref = function ($m) use ($fallbackRoutes) {
        if (! empty($m->custom_url)) {
            return $m->custom_url;
        }
        $r = $m->route_name ?: ($fallbackRoutes[$m->menu_code] ?? null);
        return ($r && Route::has($r)) ? route($r) : null;
    };

    $isMenuActive = function ($m) use ($fallbackRoutes) {
        if (! empty($m->custom_url)) {
            return request()->fullUrlIs($m->custom_url) || request()->is(ltrim($m->custom_url, '/'));
        }
        $r = $m->route_name ?: ($fallbackRoutes[$m->menu_code] ?? null);
        return $r && request()->routeIs($r.'*');
    };

    $renderedGroups = [];
@endphp

@foreach($orderedMenus as $menuItem)
    @php
        $href = $resolveHref($menuItem);
        $groupKey = $menuItem->menu_group;
        $isExternal = ! empty($menuItem->custom_url) && str_starts_with($menuItem->custom_url, 'http');
    @endphp

    @if(empty($groupKey))
        @if($href)
            <a href="{{ $href }}"
               @if($isExternal) target="_blank" rel="noopener noreferrer" @endif
               class="sidebar-top-link {{ $isMenuActive($menuItem) ? 'active' : '' }}">
                {{ $menuItem->menu_name }}
            </a>
        @endif
    @elseif(! in_array($groupKey, $renderedGroups, true))
        @php
            $renderedGroups[] = $groupKey;
            $groupItems = $orderedMenus->filter(fn ($m) => $m->menu_group === $groupKey && $resolveHref($m) !== null);
            $isGroupActive = $groupItems->contains(fn ($m) => $isMenuActive($m));
            $collapseId = 'nav-grp-'.$groupKey.'-'.uniqid();
        @endphp
        @if($groupItems->isNotEmpty())
            <div class="sidebar-group">
                <button type="button"
                        class="sidebar-group-toggle"
                        data-bs-toggle="collapse"
                        data-bs-target="#{{ $collapseId }}"
                        aria-expanded="{{ $isGroupActive ? 'true' : 'false' }}">
                    <span>{{ $groupLabels[$groupKey] ?? ucwords(str_replace('_', ' ', $groupKey)) }}</span>
                    <svg class="sidebar-chevron" xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                    </svg>
                </button>
                <div id="{{ $collapseId }}" class="collapse {{ $isGroupActive ? 'show' : '' }} sidebar-submenu">
                    @foreach($groupItems as $sub)
                        @php
                            $subHref = $resolveHref($sub);
                            $subExternal = ! empty($sub->custom_url) && str_starts_with($sub->custom_url, 'http');
                        @endphp
                        <a href="{{ $subHref }}"
                           @if($subExternal) target="_blank" rel="noopener noreferrer" @endif
                           class="d-flex align-items-center gap-2 {{ $isMenuActive($sub) ? 'active' : '' }}">
                            @if(! empty($sub->icon))
                                <i class="bi {{ $sub->icon }}" aria-hidden="true"></i>
                            @endif
                            <span>{{ $sub->menu_name }}</span>
                        </a>
                    @endforeach
                </div>
            </div>
        @endif
    @endif
@endforeach

@if(auth()->user()->isAdmin())
    <a href="{{ route('v1.kiosk.index', ['mode' => 'register']) }}" class="sidebar-top-link text-info border-top border-secondary pt-3 mt-3">
        Buka Halaman Absensi
    </a>
@endif
