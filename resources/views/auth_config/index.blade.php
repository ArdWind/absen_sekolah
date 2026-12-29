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
                        @php $minioSource = old('minio_source', $config->minio_source ?? 'env'); @endphp
                        <div class="p-3 border rounded bg-light mb-3">
                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                                <div>
                                    <div class="fw-semibold small">Sumber Konfigurasi MinIO</div>
                                    <div class="text-muted" style="font-size:.8rem;">Default menggunakan <code>.env</code> server. Ubah ke Database jika ingin override manual.</div>
                                </div>
                                <div class="btn-group btn-group-sm" role="group" aria-label="Sumber Konfigurasi MinIO">
                                    <input type="radio" class="btn-check" name="minio_source" id="minio_source_env" value="env" @checked($minioSource === 'env')>
                                    <label class="btn btn-outline-primary fw-semibold" for="minio_source_env">Dari .env (Default)</label>
                                    <input type="radio" class="btn-check" name="minio_source" id="minio_source_db" value="db" @checked($minioSource === 'db')>
                                    <label class="btn btn-outline-primary fw-semibold" for="minio_source_db">Dari Database</label>
                                </div>
                            </div>
                        </div>

                        <div id="minio-env-preview" class="alert alert-info small mb-3 {{ $minioSource === 'env' ? '' : 'd-none' }}">
                            <div class="fw-semibold mb-1">Menggunakan Konfigurasi <code>.env</code> Aktif:</div>
                            <div class="row g-2">
                                <div class="col-md-4"><strong>Endpoint:</strong> <code>{{ $envMinio['endpoint'] }}</code></div>
                                <div class="col-md-2"><strong>Region:</strong> <code>{{ $envMinio['region'] }}</code></div>
                                <div class="col-md-3"><strong>Bucket:</strong> <code>{{ $envMinio['bucket'] }}</code></div>
                                <div class="col-md-3"><strong>Access Key:</strong> <code>{{ $envMinio['key'] ?: '-' }}</code> (Secret: {{ $envMinio['has_secret'] ? 'Tersimpan' : 'Kosong' }})</div>
                            </div>
                        </div>

                        <div id="minio-db-fields" class="{{ $minioSource === 'db' ? '' : 'd-none' }}">
                            <div class="row g-3 mb-3">
                                <div class="col-md-6">
                                    <label for="minio_endpoint" class="form-label small fw-semibold">MinIO Endpoint URL</label>
                                    <input id="minio_endpoint" name="minio_endpoint" type="url" class="form-control" value="{{ old('minio_endpoint', $config->minio_endpoint ?? $envMinio['endpoint']) }}" placeholder="http://minio:9000">
                                </div>
                                <div class="col-md-3">
                                    <label for="minio_region" class="form-label small fw-semibold">Region</label>
                                    <input id="minio_region" name="minio_region" type="text" class="form-control" value="{{ old('minio_region', $config->minio_region ?? $envMinio['region']) }}">
                                </div>
                                <div class="col-md-3">
                                    <label for="minio_bucket" class="form-label small fw-semibold">Bucket</label>
                                    <input id="minio_bucket" name="minio_bucket" type="text" class="form-control" value="{{ old('minio_bucket', $config->minio_bucket ?? $envMinio['bucket']) }}">
                                </div>
                                <div class="col-md-6">
                                    <label for="minio_access_key" class="form-label small fw-semibold">Access Key</label>
                                    <input id="minio_access_key" name="minio_access_key" type="text" class="form-control" value="{{ old('minio_access_key', $config->minio_access_key ?? $envMinio['key']) }}">
                                </div>
                                <div class="col-md-6">
                                    <label for="minio_secret_key" class="form-label small fw-semibold">Secret Key</label>
                                    <input id="minio_secret_key" name="minio_secret_key" type="password" class="form-control" value="" placeholder="Kosongkan jika tidak mengubah secret">
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="d-inline-flex align-items-center gap-2 small fw-semibold">
                                    <input type="checkbox" switch name="minio_use_path_style" value="1" @checked($config->minio_use_path_style ?? true)>
                                    Use Path Style Endpoint
                                </label>
                            </div>
                        </div>

                        <div id="minio-test-result" class="alert d-none small mb-3"></div>

                        <div class="d-flex flex-wrap justify-content-between gap-2 mb-4">
                            <button id="btn-test-minio" type="button" class="btn btn-outline-dark fw-semibold">Cek Koneksi MinIO</button>
                            <button type="submit" class="btn btn-primary px-4 fw-semibold">Simpan Konfigurasi</button>
                        </div>

                        <hr class="my-4">

                        <!-- MINIO FILE BROWSER & BACKUP -->
                        <div class="border rounded p-3 bg-light">
                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                                <div>
                                    <h6 class="fw-bold mb-0">Browser File &amp; Backup MinIO</h6>
                                    <div id="minio-browser-meta" class="text-muted small">Memuat isi bucket...</div>
                                </div>
                                <div class="d-flex flex-wrap gap-2">
                                    <button id="btn-minio-up" type="button" class="btn btn-sm btn-outline-secondary d-none">Naik Folder</button>
                                    <button id="btn-minio-refresh" type="button" class="btn btn-sm btn-outline-dark">Muat Ulang</button>
                                    <a id="btn-minio-backup" href="{{ route('v1.auth-config.minio.backup') }}" class="btn btn-sm btn-success fw-semibold">Download Backup (.zip)</a>
                                </div>
                            </div>

                            <div id="minio-browser-error" class="alert alert-warning small d-none mb-2"></div>

                            <div class="table-responsive bg-white rounded border">
                                <table class="table table-sm table-hover align-middle mb-0">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Nama Folder / File</th>
                                            <th style="width:120px;">Ukuran</th>
                                            <th style="width:160px;">Diubah</th>
                                            <th class="text-end" style="width:170px;">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody id="minio-browser-body">
                                        <tr><td colspan="4" class="text-center text-muted py-3">Klik "Muat Ulang" atau tunggu memuat...</td></tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <!-- TAB 3: EMAIL SMTP -->
                    <div class="tab-pane fade {{ $activeTab === 'email' ? 'show active' : '' }}" id="tab-email" role="tabpanel">
                        @php $mailSource = old('mail_source', $config->mail_source ?? 'env'); @endphp
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-3">
                            <label class="d-flex align-items-center justify-content-between p-3 border rounded bg-light" style="min-width:290px;">
                                <span class="fw-semibold small">Aktifkan Notifikasi Email</span>
                                <input type="checkbox" switch name="is_notif_email" value="1" @checked($config->is_notif_email)>
                            </label>

                            <div class="p-3 border rounded bg-light flex-grow-1">
                                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                                    <div>
                                        <div class="fw-semibold small">Sumber Konfigurasi Email (SMTP)</div>
                                        <div class="text-muted" style="font-size:.8rem;">Default menggunakan <code>.env</code> server.</div>
                                    </div>
                                    <div class="btn-group btn-group-sm" role="group" aria-label="Sumber Konfigurasi Email">
                                        <input type="radio" class="btn-check" name="mail_source" id="mail_source_env" value="env" @checked($mailSource === 'env')>
                                        <label class="btn btn-outline-primary fw-semibold" for="mail_source_env">Dari .env (Default)</label>
                                        <input type="radio" class="btn-check" name="mail_source" id="mail_source_db" value="db" @checked($mailSource === 'db')>
                                        <label class="btn btn-outline-primary fw-semibold" for="mail_source_db">Dari Database</label>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div id="mail-env-preview" class="alert alert-info small mb-3 {{ $mailSource === 'env' ? '' : 'd-none' }}">
                            <div class="fw-semibold mb-1">Menggunakan Konfigurasi SMTP <code>.env</code> Aktif:</div>
                            <div class="row g-2">
                                <div class="col-md-4"><strong>Host:</strong> <code>{{ $envMail['host'] }}:{{ $envMail['port'] }}</code></div>
                                <div class="col-md-4"><strong>Username:</strong> <code>{{ $envMail['username'] ?: '-' }}</code> ({{ $envMail['has_password'] ? 'Password tersimpan' : 'Tanpa password' }})</div>
                                <div class="col-md-4"><strong>From:</strong> <code>{{ $envMail['from_address'] }}</code></div>
                            </div>
                        </div>

                        <div id="mail-db-fields" class="{{ $mailSource === 'db' ? '' : 'd-none' }}">
                            <div class="row g-3 mb-3">
                                <div class="col-md-5">
                                    <label for="mail_host" class="form-label small fw-semibold">SMTP Host</label>
                                    <input id="mail_host" name="mail_host" type="text" class="form-control" value="{{ old('mail_host', $config->mail_host ?? $envMail['host']) }}" placeholder="mailpit atau smtp.gmail.com">
                                </div>
                                <div class="col-md-3">
                                    <label for="mail_port" class="form-label small fw-semibold">SMTP Port</label>
                                    <input id="mail_port" name="mail_port" type="number" class="form-control" value="{{ old('mail_port', $config->mail_port ?? $envMail['port']) }}">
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
                                    <input id="mail_password" name="mail_password" type="password" class="form-control" value="" placeholder="Kosongkan jika tidak mengubah password">
                                </div>
                                <div class="col-md-6">
                                    <label for="mail_from_address" class="form-label small fw-semibold">From Email</label>
                                    <input id="mail_from_address" name="mail_from_address" type="email" class="form-control" value="{{ old('mail_from_address', $config->mail_from_address ?? $envMail['from_address']) }}">
                                </div>
                                <div class="col-md-6">
                                    <label for="mail_from_name" class="form-label small fw-semibold">From Name</label>
                                    <input id="mail_from_name" name="mail_from_name" type="text" class="form-control" value="{{ old('mail_from_name', $config->mail_from_name ?? $envMail['from_name']) }}">
                                </div>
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
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
                            <label class="d-flex align-items-center justify-content-between p-3 border rounded bg-light" style="min-width:300px;">
                                <span class="fw-semibold small">Aktifkan Notifikasi WhatsApp</span>
                                <input type="checkbox" switch name="is_notif_wa" value="1" @checked($config->is_notif_wa)>
                            </label>
                            <button type="submit" class="btn btn-primary px-4 fw-semibold">Simpan Konfigurasi</button>
                        </div>

                        <!-- GOWA-STYLE DEVICES PANEL -->
                        <div class="border rounded p-3 mb-4" style="background:#0f172a;color:#e2e8f0;">
                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                                <div>
                                    <h6 class="fw-bold mb-0 text-white">Devices</h6>
                                    <div class="small" style="color:#94a3b8;">Akun WhatsApp yang terhubung ke server absensi</div>
                                </div>
                                <div class="d-flex flex-wrap gap-2">
                                    <button id="btn-wa-status" type="button" class="btn btn-sm btn-outline-light">Muat Ulang</button>
                                    <button id="btn-wa-qr" type="button" class="btn btn-sm btn-info text-dark fw-semibold">+ Tambah / Hubungkan Device</button>
                                </div>
                            </div>

                            <div id="gowa-device-list" class="row g-3 mb-2">
                                <div class="col-12">
                                    <div class="p-4 rounded border text-center small" style="border-color:#334155 !important;color:#94a3b8;">
                                        Memeriksa perangkat WhatsApp...
                                    </div>
                                </div>
                            </div>

                            <div id="gowa-qr-box" class="d-none mt-3 text-center bg-white text-dark rounded p-3">
                                <div class="small fw-semibold mb-2">Scan QR Code ini melalui WhatsApp &rarr; Perangkat Tertaut:</div>
                                <img id="gowa-qr-img" src="" alt="QR Code WhatsApp" class="border rounded p-2 bg-white" style="max-width:240px;">
                                <div id="gowa-qr-hint" class="text-muted small mt-2"></div>
                            </div>
                        </div>

                        <!-- TEST KIRIM WA -->
                        <div class="row g-2 align-items-end mb-3 p-3 rounded border bg-light">
                            <div class="col-md-8">
                                <label for="test_wa_target" class="form-label small fw-semibold">Nomor WA Tujuan Test</label>
                                <input id="test_wa_target" type="text" class="form-control form-control-sm" value="6281234567890" placeholder="62812...">
                            </div>
                            <div class="col-md-4">
                                <button id="btn-test-wa" type="button" class="btn btn-sm btn-outline-dark w-100 fw-semibold">Test Kirim WA</button>
                            </div>
                        </div>
                        <div id="wa-test-result" class="alert d-none small mb-3"></div>

                        <!-- OPTIONAL ADVANCED OVERRIDE -->
                        <details class="mt-3">
                            <summary class="small text-muted fw-semibold" style="cursor:pointer;">Pengaturan Gateway Lanjutan (Opsional &mdash; default dari .env)</summary>
                            <div class="row g-3 mt-2 p-3 border rounded bg-light">
                                <div class="col-md-6">
                                    <label for="wa_api_url" class="form-label small fw-semibold">Custom WA API URL</label>
                                    <input id="wa_api_url" name="wa_api_url" type="url" class="form-control form-control-sm" value="{{ old('wa_api_url', $config->wa_api_url) }}" placeholder="Kosongkan untuk pakai .env ({{ config('services.wa.url') }})">
                                </div>
                                <div class="col-md-6">
                                    <label for="wa_api_token" class="form-label small fw-semibold">Custom WA API Token / Basic Auth</label>
                                    <input id="wa_api_token" name="wa_api_token" type="text" class="form-control form-control-sm" value="{{ old('wa_api_token', $config->wa_api_token) }}" placeholder="Kosongkan untuk pakai .env">
                                </div>
                            </div>
                        </details>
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

                        <div class="text-end mb-4">
                            <button type="submit" class="btn btn-primary px-4 fw-semibold">Simpan Konfigurasi</button>
                        </div>

                        <hr class="my-4">

                        <!-- INTEGRATED GOWA DEVICE & QR PANEL -->
                        <div class="border rounded p-3 bg-light">
                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                                <div>
                                    <h6 class="fw-bold mb-0">Koneksi Perangkat WhatsApp (GoWA Terintegrasi)</h6>
                                    <div id="gowa-status-text" class="text-muted small">Klik "Muat Status" atau "Tampilkan QR" untuk menghubungkan WA langsung dari sini.</div>
                                </div>
                                <div class="d-flex flex-wrap gap-2">
                                    <button id="btn-wa-status" type="button" class="btn btn-sm btn-outline-dark">Muat Status</button>
                                    <button id="btn-wa-qr" type="button" class="btn btn-sm btn-success fw-semibold">Hubungkan / Tampilkan QR</button>
                                    <button id="btn-wa-logout" type="button" class="btn btn-sm btn-outline-danger d-none">Putuskan WA</button>
                                </div>
                            </div>

                            <div id="gowa-qr-box" class="d-none text-center bg-white border rounded p-3">
                                <div class="small fw-semibold mb-2">Scan QR Code ini melalui WhatsApp &rarr; Perangkat Tertaut:</div>
                                <img id="gowa-qr-img" src="" alt="QR Code WhatsApp" class="border rounded p-2 bg-white" style="max-width:240px;">
                                <div id="gowa-qr-hint" class="text-muted small mt-2"></div>
                            </div>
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
                                <th class="text-center">Read (Akses &amp; Lihat)</th>
                                <th class="text-center">Create</th>
                                <th class="text-center">Update</th>
                                <th class="text-center">Delete</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($menus as $menu)
                                @php
                                    $acc = $accessMap->get($menu->uid);
                                    $caps = $menuCapabilities[$menu->menu_code] ?? ['access' => true, 'create' => true, 'read' => true, 'update' => true, 'delete' => true];
                                    $canRead = ($caps['read'] || $caps['access']) && ($acc?->can_read || $acc?->can_access);
                                @endphp
                                <tr class="js-role-row">
                                    <td class="fw-semibold">{{ $menu->menu_name }} <span class="text-muted small font-monospace">({{ $menu->menu_code }})</span></td>
                                    <td class="text-center">
                                        <input type="checkbox" switch class="js-perm-read" name="permissions[{{ $menu->uid }}][can_read]" value="1" @checked($canRead) @disabled(! ($caps['read'] || $caps['access']))>
                                    </td>
                                    <td class="text-center">
                                        <input type="checkbox" switch class="js-perm-child {{ ! $caps['create'] ? 'opacity-25' : '' }}" name="permissions[{{ $menu->uid }}][can_create]" value="1" @checked($canRead && $caps['create'] && $acc?->can_create) @disabled(! $caps['create']) title="{{ ! $caps['create'] ? 'Tidak tersedia pada menu ini' : '' }}">
                                    </td>
                                    <td class="text-center">
                                        <input type="checkbox" switch class="js-perm-child {{ ! $caps['update'] ? 'opacity-25' : '' }}" name="permissions[{{ $menu->uid }}][can_update]" value="1" @checked($canRead && $caps['update'] && $acc?->can_update) @disabled(! $caps['update']) title="{{ ! $caps['update'] ? 'Tidak tersedia pada menu ini' : '' }}">
                                    </td>
                                    <td class="text-center">
                                        <input type="checkbox" switch class="js-perm-child {{ ! $caps['delete'] ? 'opacity-25' : '' }}" name="permissions[{{ $menu->uid }}][can_delete]" value="1" @checked($canRead && $caps['delete'] && $acc?->can_delete) @disabled(! $caps['delete']) title="{{ ! $caps['delete'] ? 'Tidak tersedia pada menu ini' : '' }}">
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

    document.querySelectorAll('input[name="minio_source"]').forEach(radio => {
        radio.addEventListener('change', function () {
            const isDb = this.value === 'db';
            document.getElementById('minio-env-preview')?.classList.toggle('d-none', isDb);
            document.getElementById('minio-db-fields')?.classList.toggle('d-none', !isDb);
        });
    });

    document.querySelectorAll('input[name="mail_source"]').forEach(radio => {
        radio.addEventListener('change', function () {
            const isDb = this.value === 'db';
            document.getElementById('mail-env-preview')?.classList.toggle('d-none', isDb);
            document.getElementById('mail-db-fields')?.classList.toggle('d-none', !isDb);
        });
    });

    document.getElementById('btn-test-minio')?.addEventListener('click', function () {
        const minioSource = document.querySelector('input[name="minio_source"]:checked')?.value || 'env';
        runConnectionTest('{{ route('v1.auth-config.test-minio') }}', {
            minio_source: minioSource,
            minio_endpoint: document.getElementById('minio_endpoint').value,
            minio_region: document.getElementById('minio_region').value,
            minio_bucket: document.getElementById('minio_bucket').value,
            minio_access_key: document.getElementById('minio_access_key').value,
            minio_secret_key: document.getElementById('minio_secret_key').value,
        }, 'minio-test-result', this);
    });

    document.getElementById('btn-test-email')?.addEventListener('click', function () {
        const mailSource = document.querySelector('input[name="mail_source"]:checked')?.value || 'env';
        runConnectionTest('{{ route('v1.auth-config.test-email') }}', {
            mail_source: mailSource,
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

    // MinIO File Browser
    let currentMinioPrefix = '';
    const minioListUrl = '{{ route('v1.auth-config.minio.list') }}';
    const minioViewUrl = '{{ route('v1.auth-config.minio.view') }}';
    const minioDownloadUrl = '{{ route('v1.auth-config.minio.download') }}';
    const minioBackupUrl = '{{ route('v1.auth-config.minio.backup') }}';

    function formatBytes(bytes) {
        if (!bytes) return '0 B';
        const k = 1024;
        const sizes = ['B', 'KB', 'MB', 'GB'];
        const i = Math.floor(Math.log(bytes) / Math.log(k));
        return parseFloat((bytes / Math.pow(k, i)).toFixed(1)) + ' ' + sizes[i];
    }

    async function loadMinioBrowser(prefix = '') {
        currentMinioPrefix = prefix;
        const tbody = document.getElementById('minio-browser-body');
        const meta = document.getElementById('minio-browser-meta');
        const errEl = document.getElementById('minio-browser-error');
        const upBtn = document.getElementById('btn-minio-up');
        const backupBtn = document.getElementById('btn-minio-backup');

        if (!tbody) return;
        errEl.classList.add('d-none');
        tbody.innerHTML = '<tr><td colspan="4" class="text-center text-muted py-3">Memuat...</td></tr>';
        upBtn?.classList.toggle('d-none', !prefix);
        if (backupBtn) {
            backupBtn.href = minioBackupUrl + (prefix ? ('?prefix=' + encodeURIComponent(prefix)) : '');
        }

        try {
            const res = await fetch(minioListUrl + '?prefix=' + encodeURIComponent(prefix), {
                headers: { 'Accept': 'application/json' }
            });
            const data = await res.json();
            if (!res.ok || !data.ok) {
                throw new Error(data.message || 'Gagal memuat bucket MinIO.');
            }

            meta.textContent = `Sumber: ${data.source} | Bucket: ${data.bucket} | Path: /${data.prefix}`;
            tbody.innerHTML = '';

            if (data.folders.length === 0 && data.files.length === 0) {
                const tr = document.createElement('tr');
                const td = document.createElement('td');
                td.colSpan = 4;
                td.className = 'text-center text-muted py-3';
                td.textContent = 'Folder ini masih kosong.';
                tr.appendChild(td);
                tbody.appendChild(tr);
                return;
            }

            data.folders.forEach(folder => {
                const tr = document.createElement('tr');
                const tdName = document.createElement('td');
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'btn btn-link btn-sm p-0 text-decoration-none fw-semibold';
                btn.textContent = '📁 ' + folder.name;
                btn.addEventListener('click', () => loadMinioBrowser(folder.prefix));
                tdName.appendChild(btn);

                const tdSize = document.createElement('td');
                tdSize.className = 'text-muted small';
                tdSize.textContent = 'Folder';

                const tdMod = document.createElement('td');
                tdMod.className = 'text-muted small';
                tdMod.textContent = '-';

                const tdAct = document.createElement('td');
                tdAct.className = 'text-end';
                const openBtn = document.createElement('button');
                openBtn.type = 'button';
                openBtn.className = 'btn btn-sm btn-outline-primary';
                openBtn.textContent = 'Buka';
                openBtn.addEventListener('click', () => loadMinioBrowser(folder.prefix));
                tdAct.appendChild(openBtn);

                tr.append(tdName, tdSize, tdMod, tdAct);
                tbody.appendChild(tr);
            });

            data.files.forEach(file => {
                const tr = document.createElement('tr');
                const tdName = document.createElement('td');
                tdName.className = 'small';
                tdName.textContent = '📄 ' + file.name;

                const tdSize = document.createElement('td');
                tdSize.className = 'text-muted small';
                tdSize.textContent = formatBytes(file.size);

                const tdMod = document.createElement('td');
                tdMod.className = 'text-muted small';
                tdMod.textContent = file.last_modified;

                const tdAct = document.createElement('td');
                tdAct.className = 'text-end d-flex justify-content-end gap-1';

                if (file.is_previewable) {
                    const viewLink = document.createElement('a');
                    viewLink.href = minioViewUrl + '?key=' + encodeURIComponent(file.key);
                    viewLink.target = '_blank';
                    viewLink.rel = 'noopener';
                    viewLink.className = 'btn btn-sm btn-outline-secondary';
                    viewLink.textContent = 'View';
                    tdAct.appendChild(viewLink);
                }

                const dlLink = document.createElement('a');
                dlLink.href = minioDownloadUrl + '?key=' + encodeURIComponent(file.key);
                dlLink.className = 'btn btn-sm btn-outline-primary';
                dlLink.textContent = 'Download';
                tdAct.appendChild(dlLink);

                tr.append(tdName, tdSize, tdMod, tdAct);
                tbody.appendChild(tr);
            });
        } catch (err) {
            meta.textContent = 'Tidak dapat terhubung ke MinIO';
            errEl.textContent = err.message;
            errEl.classList.remove('d-none');
            tbody.innerHTML = '<tr><td colspan="4" class="text-center text-muted py-3">Tidak ada data.</td></tr>';
        }
    }

    document.getElementById('btn-minio-refresh')?.addEventListener('click', () => loadMinioBrowser(currentMinioPrefix));
    document.getElementById('btn-minio-up')?.addEventListener('click', () => {
        const trimmed = currentMinioPrefix.replace(/\/+$/, '');
        const idx = trimmed.lastIndexOf('/');
        loadMinioBrowser(idx >= 0 ? trimmed.slice(0, idx + 1) : '');
    });

    if (document.getElementById('tab-minio')?.classList.contains('active')) {
        loadMinioBrowser('');
    }
    document.querySelector('[data-bs-target="#tab-minio"]')?.addEventListener('shown.bs.tab', () => {
        loadMinioBrowser(currentMinioPrefix);
    });

    document.getElementById('btn-test-wa')?.addEventListener('click', function () {
        runConnectionTest('{{ route('v1.auth-config.test-wa') }}', {
            wa_api_url: document.getElementById('wa_api_url').value,
            wa_api_token: document.getElementById('wa_api_token').value,
            test_wa: document.getElementById('test_wa_target').value,
        }, 'wa-test-result', this);
    });

    // Integrated GoWA Device Manager
    const waStatusUrl = '{{ route('v1.auth-config.wa.status') }}';
    const waQrUrl = '{{ route('v1.auth-config.wa.qr') }}';
    const waLogoutUrl = '{{ route('v1.auth-config.wa.logout') }}';

    function renderWaDevices(devices) {
        const listEl = document.getElementById('gowa-device-list');
        const qrBox = document.getElementById('gowa-qr-box');
        const topQrBtn = document.getElementById('btn-wa-qr');
        if (!listEl) return;
        listEl.innerHTML = '';

        if (!devices || devices.length === 0) {
            topQrBtn?.classList.remove('d-none');
            const col = document.createElement('div');
            col.className = 'col-12';
            col.innerHTML = '<div class="p-4 rounded border text-center small" style="border-color:#334155 !important;color:#94a3b8;">Belum ada device terhubung. Klik <strong>+ Hubungkan Device</strong> untuk scan QR WhatsApp.</div>';
            listEl.appendChild(col);
            return;
        }

        topQrBtn?.classList.add('d-none');
        const hasLoggedIn = devices.some(d => d.state === 'logged_in');
        if (hasLoggedIn) qrBox?.classList.add('d-none');

        devices.forEach(dev => {
            const isOnline = dev.state === 'logged_in';
            const col = document.createElement('div');
            col.className = 'col-md-6';

            const card = document.createElement('div');
            card.className = 'p-3 rounded border h-100 d-flex flex-column justify-content-between';
            card.style.cssText = 'background:#1e293b;border-color:#334155 !important;';

            const top = document.createElement('div');
            top.className = 'd-flex align-items-start justify-content-between gap-2 mb-2';

            const info = document.createElement('div');
            const title = document.createElement('div');
            title.className = 'fw-bold text-white';
            title.textContent = dev.display_name || dev.id || 'WhatsApp Device';

            const jid = document.createElement('div');
            jid.className = 'small font-monospace';
            jid.style.color = '#94a3b8';
            jid.textContent = dev.jid || (dev.phone_number ? dev.phone_number + '@s.whatsapp.net' : 'Belum login');

            const meta = document.createElement('div');
            meta.className = 'mt-2';
            meta.style.cssText = 'font-size:.78rem;color:#94a3b8;';
            meta.textContent = `ID: ${dev.id || '-'}`;

            info.append(title, jid, meta);

            const badge = document.createElement('span');
            badge.className = 'badge ' + (isOnline ? 'bg-success' : 'bg-warning text-dark');
            badge.textContent = isOnline ? 'Logged in' : (dev.state || 'Disconnected');

            top.append(info, badge);

            const footer = document.createElement('div');
            footer.className = 'pt-2 mt-2 border-top d-flex justify-content-between align-items-center';
            footer.style.borderColor = '#334155';

            const statusTag = document.createElement('span');
            statusTag.className = 'small';
            statusTag.style.color = isOnline ? '#34d399' : '#fbbf24';
            statusTag.textContent = isOnline ? 'Siap mengirim notifikasi' : 'Perlu scan QR';

            const actionBtn = document.createElement('button');
            actionBtn.type = 'button';
            if (isOnline) {
                actionBtn.className = 'btn btn-sm btn-outline-danger';
                actionBtn.textContent = 'Putuskan';
                actionBtn.addEventListener('click', async () => {
                    actionBtn.disabled = true;
                    const url = document.getElementById('wa_api_url')?.value || '';
                    const token = document.getElementById('wa_api_token')?.value || '';
                    await fetch(waLogoutUrl, {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                        body: JSON.stringify({ wa_api_url: url, wa_api_token: token, device_id: dev.id }),
                    });
                    await refreshWaDeviceStatus();
                });
            } else {
                actionBtn.className = 'btn btn-sm btn-success';
                actionBtn.textContent = 'Scan QR';
                actionBtn.addEventListener('click', () => document.getElementById('btn-wa-qr')?.click());
            }

            footer.append(statusTag, actionBtn);
            card.append(top, footer);
            col.appendChild(card);
            listEl.appendChild(col);
        });
    }

    async function refreshWaDeviceStatus() {
        const listEl = document.getElementById('gowa-device-list');
        const url = document.getElementById('wa_api_url')?.value || '';
        const token = document.getElementById('wa_api_token')?.value || '';
        if (!listEl) return;

        try {
            const qs = new URLSearchParams({ wa_api_url: url, wa_api_token: token }).toString();
            const res = await fetch(waStatusUrl + '?' + qs, { headers: { 'Accept': 'application/json' } });
            const data = await res.json();
            if (!res.ok || !data.ok) {
                throw new Error(data.message || 'Gagal memuat status GoWA.');
            }
            renderWaDevices(data.devices || []);
        } catch (err) {
            listEl.innerHTML = '';
            const col = document.createElement('div');
            col.className = 'col-12';
            const alert = document.createElement('div');
            alert.className = 'alert alert-warning small mb-0';
            alert.textContent = err.message;
            col.appendChild(alert);
            listEl.appendChild(col);
        }
    }

    document.getElementById('btn-wa-status')?.addEventListener('click', refreshWaDeviceStatus);

    document.getElementById('btn-wa-qr')?.addEventListener('click', async function () {
        const url = document.getElementById('wa_api_url')?.value || '';
        const token = document.getElementById('wa_api_token')?.value || '';
        const qrBox = document.getElementById('gowa-qr-box');
        const qrImg = document.getElementById('gowa-qr-img');
        const qrHint = document.getElementById('gowa-qr-hint');

        const origText = this.textContent;
        this.disabled = true;
        this.textContent = 'Memuat QR...';
        try {
            const res = await fetch(waQrUrl, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                body: JSON.stringify({ wa_api_url: url, wa_api_token: token }),
            });
            const data = await res.json();
            if (!res.ok || !data.ok) {
                throw new Error(data.message || 'Gagal meminta QR Code.');
            }
            if (data.already_connected) {
                qrBox?.classList.add('d-none');
                await refreshWaDeviceStatus();
                return;
            }
            if (!data.qr_data_uri) {
                throw new Error(data.message || 'Gambar QR Code tidak diterima dari GoWA.');
            }
            if (qrImg && qrBox) {
                qrImg.src = data.qr_data_uri;
                qrHint.textContent = `QR berlaku sekitar ${data.qr_duration || 30} detik. Klik "Muat Ulang" setelah berhasil scan.`;
                qrBox.classList.remove('d-none');
                await refreshWaDeviceStatus();
            }
        } catch (err) {
            const errBox = document.getElementById('wa-test-result');
            if (errBox) {
                errBox.textContent = err.message;
                errBox.className = 'alert alert-danger small mb-3';
            }
        } finally {
            this.disabled = false;
            this.textContent = origText;
        }
    });

    if (document.getElementById('tab-whatsapp')?.classList.contains('active')) {
        refreshWaDeviceStatus();
    }
    document.querySelector('[data-bs-target="#tab-whatsapp"]')?.addEventListener('shown.bs.tab', refreshWaDeviceStatus);

    // Role Access: Read controls visibility/access; Create/Update/Delete require Read
    document.querySelectorAll('.js-role-row').forEach(row => {
        const readCb = row.querySelector('.js-perm-read');
        const childCbs = row.querySelectorAll('.js-perm-child');
        readCb?.addEventListener('change', () => {
            if (!readCb.checked) {
                childCbs.forEach(cb => { cb.checked = false; });
            }
        });
        childCbs.forEach(cb => {
            cb.addEventListener('change', () => {
                if (cb.checked && readCb && !readCb.disabled) {
                    readCb.checked = true;
                }
            });
        });
    });
})();
</script>
@endpush
