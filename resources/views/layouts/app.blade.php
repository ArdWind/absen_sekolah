<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Sistem Presensi — SMK AL-MANAR')</title>
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap-icons/bootstrap-icons.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/modern-ui.css') }}?v={{ filemtime(public_path('css/modern-ui.css')) }}">
    @stack('styles')
</head>
<body>
@php
    $routeMap = [
        'dashboard' => 'dashboard',
        'master_absensi' => 'master-absensi.index',
        'kelas' => 'kelas.index',
        'master_mapel' => 'mapel.index',
        'permohonan_izin' => 'izin.index',
        'approve_izin' => 'approve-izin.index',
        'peringkat' => 'peringkat.index',
        'generate_qr_card' => 'qr-card.index',
        'master_user' => 'master-user.index',
        'auth_config' => 'auth-config.index',
        'user_group' => 'user-group.index',
        'role_access' => 'role-access.index',
        'audit_trail' => 'audit-trail.index',
    ];
@endphp

<div id="app-shell" class="app-shell">
    @auth
    <!-- Desktop Sidebar -->
    <aside class="app-sidebar no-print" aria-label="Sidebar Navigasi">
        <div class="logo-area">
            <img src="{{ asset('assets/logo.png') }}" alt="Logo SMK AL-MANAR">
            <h3>SMK AL-MANAR</h3>
            <p>ISLAMIC SCHOOL</p>
        </div>

        <nav class="sidebar-nav flex-grow-1 mt-2" aria-label="Menu Utama">
            @include('partials.sidebar-menu')
        </nav>

        <div class="p-3 border-top border-secondary small">
            <div class="fw-semibold text-white text-truncate">{{ auth()->user()->nama_lengkap }}</div>
            <div class="text-secondary mb-2">{{ auth()->user()->userGroup?->user_group }} ({{ auth()->user()->nomer_induk }})</div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="btn btn-sm btn-outline-light w-100">Logout</button>
            </form>
        </div>
    </aside>

    <!-- Mobile & Tablet Navigation Drawer (<dialog>) -->
    <dialog class="Drawer no-print" id="mobile-drawer" aria-label="Menu Navigasi">
        <div class="Drawer-scroller">
            <nav class="Drawer-sheet" aria-label="Menu Navigasi Mobile">
                <div class="d-flex justify-content-between align-items-center p-3 border-bottom border-secondary">
                    <div class="d-flex align-items-center gap-2">
                        <img src="{{ asset('assets/logo.png') }}" alt="Logo" style="width:34px;">
                        <span class="fw-bold small text-white">SMK AL-MANAR</span>
                    </div>
                    <button id="drawer-close-btn" type="button" class="btn btn-sm btn-outline-light" aria-label="Tutup menu" autofocus>✕</button>
                </div>

                <div class="sidebar-nav flex-grow-1 mt-2">
                    @include('partials.sidebar-menu')
                </div>

                <div class="p-3 border-top border-secondary small">
                    <div class="fw-semibold text-white text-truncate">{{ auth()->user()->nama_lengkap }}</div>
                    <div class="text-secondary mb-2">{{ auth()->user()->userGroup?->user_group }}</div>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-outline-light w-100">Logout</button>
                    </form>
                </div>
            </nav>
        </div>
    </dialog>
    @endauth

    <div class="app-content-col">
        @auth
        <header class="app-topbar no-print">
            <div class="d-flex align-items-center gap-3">
                <button id="sidebar-toggle-btn" type="button" class="btn btn-sm btn-outline-dark d-flex align-items-center gap-2" aria-label="Toggle Menu" aria-expanded="true" aria-controls="mobile-drawer">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                    </svg>
                    <span class="small fw-semibold">Menu</span>
                </button>
                <span class="fw-semibold text-dark small d-none d-sm-inline">SMK AL-MANAR ISLAMIC SCHOOL</span>
            </div>
            <span class="badge bg-light text-dark border">{{ auth()->user()->userGroup?->user_group }}</span>
        </header>
        @endauth

        <main class="app-main">
            @if(session('success'))
                <div class="alert alert-success no-print">{{ session('success') }}</div>
            @endif

            @if($errors->any())
                <div class="alert alert-danger no-print">
                    <ul class="mb-0 ps-3">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </main>
    </div>
</div>

<div id="toast-region" class="toast-region no-print" role="region" aria-label="Notifikasi"></div>
<p class="visually-hidden">Pengumuman pembaca layar</p>
<div id="toast-live-fallback" class="visually-hidden" aria-live="polite"></div>

<dialog id="modal-detail-row" closedby="any" aria-labelledby="modal-detail-title">
    <div class="dialog-header">
        <h1 id="modal-detail-title" class="h5 fw-bold mb-0">Detail Data</h1>
        <button type="button" command="close" commandfor="modal-detail-row" class="btn btn-sm btn-outline-secondary" aria-label="Tutup">✕</button>
    </div>
    <div class="dialog-body">
        <div id="modal-detail-body" class="row g-2"></div>
    </div>
    <div class="dialog-footer">
        <button type="button" command="close" commandfor="modal-detail-row" class="btn btn-outline-secondary btn-sm px-4" autofocus>Tutup</button>
    </div>
</dialog>

<dialog id="modal-confirm-action" closedby="any" aria-labelledby="confirm-action-title" style="max-width: min(92vw, 28rem);">
    <div class="dialog-header">
        <h1 id="confirm-action-title" class="h5 fw-bold text-dark mb-0">Konfirmasi</h1>
        <button type="button" command="close" commandfor="modal-confirm-action" class="btn btn-sm btn-outline-secondary" aria-label="Tutup">✕</button>
    </div>
    <div class="dialog-body">
        <div class="d-flex align-items-start gap-3">
            <div class="rounded-circle bg-danger bg-opacity-10 text-danger p-2 flex-shrink-0">
                <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86l-7.5 13A1 1 0 003.65 18.5h16.7a1 1 0 00.86-1.64l-7.5-13a1 1 0 00-1.72 0z" />
                </svg>
            </div>
            <p id="confirm-action-message" class="text-muted small mb-0 pt-1">Apakah Anda yakin ingin melanjutkan tindakan ini?</p>
        </div>
    </div>
    <div class="dialog-footer">
        <button type="button" command="close" commandfor="modal-confirm-action" class="btn btn-outline-secondary btn-sm px-3" autofocus>Batal</button>
        <button id="btn-confirm-proceed" type="button" class="btn btn-danger btn-sm px-3 fw-semibold">Ya, Hapus</button>
    </div>
</dialog>

<script src="{{ asset('vendor/bootstrap.bundle.min.js') }}" nonce="{{ $cspNonce ?? '' }}"></script>
<script src="{{ asset('js/modern-ui.js') }}?v={{ filemtime(public_path('js/modern-ui.js')) }}" nonce="{{ $cspNonce ?? '' }}"></script>
@stack('scripts')
</body>
</html>
