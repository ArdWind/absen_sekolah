@extends('layouts.app')

@section('title', 'General Config — SMK My School')

@section('content')
<div class="mb-4">
    <h3 class="fw-bold text-dark mb-1">General Config</h3>
    <p class="text-muted small mb-0">Pusat pengaturan sistem aplikasi.</p>
</div>

<div class="box">
    <ul class="nav nav-tabs mb-4" id="generalConfigTabs" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="nav-link fw-semibold {{ $activeTab === 'kiosk' ? 'active' : '' }}" id="tab-btn-kiosk" data-bs-toggle="tab" data-bs-target="#tab-kiosk" type="button" role="tab">
                Absensi &amp; Umum
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link fw-semibold {{ $activeTab === 'minio' ? 'active' : '' }}" id="tab-btn-minio" data-bs-toggle="tab" data-bs-target="#tab-minio" type="button" role="tab">
                MinIO Storage
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link fw-semibold {{ $activeTab === 'email' ? 'active' : '' }}" id="tab-btn-email" data-bs-toggle="tab" data-bs-target="#tab-email" type="button" role="tab">
                Email (SMTP)
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link fw-semibold {{ $activeTab === 'whatsapp' ? 'active' : '' }}" id="tab-btn-whatsapp" data-bs-toggle="tab" data-bs-target="#tab-whatsapp" type="button" role="tab">
                WhatsApp
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link fw-semibold {{ $activeTab === 'role-access' ? 'active' : '' }}" id="tab-btn-role-access" data-bs-toggle="tab" data-bs-target="#tab-role-access" type="button" role="tab">
                Role Access
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link fw-semibold {{ $activeTab === 'mode' ? 'active' : '' }}" id="tab-btn-mode" data-bs-toggle="tab" data-bs-target="#tab-mode" type="button" role="tab">
                Mode Aplikasi
                @if($config->is_maintenance)
                    <span class="badge bg-warning text-dark ms-1">Maintenance</span>
                @endif
            </button>
        </li>
    </ul>

    <div class="tab-content" id="generalConfigTabContent">
        <!-- Main General Config Form wraps Kiosk, MinIO, Email, WhatsApp, Mode -->
        <div class="tab-pane fade {{ in_array($activeTab, ['kiosk', 'minio', 'email', 'whatsapp', 'mode']) ? 'show active' : '' }}" id="config-form-wrapper">
            <form id="general-config-form" method="POST" action="{{ route('v1.auth-config.update') }}">
                @csrf
                @method('PUT')
                <input type="hidden" name="active_tab" id="active_tab_input" value="{{ $activeTab }}">

                <div class="tab-content">
                    <!-- TAB 1: KIOSK & UMUM -->
                    <div class="tab-pane fade {{ $activeTab === 'kiosk' ? 'show active' : '' }}" id="tab-kiosk" role="tabpanel">
                        <div class="p-3 rounded-3 border bg-light mb-4">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <div>
                                    <h5 class="fw-bold mb-0">Metode Absensi Global</h5>
                                    <span class="text-muted small">Berlaku sebagai default untuk metode pemindaian perangkat baru.</span>
                                </div>
                                <span class="badge bg-dark">Global Default</span>
                            </div>

                            <div class="row g-3">
                                <div class="col-md-3">
                                    <label class="d-flex align-items-center justify-content-between p-3 border rounded bg-white">
                                        <span class="fw-semibold small">Face Recognition</span>
                                        <input type="checkbox" switch name="is_face_active" value="1" @checked($config->is_face_active)>
                                    </label>
                                </div>
                                <div class="col-md-3">
                                    <label class="d-flex align-items-center justify-content-between p-3 border rounded bg-white">
                                        <span class="fw-semibold small">QR ID Card</span>
                                        <input type="checkbox" switch name="is_qr_active" value="1" @checked($config->is_qr_active)>
                                    </label>
                                </div>
                                <div class="col-md-3">
                                    <label class="d-flex align-items-center justify-content-between p-3 border rounded bg-white">
                                        <span class="fw-semibold small">ID Card</span>
                                        <input type="checkbox" switch name="is_emoney_active" value="1" @checked($config->is_emoney_active)>
                                    </label>
                                </div>
                                <div class="col-md-3">
                                    <label class="d-flex align-items-center justify-content-between p-3 border rounded bg-white opacity-50">
                                        <span class="fw-semibold small">Fingerprint (Coming Soon)</span>
                                        <input type="checkbox" switch name="is_finger_active" value="1" disabled>
                                    </label>
                                </div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <h5 class="fw-bold mb-1">Pengaturan Perangkat Absensi</h5>
                            <p class="text-muted small mb-0">Atur metode, PIN, dan jam operasional untuk setiap perangkat absensi.</p>
                        </div>

                        @forelse($kioskDevices as $device)
                            @php $dCfg = $device->deviceConfig; @endphp
                            <div class="p-3 rounded-3 border border-secondary-subtle bg-white shadow-sm mb-3">
                                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pb-2 mb-3 border-bottom">
                                    <div>
                                        <span class="fw-bold text-dark">{{ $device->nama_lengkap }}</span>
                                        <span class="badge bg-primary ms-2 font-monospace">{{ $device->nomer_induk }}</span>
                                    </div>
                                    <span class="badge bg-success-subtle text-success border border-success-subtle">Perangkat Aktif</span>
                                </div>

                                <div class="row g-3 mb-3">
                                    <div class="col-md-4">
                                        <label class="d-flex align-items-center justify-content-between p-2 px-3 border rounded bg-light">
                                            <span class="fw-semibold small">Face Recognition ({{ $device->nomer_induk }})</span>
                                            <input type="checkbox" switch name="device_configs[{{ $device->uid }}][is_face_active]" value="1" @checked($dCfg ? $dCfg->is_face_active : $config->is_face_active)>
                                        </label>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="d-flex align-items-center justify-content-between p-2 px-3 border rounded bg-light">
                                            <span class="fw-semibold small">QR ID Card ({{ $device->nomer_induk }})</span>
                                            <input type="checkbox" switch name="device_configs[{{ $device->uid }}][is_qr_active]" value="1" @checked($dCfg ? $dCfg->is_qr_active : $config->is_qr_active)>
                                        </label>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="d-flex align-items-center justify-content-between p-2 px-3 border rounded bg-light">
                                            <span class="fw-semibold small">ID Card ({{ $device->nomer_induk }})</span>
                                            <input type="checkbox" switch name="device_configs[{{ $device->uid }}][is_emoney_active]" value="1" @checked($dCfg ? $dCfg->is_emoney_active : $config->is_emoney_active)>
                                        </label>
                                    </div>
                                </div>

                                <div class="row g-3">
                                    <div class="col-md-4">
                                        <label class="form-label small fw-semibold">PIN Perangkat Ini</label>
                                        <input name="device_configs[{{ $device->uid }}][kiosk_pin]" type="text" class="form-control form-control-sm" value="{{ $dCfg?->kiosk_pin ?? $config->kiosk_pin }}" placeholder="Kosong = ikut default">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label small fw-semibold">Jam Masuk (Karyawan/Non-Murid)</label>
                                        <input name="device_configs[{{ $device->uid }}][jam_masuk_batas]" type="time" step="1" class="form-control form-control-sm" value="{{ $dCfg?->jam_masuk_batas ?? $config->jam_masuk_batas }}">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label small fw-semibold">Jam Pulang (Karyawan/Non-Murid)</label>
                                        <input name="device_configs[{{ $device->uid }}][jam_pulang_mulai]" type="time" step="1" class="form-control form-control-sm" value="{{ $dCfg?->jam_pulang_mulai ?? $config->jam_pulang_mulai }}">
                                    </div>
                                </div>
                            </div>
                        @empty
                            <div class="alert alert-secondary small">Belum ada akun perangkat dengan grup <strong>Device</strong> di Master User.</div>
                        @endforelse

                        <div class="text-end mt-3">
                            <button type="submit" class="btn btn-primary px-4 fw-semibold">Simpan Konfigurasi</button>
                        </div>
                    </div>

                    <!-- TAB 2: MINIO STORAGE -->
                    <div class="tab-pane fade {{ $activeTab === 'minio' ? 'show active' : '' }}" id="tab-minio" role="tabpanel">
                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label for="minio_endpoint" class="form-label small fw-semibold">MinIO Endpoint URL</label>
                                <input id="minio_endpoint" name="minio_endpoint" type="url" class="form-control" value="{{ old('minio_endpoint', $config->minio_endpoint ?? 'http://minio:9000') }}" placeholder="http://minio:9000">
                            </div>
                            <div class="col-md-3">
                                <label for="minio_region" class="form-label small fw-semibold">Region</label>
                                <input id="minio_region" name="minio_region" type="text" class="form-control" value="{{ old('minio_region', $config->minio_region ?? 'us-east-1') }}">
                            </div>
                            <div class="col-md-3">
                                <label for="minio_bucket" class="form-label small fw-semibold">Bucket</label>
                                <input id="minio_bucket" name="minio_bucket" type="text" class="form-control" value="{{ old('minio_bucket', $config->minio_bucket ?? 'absensi-kiosk') }}">
                            </div>
                            <div class="col-md-6">
                                <label for="minio_access_key" class="form-label small fw-semibold">Access Key</label>
                                <input id="minio_access_key" name="minio_access_key" type="text" class="form-control" value="{{ old('minio_access_key', $config->minio_access_key ?? 'root') }}">
                            </div>
                            <div class="col-md-6">
                                <label for="minio_secret_key" class="form-label small fw-semibold">Secret Key</label>
                                <input id="minio_secret_key" name="minio_secret_key" type="password" class="form-control" value="{{ old('minio_secret_key', $config->minio_secret_key ?? 'localminio') }}">
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="d-inline-flex align-items-center gap-2 small fw-semibold">
                                <input type="checkbox" switch name="minio_use_path_style" value="1" @checked($config->minio_use_path_style ?? true)>
                                Use Path Style Endpoint
                            </label>
                        </div>

                        <div id="minio-test-result" class="alert d-none small mb-3"></div>

                        <div class="d-flex flex-wrap justify-content-between gap-2">
                            <button id="btn-test-minio" type="button" class="btn btn-outline-dark fw-semibold">Cek Koneksi MinIO</button>
                            <button type="submit" class="btn btn-primary px-4 fw-semibold">Simpan Konfigurasi</button>
                        </div>
                    </div>

                    <!-- TAB 3: EMAIL SMTP -->
                    <div class="tab-pane fade {{ $activeTab === 'email' ? 'show active' : '' }}" id="tab-email" role="tabpanel">
                        <div class="mb-3">
                            <label class="d-flex align-items-center justify-content-between p-3 border rounded bg-light" style="max-width:340px;">
                                <span class="fw-semibold small">Aktifkan Notifikasi Email</span>
                                <input type="checkbox" switch name="is_notif_email" value="1" @checked($config->is_notif_email)>
                            </label>
                        </div>
                        <div class="row g-3 mb-3">
                            <div class="col-md-5">
                                <label for="mail_host" class="form-label small fw-semibold">SMTP Host</label>
                                <input id="mail_host" name="mail_host" type="text" class="form-control" value="{{ old('mail_host', $config->mail_host ?? 'mailpit') }}" placeholder="mailpit atau smtp.gmail.com">
                            </div>
                            <div class="col-md-3">
                                <label for="mail_port" class="form-label small fw-semibold">SMTP Port</label>
                                <input id="mail_port" name="mail_port" type="number" class="form-control" value="{{ old('mail_port', $config->mail_port ?? 1025) }}">
                            </div>
                            <div class="col-md-4">
                                <label for="mail_encryption" class="form-label small fw-semibold">Encryption</label>
                                <select id="mail_encryption" name="mail_encryption" class="form-select">
                                    <option value="" @selected(empty($config->mail_encryption))>None (Local / Mailpit)</option>
                                    <option value="tls" @selected($config->mail_encryption === 'tls')>TLS</option>
                                    <option value="ssl" @selected($config->mail_encryption === 'ssl')>SSL</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label for="mail_username" class="form-label small fw-semibold">SMTP Username</label>
                                <input id="mail_username" name="mail_username" type="text" class="form-control" value="{{ old('mail_username', $config->mail_username) }}">
                            </div>
                            <div class="col-md-6">
                                <label for="mail_password" class="form-label small fw-semibold">SMTP Password</label>
                                <input id="mail_password" name="mail_password" type="password" class="form-control" value="{{ old('mail_password', $config->mail_password) }}">
                            </div>
                            <div class="col-md-6">
                                <label for="mail_from_address" class="form-label small fw-semibold">From Email</label>
                                <input id="mail_from_address" name="mail_from_address" type="email" class="form-control" value="{{ old('mail_from_address', $config->mail_from_address ?? 'absensi@sekolah.sch.id') }}">
                            </div>
                            <div class="col-md-6">
                                <label for="mail_from_name" class="form-label small fw-semibold">From Name</label>
                                <input id="mail_from_name" name="mail_from_name" type="text" class="form-control" value="{{ old('mail_from_name', $config->mail_from_name ?? 'SMK My School') }}">
                            </div>
                        </div>

                        <div class="row g-2 align-items-end mb-3 p-3 rounded border bg-light">
                            <div class="col-md-8">
                                <label for="test_email_target" class="form-label small fw-semibold">Email Tujuan Test</label>
                                <input id="test_email_target" type="email" class="form-control form-control-sm" value="{{ $config->mail_from_address ?? 'test@sekolah.sch.id' }}">
                            </div>
                            <div class="col-md-4">
                                <button id="btn-test-email" type="button" class="btn btn-sm btn-outline-dark w-100 fw-semibold">Test Kirim Email</button>
                            </div>
                        </div>
                        <div id="email-test-result" class="alert d-none small mb-3"></div>

                        <div class="text-end">
                            <button type="submit" class="btn btn-primary px-4 fw-semibold">Simpan Konfigurasi</button>
                        </div>
                    </div>

                    <!-- TAB 4: WHATSAPP GATEWAY -->
                    <div class="tab-pane fade {{ $activeTab === 'whatsapp' ? 'show active' : '' }}" id="tab-whatsapp" role="tabpanel">
                        <div class="mb-3">
                            <label class="d-flex align-items-center justify-content-between p-3 border rounded bg-light" style="max-width:340px;">
                                <span class="fw-semibold small">Aktifkan Notifikasi WhatsApp</span>
                                <input type="checkbox" switch name="is_notif_wa" value="1" @checked($config->is_notif_wa)>
                            </label>
                        </div>
                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label for="wa_api_url" class="form-label small fw-semibold">WA API Gateway URL</label>
                                <input id="wa_api_url" name="wa_api_url" type="url" class="form-control" value="{{ old('wa_api_url', $config->wa_api_url) }}" placeholder="https://api.wa.example/send">
                            </div>
                            <div class="col-md-6">
                                <label for="wa_api_token" class="form-label small fw-semibold">WA API Token</label>
                                <input id="wa_api_token" name="wa_api_token" type="text" class="form-control" value="{{ old('wa_api_token', $config->wa_api_token) }}">
                            </div>
                        </div>

                        <div class="row g-2 align-items-end mb-3 p-3 rounded border bg-light">
                            <div class="col-md-8">
                                <label for="test_wa_target" class="form-label small fw-semibold">Nomor WA Tujuan Test</label>
                                <input id="test_wa_target" type="text" class="form-control form-control-sm" value="6281234567890" placeholder="62812...">
                            </div>
                            <div class="col-md-4">
                                <button id="btn-test-wa" type="button" class="btn btn-sm btn-outline-dark w-100 fw-semibold">Test Koneksi WA</button>
                            </div>
                        </div>
                        <div id="wa-test-result" class="alert d-none small mb-3"></div>

                        <div class="text-end">
                            <button type="submit" class="btn btn-primary px-4 fw-semibold">Simpan Konfigurasi</button>
                        </div>
                    </div>

                    <!-- TAB 6: MODE APLIKASI (ONLINE / MAINTENANCE) -->
                    <div class="tab-pane fade {{ $activeTab === 'mode' ? 'show active' : '' }}" id="tab-mode" role="tabpanel">
                        <h5 class="fw-bold mb-3">Mode Operasional Aplikasi</h5>
                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="d-block p-3 border rounded bg-light h-100" style="cursor:pointer;">
                                    <div class="d-flex align-items-center gap-2 mb-1">
                                        <input type="radio" name="app_mode" value="online" class="form-check-input mt-0" @checked(! $config->is_maintenance)>
                                        <span class="fw-bold text-success">Mode Online (Fungsi Full)</span>
                                    </div>
                                    <p class="text-muted small mb-0">Seluruh pengguna (Admin, TU, Wali Kelas, Kepsek, Murid, dan Perangkat Absensi) dapat mengakses sistem secara penuh.</p>
                                </label>
                            </div>
                            <div class="col-md-6">
                                <label class="d-block p-3 border rounded bg-warning bg-opacity-10 border-warning h-100" style="cursor:pointer;">
                                    <div class="d-flex align-items-center gap-2 mb-1">
                                        <input type="radio" name="app_mode" value="maintenance" class="form-check-input mt-0" @checked($config->is_maintenance)>
                                        <span class="fw-bold text-dark">Mode Maintenance</span>
                                    </div>
                                    <p class="text-muted small mb-0">Hanya akun <strong>Administrator</strong> yang dapat membuka aplikasi. User lain akan melihat halaman Mode Maintenance.</p>
                                </label>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="maintenance_message" class="form-label small fw-semibold">Pesan Maintenance (Ditampilkan ke User Non-Admin)</label>
                            <textarea id="maintenance_message" name="maintenance_message" rows="2" class="form-control" placeholder="Sistem sedang dalam pemeliharaan oleh Administrator. Silakan coba beberapa saat lagi.">{{ old('maintenance_message', $config->maintenance_message) }}</textarea>
                        </div>

                        <div class="text-end">
                            <button type="submit" class="btn btn-primary px-4 fw-semibold">Simpan Konfigurasi</button>
                        </div>
                    </div>
                </div>
            </form>
        </div>

        <!-- TAB 5: ROLE ACCESS MATRIX -->
        <div class="tab-pane fade {{ $activeTab === 'role-access' ? 'show active' : '' }}" id="tab-role-access" role="tabpanel">
            <form method="GET" action="{{ route('v1.auth-config.index') }}" class="row g-3 align-items-end mb-4">
                <input type="hidden" name="tab" value="role-access">
                <div class="col-md-4">
                    <label for="user_group_uid" class="form-label small fw-semibold">Pilih User Group</label>
                    <select id="user_group_uid" name="user_group_uid" data-auto-submit="true" class="form-select">
                        @foreach($groups as $group)
                            <option value="{{ $group->uid }}" @selected($selectedGroup?->uid === $group->uid)>{{ $group->user_group }}</option>
                        @endforeach
                    </select>
                </div>
            </form>

            @if($selectedGroup)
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
                                @php
                                    $acc = $accessMap->get($menu->uid);
                                    $caps = $menuCapabilities[$menu->menu_code] ?? ['access' => true, 'create' => true, 'read' => true, 'update' => true, 'delete' => true];
                                @endphp
                                <tr>
                                    <td class="fw-semibold">{{ $menu->menu_name }} <span class="text-muted small font-monospace">({{ $menu->menu_code }})</span></td>
                                    <td class="text-center">
                                        <input type="checkbox" switch name="permissions[{{ $menu->uid }}][can_access]" value="1" @checked($caps['access'] && $acc?->can_access) @disabled(! $caps['access'])>
                                    </td>
                                    <td class="text-center">
                                        <input type="checkbox" switch class="{{ ! $caps['create'] ? 'opacity-25' : '' }}" name="permissions[{{ $menu->uid }}][can_create]" value="1" @checked($caps['create'] && $acc?->can_create) @disabled(! $caps['create']) title="{{ ! $caps['create'] ? 'Tidak tersedia pada menu ini' : '' }}">
                                    </td>
                                    <td class="text-center">
                                        <input type="checkbox" switch class="{{ ! $caps['read'] ? 'opacity-25' : '' }}" name="permissions[{{ $menu->uid }}][can_read]" value="1" @checked($caps['read'] && $acc?->can_read) @disabled(! $caps['read']) title="{{ ! $caps['read'] ? 'Tidak tersedia pada menu ini' : '' }}">
                                    </td>
                                    <td class="text-center">
                                        <input type="checkbox" switch class="{{ ! $caps['update'] ? 'opacity-25' : '' }}" name="permissions[{{ $menu->uid }}][can_update]" value="1" @checked($caps['update'] && $acc?->can_update) @disabled(! $caps['update']) title="{{ ! $caps['update'] ? 'Tidak tersedia pada menu ini' : '' }}">
                                    </td>
                                    <td class="text-center">
                                        <input type="checkbox" switch class="{{ ! $caps['delete'] ? 'opacity-25' : '' }}" name="permissions[{{ $menu->uid }}][can_delete]" value="1" @checked($caps['delete'] && $acc?->can_delete) @disabled(! $caps['delete']) title="{{ ! $caps['delete'] ? 'Tidak tersedia pada menu ini' : '' }}">
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="text-end">
                    <button type="submit" class="btn btn-primary px-4 fw-semibold">Save Permissions</button>
                </div>
            </form>
            @endif
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script nonce="{{ $cspNonce ?? '' }}">
(function () {
    const csrf = document.querySelector('meta[name="csrf-token"]').content;
    const activeTabInput = document.getElementById('active_tab_input');
    const configFormWrapper = document.getElementById('config-form-wrapper');

    document.querySelectorAll('#generalConfigTabs button[data-bs-toggle="tab"]').forEach((btn) => {
        btn.addEventListener('shown.bs.tab', (e) => {
            const target = e.target.getAttribute('data-bs-target') || '';
            const tabName = target.replace('#tab-', '');
            if (activeTabInput && tabName !== 'role-access') {
                activeTabInput.value = tabName;
            }
            if (configFormWrapper) {
                configFormWrapper.classList.toggle('show', tabName !== 'role-access');
                configFormWrapper.classList.toggle('active', tabName !== 'role-access');
            }
        });
    });

    async function runConnectionTest(url, payload, resultElId, btnEl) {
        const resultEl = document.getElementById(resultElId);
        const origText = btnEl.textContent;
        btnEl.disabled = true;
        btnEl.textContent = 'Menguji...';
        try {
            const res = await fetch(url, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                body: JSON.stringify(payload)
            });
            const data = await res.json();
            resultEl.textContent = data.message || (res.ok ? 'Koneksi berhasil.' : 'Koneksi gagal.');
            resultEl.className = 'alert small mb-3 ' + (res.ok ? 'alert-success' : 'alert-danger');
        } catch (err) {
            resultEl.textContent = 'Error jaringan: ' + err.message;
            resultEl.className = 'alert alert-danger small mb-3';
        } finally {
            btnEl.disabled = false;
            btnEl.textContent = origText;
        }
    }

    document.getElementById('btn-test-minio')?.addEventListener('click', function () {
        runConnectionTest('{{ route('v1.auth-config.test-minio') }}', {
            minio_endpoint: document.getElementById('minio_endpoint').value,
            minio_region: document.getElementById('minio_region').value,
            minio_bucket: document.getElementById('minio_bucket').value,
            minio_access_key: document.getElementById('minio_access_key').value,
            minio_secret_key: document.getElementById('minio_secret_key').value,
        }, 'minio-test-result', this);
    });

    document.getElementById('btn-test-email')?.addEventListener('click', function () {
        runConnectionTest('{{ route('v1.auth-config.test-email') }}', {
            mail_host: document.getElementById('mail_host').value,
            mail_port: document.getElementById('mail_port').value,
            mail_encryption: document.getElementById('mail_encryption').value,
            mail_username: document.getElementById('mail_username').value,
            mail_password: document.getElementById('mail_password').value,
            mail_from_address: document.getElementById('mail_from_address').value,
            mail_from_name: document.getElementById('mail_from_name').value,
            test_email: document.getElementById('test_email_target').value,
        }, 'email-test-result', this);
    });

    document.getElementById('btn-test-wa')?.addEventListener('click', function () {
        runConnectionTest('{{ route('v1.auth-config.test-wa') }}', {
            wa_api_url: document.getElementById('wa_api_url').value,
            wa_api_token: document.getElementById('wa_api_token').value,
            test_wa: document.getElementById('test_wa_target').value,
        }, 'wa-test-result', this);
    });
})();
</script>
@endpush
