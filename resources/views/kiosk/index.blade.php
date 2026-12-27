<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="manifest" href="{{ asset('manifest.json') }}">
    <title>Sistem Absensi Sekolah — SMK My School</title>
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/modern-ui.css') }}">
    <style>
        body { background: #0f172a; color: #f8fafc; min-height: 100vh; }
        .kiosk-header { background: #1d2940; border-bottom: 1px solid rgba(255,255,255,.12); }
        .kiosk-card { background: #1e293b; border: 1px solid rgba(255,255,255,.1); border-radius: 18px; }

        /* Camera Stage (portrait & near-fullscreen viewport fit for phone/tablet) */
        .kiosk-stage {
            position: relative;
            width: 100%;
            height: calc(100dvh - 145px);
            min-height: 460px;
            max-height: 860px;
            background: #020617;
            border-radius: 14px;
            overflow: hidden;
            border: 1px solid rgba(255,255,255,.12);
            cursor: pointer;
        }
        @media (min-width: 992px) {
            .kiosk-stage {
                height: calc(100dvh - 155px);
                min-height: 520px;
            }
        }
        #panel-register .kiosk-stage {
            height: auto;
            min-height: 320px;
            max-height: 520px;
            aspect-ratio: 4 / 3;
        }
        .kiosk-video {
            width: 100%;
            height: 100%;
            object-fit: contain;
            transform: scaleX(-1);
            display: block;
        }
        .kiosk-status-pill {
            position: absolute;
            top: 14px;
            left: 14px;
            z-index: 3;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 6px 14px;
            border-radius: 999px;
            background: rgba(15, 23, 42, 0.78);
            backdrop-filter: blur(6px);
            border: 1px solid rgba(255,255,255,.14);
            font-size: 0.82rem;
            font-weight: 600;
            color: #f8fafc;
        }
        .kiosk-dot {
            width: 9px;
            height: 9px;
            border-radius: 50%;
            background: #22c55e;
            box-shadow: 0 0 0 0 rgba(34, 197, 94, 0.7);
            animation: kioskPulse 1.8s infinite;
        }
        @keyframes kioskPulse {
            0% { box-shadow: 0 0 0 0 rgba(34, 197, 94, 0.7); }
            70% { box-shadow: 0 0 0 8px rgba(34, 197, 94, 0); }
            100% { box-shadow: 0 0 0 0 rgba(34, 197, 94, 0); }
        }
        .kiosk-guide-wrap {
            position: absolute;
            inset: 0;
            pointer-events: none;
            z-index: 2;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .kiosk-face-oval {
            width: min(56%, 260px);
            aspect-ratio: 3 / 4;
            border: 3px dashed rgba(56, 189, 248, 0.8);
            border-radius: 50%;
            box-shadow: 0 0 0 9999px rgba(2, 6, 23, 0.28);
            transition: border-color 0.2s ease, box-shadow 0.2s ease, transform 0.2s ease;
            position: relative;
        }
        @media (min-width: 992px) {
            .kiosk-face-oval {
                width: min(44%, 250px);
            }
        }
        .kiosk-face-oval.no-face-border {
            border-color: transparent;
            box-shadow: none;
        }
        .kiosk-face-oval.is-aligned {
            border-style: solid;
            border-color: #22c55e;
            box-shadow: 0 0 0 9999px rgba(2, 6, 23, 0.35), 0 0 18px rgba(34, 197, 94, 0.55);
            transform: scale(1.02);
        }
        .kiosk-qr-box {
            position: absolute;
            inset: 20% 8%;
            border-radius: 12px;
            pointer-events: none;
        }
        .kiosk-qr-box::before,
        .kiosk-qr-box::after,
        .kiosk-qr-inner::before,
        .kiosk-qr-inner::after {
            content: '';
            position: absolute;
            width: 26px;
            height: 26px;
            border-color: rgba(250, 204, 21, 0.9);
            border-style: solid;
        }
        /* Real pill toggle switch (no checkmark) */
        .kiosk-pill-switch {
            appearance: none;
            -webkit-appearance: none;
            position: relative;
            width: 50px;
            height: 26px;
            border-radius: 999px;
            background: #475569;
            border: 1px solid rgba(255,255,255,.18);
            cursor: pointer;
            transition: background-color 0.2s ease, box-shadow 0.2s ease;
            flex-shrink: 0;
        }
        .kiosk-pill-switch::before {
            content: '';
            position: absolute;
            top: 2px;
            left: 2px;
            width: 20px;
            height: 20px;
            border-radius: 50%;
            background: #f8fafc;
            box-shadow: 0 1px 4px rgba(0,0,0,0.4);
            transition: transform 0.2s ease;
        }
        .kiosk-pill-switch:checked {
            background: #16a34a;
            box-shadow: 0 0 12px rgba(34, 197, 94, 0.45);
        }
        .kiosk-pill-switch:checked::before {
            transform: translateX(24px);
        }
        .kiosk-switch-label {
            font-size: 0.85rem;
            font-weight: 700;
            color: #64748b;
            transition: color 0.2s ease, text-shadow 0.2s ease;
            user-select: none;
        }
        .kiosk-switch-label.is-active-on {
            color: #4ade80;
            text-shadow: 0 0 10px rgba(74, 222, 128, 0.45);
        }
        .kiosk-switch-label.is-active-off {
            color: #f8fafc;
            text-shadow: 0 0 8px rgba(248, 250, 252, 0.35);
        }
        .kiosk-qr-box::before { top: 0; left: 0; border-width: 3px 0 0 3px; border-top-left-radius: 6px; }
        .kiosk-qr-box::after { top: 0; right: 0; border-width: 3px 3px 0 0; border-top-right-radius: 6px; }
        .kiosk-qr-inner { position: relative; width: 100%; height: 100%; }
        .kiosk-qr-inner::before { bottom: 0; left: 0; border-width: 0 0 3px 3px; border-bottom-left-radius: 6px; }
        .kiosk-qr-inner::after { bottom: 0; right: 0; border-width: 0 3px 3px 0; border-bottom-right-radius: 6px; }

        .kiosk-bottom-hint {
            position: absolute;
            bottom: 14px;
            left: 50%;
            transform: translateX(-50%);
            z-index: 3;
            padding: 7px 16px;
            border-radius: 999px;
            background: rgba(15, 23, 42, 0.8);
            backdrop-filter: blur(6px);
            border: 1px solid rgba(255,255,255,.14);
            font-size: 0.82rem;
            color: #e2e8f0;
            white-space: nowrap;
            max-width: 92%;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        /* Processing & Result Overlays */
        .kiosk-overlay {
            position: absolute;
            inset: 0;
            z-index: 10;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
            padding: 24px;
            background: rgba(15, 23, 42, 0.94);
            backdrop-filter: blur(8px);
        }
        .kiosk-overlay.state-success {
            background: linear-gradient(145deg, rgba(6, 78, 59, 0.96), rgba(4, 120, 87, 0.96));
        }
        .kiosk-overlay.state-error {
            background: linear-gradient(145deg, rgba(127, 29, 29, 0.96), rgba(153, 27, 27, 0.96));
        }
        .kiosk-spinner {
            width: 64px;
            height: 64px;
            border-radius: 50%;
            border: 5px solid rgba(56, 189, 248, 0.22);
            border-top-color: #38bdf8;
            animation: kioskSpin 0.85s linear infinite;
            margin-bottom: 18px;
        }
        @keyframes kioskSpin { to { transform: rotate(360deg); } }
        .kiosk-result-icon {
            width: 74px;
            height: 74px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2.2rem;
            font-weight: 800;
            margin-bottom: 14px;
            background: rgba(255, 255, 255, 0.16);
            color: #ffffff;
        }
        .kiosk-countdown-bar {
            width: 180px;
            height: 4px;
            border-radius: 999px;
            background: rgba(255,255,255,0.22);
            overflow: hidden;
            margin-top: 16px;
        }
        .kiosk-countdown-fill {
            height: 100%;
            width: 100%;
            background: #ffffff;
            transform-origin: left center;
        }

        /* Clean PIN Dialog */
        #dialog-pin {
            max-width: min(92vw, 24rem);
            border: 1px solid #cbd5e1;
            border-radius: 16px;
            overflow: hidden;
        }
        #dialog-pin::backdrop {
            background: rgba(2, 6, 23, 0.72);
            backdrop-filter: blur(5px);
        }
        .pin-input-box {
            letter-spacing: 0.45em;
            font-size: 1.4rem;
            font-weight: 700;
            padding: 0.65rem 1rem;
            border-radius: 10px;
        }

        /* History Table on Dark Kiosk Theme */
        .kiosk-history-wrap {
            max-height: 300px;
            overflow: auto;
            border-radius: 12px;
            border: 1px solid rgba(255,255,255,.1);
            background: #0f172a;
        }
        .kiosk-history-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.875rem;
            color: #e2e8f0;
        }
        .kiosk-history-table thead th {
            position: sticky;
            top: 0;
            background: #17253d;
            color: #94a3b8;
            font-weight: 600;
            text-transform: uppercase;
            font-size: 0.74rem;
            letter-spacing: 0.04em;
            padding: 0.7rem 1rem;
            border-bottom: 1px solid rgba(255,255,255,.1);
            white-space: nowrap;
        }
        .kiosk-history-table tbody td {
            padding: 0.7rem 1rem;
            border-bottom: 1px solid rgba(255,255,255,.06);
            white-space: nowrap;
        }
        .kiosk-history-table tbody tr:last-child td { border-bottom: 0; }

        /* Hidden Kiosk Control Drawer */
        /* Right-side Kiosk Control Drawer */
        #kiosk-drawer .Drawer-scroller {
            grid-template-columns: 100% var(--drawer-width);
        }
        #kiosk-drawer .Drawer-scroller::before {
            content: '';
            scroll-snap-align: start;
        }
        #kiosk-drawer .Drawer-scroller::after {
            content: none;
        }
        #kiosk-drawer .Drawer-sheet {
            scroll-snap-align: end;
        }
        @supports (animation-timeline: scroll()) {
            @keyframes fade-kiosk-drawer-backdrop {
                0% { --drawer-backdrop: 0; }
                100% { --drawer-backdrop: 1; }
            }
            #kiosk-drawer {
                animation-name: fade-kiosk-drawer-backdrop;
            }
        }
        .kiosk-drawer-section {
            padding: 1rem 1.25rem;
            border-bottom: 1px solid rgba(255,255,255,.1);
        }
        .kiosk-drawer-label {
            font-size: 0.72rem;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: #94a3b8;
            font-weight: 700;
            margin-bottom: 0.65rem;
        }
    </style>
</head>
<body class="d-flex flex-column">

    <header class="kiosk-header px-4 py-3 d-flex justify-content-between align-items-center gap-3">
        <div class="d-flex align-items-center gap-3">
            <img src="{{ asset('assets/logo.png') }}" alt="Logo SMK My School" style="width:42px;">
            <div>
                <h1 class="h6 fw-bold text-white mb-0">SMK My School — Sistem Absensi Sekolah</h1>
                <p class="small text-light opacity-75 mb-0">
                    Perangkat: {{ auth()->user()->nama_lengkap }} | <span id="live-clock" class="font-monospace text-info"></span>
                </p>
            </div>
        </div>
        <button type="button" id="drawer-open" class="btn btn-sm btn-outline-light d-flex align-items-center px-2 py-2"
                aria-label="Menu Kontrol Absensi" aria-expanded="false" aria-controls="kiosk-drawer">
            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
            </svg>
        </button>
    </header>

    <!-- Hidden Control Drawer (Sidebar) -->
    <dialog class="Drawer" id="kiosk-drawer" aria-label="Menu Kontrol Absensi">
        <div class="Drawer-scroller">
            <nav class="Drawer-sheet">
                <div class="d-flex justify-content-between align-items-center p-3 border-bottom border-secondary border-opacity-25">
                    <div>
                        <div class="fw-bold text-white">Kontrol Absensi</div>
                        <div class="small text-light opacity-75">{{ auth()->user()->nama_lengkap }}</div>
                    </div>
                    <button type="button" id="drawer-close" class="btn-close btn-close-white" aria-label="Tutup menu" autofocus></button>
                </div>

                <div class="kiosk-drawer-section">
                    <div class="kiosk-drawer-label">Mode Operasi</div>
                    <div class="d-grid gap-2">
                        <button type="button" id="btn-online-mode" class="btn btn-primary fw-semibold text-start">
                            Online Mode (Absensi)
                        </button>
                        <button type="button" id="btn-register-mode" class="btn btn-outline-light fw-semibold text-start">
                            Register Mode
                        </button>
                    </div>
                </div>

                <div class="kiosk-drawer-section">
                    <div class="kiosk-drawer-label">Metode Pemindaian</div>
                    <div class="d-grid gap-2">
                        <label for="opt-method-face" class="d-flex align-items-center justify-content-between gap-2 small text-white" style="cursor:pointer;">
                            <span>Face Recognition</span>
                            <input id="opt-method-face" type="checkbox" class="form-check-input mt-0">
                        </label>
                        <label for="opt-method-qr" class="d-flex align-items-center justify-content-between gap-2 small text-white" style="cursor:pointer;">
                            <span>QR</span>
                            <input id="opt-method-qr" type="checkbox" class="form-check-input mt-0">
                        </label>
                        <label for="opt-method-emoney" class="d-flex align-items-center justify-content-between gap-2 small text-white" style="cursor:pointer;">
                            <span>ID Card</span>
                            <input id="opt-method-emoney" type="checkbox" class="form-check-input mt-0">
                        </label>
                        <label for="opt-method-finger" class="d-flex align-items-center justify-content-between gap-2 small text-secondary opacity-50" style="cursor:not-allowed;">
                            <span>Fingerprint (Coming Soon)</span>
                            <input id="opt-method-finger" type="checkbox" class="form-check-input mt-0" disabled>
                        </label>
                    </div>
                </div>

                <div class="kiosk-drawer-section">
                    <div class="kiosk-drawer-label">Keamanan Biometrik</div>
                    <label for="toggle-liveness" class="d-flex justify-content-between align-items-center gap-2 text-white small" style="cursor:pointer;">
                        <span>Deteksi Liveness (Anti-Foto)</span>
                        <input id="toggle-liveness" type="checkbox" switch checked>
                    </label>
                </div>

                <div class="kiosk-drawer-section">
                    <div class="kiosk-drawer-label">Opsi Pemindaian</div>
                    <label for="toggle-qr-manual" class="d-flex justify-content-between align-items-center gap-2 text-white small" style="cursor:pointer;">
                        <span>Input Manual QR</span>
                        <input id="toggle-qr-manual" type="checkbox" switch>
                    </label>
                </div>

                <div class="kiosk-drawer-section border-bottom-0 mt-auto d-grid gap-2">
                    <button type="button" id="btn-apply-drawer-settings" class="btn btn-success w-100 fw-semibold">
                        Apply Setting
                    </button>
                    @if(auth()->user()->isAdmin())
                        <a href="{{ route('v1.dashboard') }}" class="btn btn-outline-info w-100 fw-semibold">
                            Kembali ke Dashboard Admin
                        </a>
                    @endif
                    <button type="button" id="btn-kiosk-logout" class="btn btn-outline-danger w-100 fw-semibold">
                        Keluar Halaman Absensi
                    </button>
                </div>
            </nav>
        </div>
    </dialog>

    <main class="container-fluid px-2 px-md-4 py-2 py-md-3 flex-grow-1">
        <!-- ONLINE MODE -->
        <section id="panel-online">
            <div class="row g-3 align-items-stretch">
                <div class="col-12">
                    <div class="kiosk-card p-2 p-md-3 d-flex flex-column">
                        <div class="d-flex justify-content-between align-items-center gap-2 mb-2 px-1">
                            <div class="d-flex align-items-center gap-2">
                                <span id="standby-status-badge" class="badge bg-success">Standby</span>
                                <span id="standby-status-hint" class="small text-light opacity-75 d-none d-sm-inline">Kamera aktif memindai</span>
                            </div>
                            <label for="toggle-camera-standby" class="d-flex align-items-center gap-2 mb-0" style="cursor:pointer;">
                                <span id="label-switch-off" class="kiosk-switch-label">Nonaktif</span>
                                <input id="toggle-camera-standby" type="checkbox" class="kiosk-pill-switch" checked aria-label="Switch Kamera Standby atau Nonaktif">
                                <span id="label-switch-on" class="kiosk-switch-label is-active-on">Standby</span>
                            </label>
                        </div>

                        <div id="kiosk-stage" class="kiosk-stage" title="Ketuk layar untuk memindai manual">
                            <video id="kiosk-video" autoplay playsinline muted class="kiosk-video"></video>
                            <canvas id="kiosk-canvas" class="d-none"></canvas>
                            <canvas id="motion-canvas" width="64" height="48" class="d-none"></canvas>

                            <div id="camera-status" class="kiosk-status-pill">
                                <span class="kiosk-dot"></span>
                                <span id="camera-status-text">Mengaktifkan kamera...</span>
                            </div>

                            <div class="kiosk-guide-wrap">
                                <div id="kiosk-face-oval" class="kiosk-face-oval">
                                    <div id="kiosk-qr-box" class="kiosk-qr-box d-none">
                                        <div class="kiosk-qr-inner"></div>
                                    </div>
                                </div>
                            </div>

                            <div id="camera-hint" class="kiosk-bottom-hint">
                                Posisikan wajah di dalam oval atau QR di dalam kotak tengah
                            </div>

                            <!-- Standby Off / Camera Disabled Overlay -->
                            <div id="overlay-disabled" class="kiosk-overlay d-none">
                                <div class="kiosk-result-icon" style="background: rgba(148,163,184,0.18); color: #cbd5e1;">&#9208;</div>
                                <h2 class="h4 fw-bold text-white mb-2">Kamera Nonaktif</h2>
                                <p class="small text-light opacity-75 mb-0" style="max-width: 28rem;">
                                    Tekan tombol switch menjadi Standby untuk mulai scan.
                                </p>
                            </div>

                            <!-- Processing Overlay (camera paused) -->
                            <div id="overlay-processing" class="kiosk-overlay d-none">
                                <div class="kiosk-spinner" aria-hidden="true"></div>
                                <h2 id="processing-title" class="h4 fw-bold text-white mb-1">Memproses Presensi...</h2>
                                <p id="processing-subtitle" class="small text-light opacity-75 mb-0">Mohon tunggu sebentar</p>
                            </div>

                            <!-- Result Overlay (Success / Failed) -->
                            <div id="overlay-result" class="kiosk-overlay d-none" aria-live="polite">
                                <div id="result-icon" class="kiosk-result-icon">&#10003;</div>
                                <h2 id="result-title" class="h3 fw-bold text-white mb-1">Absen Berhasil!</h2>
                                <p id="result-subtitle" class="fs-5 text-white mb-2">Selamat Datang</p>
                                <p id="result-meta" class="small text-light opacity-75 mb-0"></p>
                                <div class="kiosk-countdown-bar">
                                    <div id="result-countdown-fill" class="kiosk-countdown-fill"></div>
                                </div>
                            </div>
                        </div>

                        <div id="qr-manual-box" class="d-none mt-3">
                            <form id="form-qr-manual" class="d-flex gap-2">
                                <input id="qr-input" type="text" class="form-control bg-dark text-white border-secondary" placeholder="Scanner Barcode/QR USB atau ketik kode QR...">
                                <button type="submit" class="btn btn-success fw-semibold px-3">Kirim QR</button>
                                <button type="button" id="btn-toggle-qr-cam" class="btn btn-outline-success fw-semibold px-3">QR Cam: ON</button>
                            </form>
                        </div>

                        <div id="camera-bottom-actions" class="mt-2 d-flex flex-wrap justify-content-between align-items-center gap-2">
                            <div id="emoney-manual-box" class="d-none">
                                <div class="d-flex flex-wrap gap-2 align-items-center">
                                    <button type="button" id="btn-activate-nfc" class="btn btn-sm btn-outline-info fw-semibold px-3 d-none">Aktifkan NFC HP</button>
                                </div>
                                <div id="nfc-status-text" class="small text-info mt-1 d-none"></div>
                            </div>
                            <div class="ms-auto">
                                <button type="button" id="btn-scan-face" class="d-none btn btn-sm btn-outline-info fw-semibold px-3">Scan Manual</button>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-12">
                    <div class="kiosk-card p-4 d-flex flex-column justify-content-between">
                        <div>
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h2 class="h6 fw-bold text-white mb-0">Status Mesin Absensi</h2>
                                <span id="gate-state-badge" class="badge bg-success">STANDBY</span>
                            </div>

                            <div id="scan-result-box" class="p-3 rounded-3 mb-3" style="background: rgba(15, 23, 42, 0.7); border: 1px solid rgba(255,255,255,.08);">
                                <div class="fw-semibold text-white mb-1" id="panel-status-title">Siap Memindai</div>
                                <div class="small text-light opacity-75" id="panel-status-desc">
                                    Posisikan wajah di dalam oval tengah atau arahkan QR ke kotak panduan.
                                </div>
                            </div>

                            <div class="mb-0">
                                <div class="small text-light opacity-75 mb-2">Metode Aktif</div>
                                <div id="active-methods-badges" class="d-flex flex-wrap gap-2 small"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- LIVE HISTORY TABLE -->
            <div class="kiosk-card p-4 mt-4">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                    <div>
                        <h2 class="h6 fw-bold text-white mb-0">Riwayat Pemindaian Hari Ini</h2>
                        <p class="small text-light opacity-75 mb-0">Catatan otomatis percobaan absensi yang berhasil maupun gagal.</p>
                    </div>
                    <span id="history-count-badge" class="badge bg-secondary">0 Data</span>
                </div>

                <div class="kiosk-history-wrap">
                    <table class="kiosk-history-table">
                        <thead>
                            <tr>
                                <th>Waktu</th>
                                <th>Status</th>
                                <th>Nama / Identitas</th>
                                <th>Metode</th>
                                <th>Keterangan</th>
                            </tr>
                        </thead>
                        <tbody id="kiosk-history-body"></tbody>
                    </table>
                </div>
            </div>
        </section>

        <!-- REGISTER MODE -->
        <section id="panel-register" class="d-none">
            <div class="kiosk-card p-4 mb-4">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                    <div>
                        <h2 class="h5 fw-bold text-white mb-0">Register Mode — Pendaftaran Biometrik &amp; QR</h2>
                        <p class="small text-light opacity-75 mb-0">Daftarkan wajah/QR atau uji pembacaan kamera tanpa mencatat absensi.</p>
                    </div>
                    <div class="d-flex flex-wrap gap-2 align-items-center">
                        <div class="btn-group btn-group-sm" role="group" aria-label="Mode Kamera Register">
                            <button type="button" id="btn-cam-mode-register" class="btn btn-primary fw-semibold">Mode Register</button>
                            <button type="button" id="btn-cam-mode-testing" class="btn btn-outline-light fw-semibold">Mode Testing</button>
                        </div>
                        <button type="button" id="btn-back-online" class="btn btn-sm btn-outline-info fw-semibold">
                            Kembali ke Online Mode
                        </button>
                    </div>
                </div>
                <div id="reg-search-section">
                    <div class="d-flex gap-2 mb-3">
                        <input id="reg-search" type="text" class="form-control bg-dark text-white border-secondary" placeholder="Cari Nomor Induk atau Nama Lengkap...">
                        <button id="btn-reg-search" type="button" class="btn btn-primary fw-semibold">Cari</button>
                    </div>
                    <div id="reg-search-hint" class="small text-light opacity-75">
                        Ketik nama lengkap atau nomor induk lalu klik Cari.
                    </div>
                    <div id="reg-table-wrap" class="kiosk-history-wrap d-none mt-2">
                        <table class="kiosk-history-table">
                            <thead>
                                <tr>
                                    <th>Aksi</th>
                                    <th>Status Wajah</th>
                                    <th>Nomor Induk</th>
                                    <th>Nama Lengkap</th>
                                    <th>Grup / Kelas</th>
                                </tr>
                            </thead>
                            <tbody id="reg-user-tbody"></tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="row g-4 align-items-stretch">
                <div class="col-lg-7">
                    <div class="kiosk-card p-3 h-100">
                        <div class="kiosk-stage" style="cursor:default;">
                            <video id="reg-video" autoplay playsinline muted class="kiosk-video"></video>
                            <div class="kiosk-status-pill">
                                <span class="kiosk-dot"></span>
                                <span id="reg-cam-status-label">Kamera Registrasi</span>
                            </div>
                            <div class="kiosk-guide-wrap">
                                <div id="reg-face-oval" class="kiosk-face-oval">
                                    <div id="reg-qr-box" class="kiosk-qr-box d-none">
                                        <div class="kiosk-qr-inner"></div>
                                    </div>
                                </div>
                            </div>
                            <div id="reg-cam-hint" class="kiosk-bottom-hint">
                                Posisikan wajah calon pendaftar tepat di dalam oval tengah
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-5">
                    <div id="reg-selected-card" class="kiosk-card p-4 h-100 d-flex flex-column justify-content-between">
                        <div>
                            <div class="d-flex justify-content-between align-items-start gap-2 mb-3">
                                <div>
                                    <h3 id="reg-user-name" class="h5 fw-bold text-white mb-1">Belum ada user dipilih</h3>
                                    <p id="reg-user-meta" class="small text-light opacity-75 mb-0">Pilih user dari tabel pencarian di atas terlebih dahulu.</p>
                                </div>
                                <div class="d-flex flex-column align-items-end gap-1">
                                    <span id="reg-face-badge" class="badge bg-secondary">-</span>
                                    <span id="reg-emoney-badge" class="badge bg-secondary">-</span>
                                </div>
                            </div>

                            <div id="reg-feedback-box" class="alert alert-secondary small d-none mb-3"></div>
                        </div>

                        <div id="reg-actions-wrap" class="d-none d-grid gap-2">
                            <button type="button" id="btn-reg-face" class="d-none btn btn-primary fw-semibold py-2">
                                Ambil Sampel Wajah dari Kamera
                            </button>
                            <button type="button" id="btn-reg-qr" class="d-none btn btn-success fw-semibold py-2">
                                Regenerate QR ID Baru
                            </button>
                            <div id="reg-emoney-box" class="d-none border border-info border-opacity-50 rounded p-2 mt-1">
                                <label for="reg-emoney-uid" class="form-label small text-info fw-semibold mb-1">Daftarkan ID Card</label>
                                <div class="input-group input-group-sm mb-2">
                                    <input id="reg-emoney-uid" type="password" autocomplete="off" class="form-control bg-dark text-white border-secondary" placeholder="Tap ID Card atau scan di reader...">
                                    <button type="button" id="btn-tap-nfc-reg" class="btn btn-outline-info d-none">Tap NFC</button>
                                </div>
                                <button type="button" id="btn-reg-emoney" class="btn btn-info text-dark fw-semibold w-100 btn-sm py-2">
                                    Simpan ID Card
                                </button>
                            </div>
                            <span id="badge-finger-soon" class="d-none badge bg-secondary py-2 px-3">
                                Fingerprint: Coming Soon
                            </span>
                            <span id="badge-emoney-soon" class="d-none badge bg-secondary py-2 px-3">
                                ID Card: Nonaktif
                            </span>
                        </div>
                    </div>

                    <div id="reg-testing-card" class="kiosk-card p-4 h-100 d-none flex-column justify-content-between">
                        <div>
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h3 class="h5 fw-bold text-white mb-0">Mode Testing Kamera</h3>
                                <span class="badge bg-warning text-dark">Tanpa Catat Absen</span>
                            </div>
                            <p class="small text-light opacity-75 mb-3">
                                Uji apakah wajah atau QR ID sudah terbaca sistem. Arahkan QR ke kotak tengah atau klik tombol uji wajah.
                            </p>
                            <div id="test-result-box" class="alert alert-secondary small mb-3">
                                Siap menguji pembacaan wajah dan QR.
                            </div>
                        </div>
                        <div class="d-grid gap-2">
                            <button type="button" id="btn-test-face" class="btn btn-primary fw-semibold py-2">
                                Test Scan Wajah Sekarang
                            </button>
                            <div class="input-group">
                                <input id="test-qr-input" type="text" class="form-control bg-dark text-white border-secondary" placeholder="Atau tempel kode QR untuk uji...">
                                <button type="button" id="btn-test-qr" class="btn btn-success fw-semibold">Uji QR</button>
                            </div>
                            <div id="test-emoney-group" class="input-group d-none">
                                <input id="test-emoney-input" type="password" autocomplete="off" class="form-control bg-dark text-white border-secondary" placeholder="Tap ID Card / scan untuk uji...">
                                <button type="button" id="btn-test-emoney" class="btn btn-info text-dark fw-semibold">Uji ID Card</button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <!-- Clean PIN Dialog -->
    <dialog id="dialog-pin" aria-labelledby="pin-dialog-title">
        <div class="dialog-header">
            <h1 id="pin-dialog-title" class="h6 fw-bold text-dark mb-0">Verifikasi PIN Administrator</h1>
            <button type="button" id="btn-close-pin" command="close" commandfor="dialog-pin" class="btn-close" aria-label="Tutup"></button>
        </div>
        <form id="form-pin">
            <div class="dialog-body">
                <p class="small text-secondary mb-3">Masukkan PIN 6 digit perangkat untuk membuka mode ini.</p>
                <input id="pin-input" type="password" inputmode="numeric" maxlength="12" autocomplete="off" required autofocus class="form-control text-center pin-input-box">
                <p id="pin-error" class="small text-danger fw-semibold d-none mt-2 mb-0"></p>
            </div>
            <div class="dialog-footer">
                <button type="button" id="btn-cancel-pin" command="close" commandfor="dialog-pin" class="btn btn-outline-secondary">Batal</button>
                <button type="submit" class="btn btn-primary fw-semibold px-4">Verifikasi</button>
            </div>
        </form>
    </dialog>

    <form id="kiosk-logout-form" method="POST" action="{{ route('logout') }}" class="d-none">@csrf</form>

    <div id="toast-region" class="toast-region" role="region" aria-label="Notifikasi"></div>
    <p class="visually-hidden">Pengumuman pembaca layar</p>
    <div id="toast-live-fallback" class="visually-hidden" aria-live="polite"></div>

    <script src="{{ asset('vendor/jsQR.min.js') }}" nonce="{{ $cspNonce ?? '' }}"></script>
    <script src="{{ asset('js/modern-ui.js') }}" nonce="{{ $cspNonce ?? '' }}"></script>
    <script nonce="{{ $cspNonce ?? '' }}">
        const csrf = document.querySelector('meta[name="csrf-token"]').content;
        const initialMode = @json($initialMode ?? 'online');
        const initialHistory = @json($recentHistory ?? []);
        const historyStorageKey = 'kiosk_scan_history_' + new Date().toISOString().slice(0, 10);

        let serverConfig = { is_face_active: true, is_qr_active: true, is_finger_active: false };
        let deviceConfig = { ...serverConfig };
        let selectedMethods = (() => {
            try {
                const raw = JSON.parse(localStorage.getItem('kiosk_scan_methods') || 'null');
                if (raw && typeof raw === 'object') {
                    return {
                        face: raw.face !== false,
                        qr: raw.qr !== false,
                        emoney: raw.emoney !== false,
                    };
                }
            } catch (_) {}
            return { face: true, qr: true, emoney: true };
        })();
        let pendingSettingsDraft = null;
        let livenessEnabled = localStorage.getItem('kiosk_liveness_enabled') !== 'false';
        let qrManualEnabled = localStorage.getItem('kiosk_qr_manual_enabled') === 'true';
        let drawerPinVerified = false;
        let cameraStandby = true;
        let cameraLoopsStarted = false;

        let cameraStream = null;
        let pendingPinAction = null;
        let selectedUserUid = null;
        let qrCamActive = true;
        let pendingQrForMulti = null;
        let currentMode = 'online';
        let regSubMode = 'register'; // 'register' | 'testing'
        let lastTestQrAt = 0;

        // Gate state machine: 'standby' | 'processing' | 'result' | 'paused'
        let gateState = 'standby';
        let faceDetector = ('FaceDetector' in window) ? new window.FaceDetector({ fastMode: true, maxDetectedFaces: 1 }) : null;
        let alignedTicks = 0;
        let lastAutoAttemptAt = 0;
        let resultResetTimer = null;
        let activeScanController = null;
        let pinSubmitting = false;
        let isCheckingPosition = false;
        let lastPosCheckAt = 0;
        let prevCenterPixels = null;
        let lastFaceSeenAt = 0;

        setInterval(() => {
            document.getElementById('live-clock').textContent = new Date().toLocaleTimeString('id-ID');
        }, 1000);

        // Hidden Right-Side Kiosk Drawer (Navigation Drawer guidance)
        const drawer = document.getElementById('kiosk-drawer');
        const openDrawerBtn = document.getElementById('drawer-open');
        const closeDrawerBtn = document.getElementById('drawer-close');
        const drawerScroller = drawer?.querySelector('.Drawer-scroller');
        const drawerSheet = drawer?.querySelector('.Drawer-sheet');

        async function openKioskDrawer() {
            if (!drawer) return;
            syncDrawerInputs();
            drawer.showModal();
            drawerScroller.scrollTo({ left: 0, behavior: 'instant' });
            await new Promise(r => requestAnimationFrame(() => requestAnimationFrame(r)));
            drawerScroller.scrollTo({ left: drawerSheet.offsetWidth, behavior: 'auto' });
        }

        function closeKioskDrawer() {
            if (!drawer || !drawer.open) return;
            drawerScroller.scrollTo({ left: 0, behavior: 'auto' });
        }

        if (drawer && drawerSheet && drawerScroller) {
            const visibleThreshold = 1 / Math.max(1, window.innerWidth);
            const drawerObserver = new IntersectionObserver((entries) => {
                const entry = entries.at(-1);
                if (entry.intersectionRatio < visibleThreshold && drawer.open) {
                    drawer.close();
                    drawerPinVerified = false;
                    openDrawerBtn?.setAttribute('aria-expanded', 'false');
                }
                if (entry.intersectionRatio === 1) {
                    openDrawerBtn?.setAttribute('aria-expanded', 'true');
                }
            }, { root: drawer, threshold: [visibleThreshold, 1] });
            drawerObserver.observe(drawerSheet);

            if (!CSS.supports('animation-timeline: scroll()')) {
                drawerScroller.addEventListener('scroll', () => {
                    const ratio = drawerScroller.scrollLeft / Math.max(1, drawerSheet.offsetWidth);
                    drawer.style.setProperty('--drawer-backdrop', String(ratio));
                });
            }

            openDrawerBtn?.addEventListener('click', () => {
                if (drawerPinVerified) {
                    openKioskDrawer();
                } else {
                    requestPinAction('open-drawer');
                }
            });
            closeDrawerBtn?.addEventListener('click', closeKioskDrawer);
            drawer.addEventListener('click', (e) => {
                if (!drawerSheet.contains(e.target)) closeKioskDrawer();
            });
            drawer.addEventListener('cancel', (e) => {
                if (e.cancelable) {
                    e.preventDefault();
                    closeKioskDrawer();
                }
            });
        }

        // History management
        function loadHistory() {
            let saved = [];
            try {
                saved = JSON.parse(sessionStorage.getItem(historyStorageKey) || '[]');
            } catch (_) {
                saved = [];
            }
            const merged = [...saved];
            initialHistory.forEach(item => {
                const exists = merged.some(m => m.time === item.time && m.nomer_induk === item.nomer_induk && m.ok === item.ok);
                if (!exists) merged.push(item);
            });
            return merged.slice(0, 20);
        }

        let scanHistory = loadHistory();

        function pushHistory(entry) {
            scanHistory.unshift(entry);
            scanHistory = scanHistory.slice(0, 20);
            try {
                sessionStorage.setItem(historyStorageKey, JSON.stringify(scanHistory));
            } catch (_) {}
            renderHistory();
        }

        function renderHistory() {
            const tbody = document.getElementById('kiosk-history-body');
            const badge = document.getElementById('history-count-badge');
            badge.textContent = scanHistory.length + ' Data';
            tbody.innerHTML = '';

            if (scanHistory.length === 0) {
                const tr = document.createElement('tr');
                tr.innerHTML = '<td colspan="5" class="text-center text-secondary py-4">Belum ada riwayat pemindaian hari ini.</td>';
                tbody.appendChild(tr);
                return;
            }

            scanHistory.forEach(item => {
                const tr = document.createElement('tr');
                const statusBadge = item.ok
                    ? '<span class="badge bg-success">Berhasil</span>'
                    : '<span class="badge bg-danger">Gagal</span>';
                const identity = item.nomer_induk && item.nomer_induk !== '-'
                    ? `${escapeHtml(item.nama)} <span class="text-secondary">(${escapeHtml(item.nomer_induk)})</span>`
                    : escapeHtml(item.nama);

                tr.innerHTML = `
                    <td class="font-monospace">${escapeHtml(item.time)}</td>
                    <td>${statusBadge}</td>
                    <td class="fw-semibold">${identity}</td>
                    <td><span class="badge bg-dark border border-secondary">${escapeHtml(item.metode)}</span></td>
                    <td class="text-light opacity-75">${escapeHtml(item.keterangan)}</td>
                `;
                tbody.appendChild(tr);
            });
        }

        function escapeHtml(str) {
            return String(str ?? '').replace(/[&<>"']/g, s => ({
                '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
            }[s]));
        }

        let nfcReader = null;
        let nfcActive = false;

        function normalizeNfcUid(serial) {
            return String(serial ?? '').trim().toUpperCase();
        }

        function syncDrawerInputs() {
            const mFace = document.getElementById('opt-method-face');
            const mQr = document.getElementById('opt-method-qr');
            const mEmoney = document.getElementById('opt-method-emoney');
            if (mFace) mFace.checked = selectedMethods.face;
            if (mQr) mQr.checked = selectedMethods.qr;
            if (mEmoney) mEmoney.checked = selectedMethods.emoney;
            const livToggle = document.getElementById('toggle-liveness');
            if (livToggle) livToggle.checked = livenessEnabled;
            const qrManToggle = document.getElementById('toggle-qr-manual');
            if (qrManToggle) qrManToggle.checked = qrManualEnabled;
        }

        function applyScanPreferences() {
            deviceConfig = {
                ...serverConfig,
                is_face_active: Boolean(serverConfig.is_face_active) && selectedMethods.face,
                is_qr_active: Boolean(serverConfig.is_qr_active) && selectedMethods.qr,
                is_emoney_active: Boolean(serverConfig.is_emoney_active) && selectedMethods.emoney,
            };

            const badges = document.getElementById('active-methods-badges');
            badges.innerHTML = '';

            const oval = document.getElementById('kiosk-face-oval');
            const qrBox = document.getElementById('kiosk-qr-box');

            if (deviceConfig.is_face_active) {
                badges.innerHTML += '<span class="badge bg-primary">Face Recognition: ON</span>';
                badges.innerHTML += `<span class="badge ${livenessEnabled ? 'bg-info text-dark' : 'bg-warning text-dark'}">Liveness: ${livenessEnabled ? 'ON' : 'OFF'}</span>`;
                document.getElementById('btn-scan-face').classList.remove('d-none');
                oval?.classList.remove('no-face-border');
            } else {
                document.getElementById('btn-scan-face').classList.add('d-none');
                oval?.classList.add('no-face-border');
            }

            if (deviceConfig.is_qr_active) {
                badges.innerHTML += '<span class="badge bg-success">QR ID Card: ON</span>';
                document.getElementById('qr-manual-box')?.classList.toggle('d-none', !qrManualEnabled);
                qrBox?.classList.remove('d-none');
            } else {
                document.getElementById('qr-manual-box')?.classList.add('d-none');
                qrBox?.classList.add('d-none');
            }

            const emoneyBox = document.getElementById('emoney-manual-box');
            const testEmoneyGroup = document.getElementById('test-emoney-group');
            const nfcSupported = ('NDEFReader' in window);

            if (deviceConfig.is_emoney_active) {
                badges.innerHTML += '<span class="badge bg-info text-dark">ID Card: ON</span>';
                if (nfcSupported) {
                    emoneyBox?.classList.remove('d-none');
                    document.getElementById('btn-activate-nfc')?.classList.remove('d-none');
                } else {
                    emoneyBox?.classList.add('d-none');
                }
            } else {
                emoneyBox?.classList.add('d-none');
            }

            if (serverConfig.is_face_active) document.getElementById('btn-reg-face').classList.remove('d-none');
            if (serverConfig.is_qr_active) document.getElementById('btn-reg-qr').classList.remove('d-none');

            if (serverConfig.is_emoney_active) {
                document.getElementById('reg-emoney-box')?.classList.remove('d-none');
                document.getElementById('badge-emoney-soon')?.classList.add('d-none');
                testEmoneyGroup?.classList.remove('d-none');
                if (nfcSupported) {
                    document.getElementById('btn-tap-nfc-reg')?.classList.remove('d-none');
                }
            } else {
                document.getElementById('reg-emoney-box')?.classList.add('d-none');
                document.getElementById('badge-emoney-soon')?.classList.remove('d-none');
                testEmoneyGroup?.classList.add('d-none');
                badges.innerHTML += '<span class="badge bg-secondary">ID Card: OFF</span>';
            }

            badges.innerHTML += '<span class="badge bg-secondary">Fingerprint: Coming Soon</span>';
            document.getElementById('badge-finger-soon').classList.remove('d-none');

            syncDrawerInputs();
        }

        async function loadConfig() {
            const res = await fetch('/api/v1/device/config');
            if (res.ok) serverConfig = await res.json();
            applyScanPreferences();
        }

        async function startCamera() {
            const video = document.getElementById('kiosk-video');
            const regVideo = document.getElementById('reg-video');
            const statusText = document.getElementById('camera-status-text');
            try {
                if (!cameraStream) {
                    try {
                        cameraStream = await navigator.mediaDevices.getUserMedia({
                            video: { facingMode: 'user', width: { ideal: 640 }, height: { ideal: 480 } }
                        });
                    } catch (_) {
                        try {
                            cameraStream = await navigator.mediaDevices.getUserMedia({
                                video: { facingMode: 'user' }
                            });
                        } catch (__) {
                            cameraStream = await navigator.mediaDevices.getUserMedia({
                                video: true
                            });
                        }
                    }
                }
                video.srcObject = cameraStream;
                video.play().catch(() => {});
                if (currentMode === 'register' && regVideo) {
                    regVideo.srcObject = cameraStream;
                    regVideo.play().catch(() => {});
                }
                statusText.textContent = cameraStandby ? 'Kamera Aktif • Siap Scan' : 'Kamera Nonaktif';
                if (!cameraLoopsStarted) {
                    cameraLoopsStarted = true;
                    requestAnimationFrame(standbyLoop);
                    setInterval(autoFaceCheckTick, 450);
                }
            } catch (e) {
                statusText.textContent = 'Kamera tidak tersedia (' + e.message + ')';
            }
        }

        async function setCameraStandby(isStandby) {
            cameraStandby = Boolean(isStandby);
            const toggle = document.getElementById('toggle-camera-standby');
            if (toggle) toggle.checked = cameraStandby;

            const badge = document.getElementById('standby-status-badge');
            const hint = document.getElementById('standby-status-hint');
            const disabledOverlay = document.getElementById('overlay-disabled');
            const statusText = document.getElementById('camera-status-text');
            const dot = document.querySelector('#camera-status .kiosk-dot');
            const lblOff = document.getElementById('label-switch-off');
            const lblOn = document.getElementById('label-switch-on');

            if (lblOff) lblOff.classList.toggle('is-active-off', !cameraStandby);
            if (lblOn) lblOn.classList.toggle('is-active-on', cameraStandby);

            if (!cameraStandby) {
                gateState = 'paused';
                clearTimeout(resultResetTimer);
                activeScanController?.abort();
                pendingQrForMulti = null;
                stopCameraTracks();
                document.getElementById('overlay-processing')?.classList.add('d-none');
                document.getElementById('overlay-result')?.classList.add('d-none');
                disabledOverlay?.classList.remove('d-none');

                if (badge) { badge.textContent = 'Nonaktif'; badge.className = 'badge bg-secondary'; }
                if (hint) hint.textContent = 'Kamera dimatikan sementara';
                if (statusText) statusText.textContent = 'Kamera Nonaktif';
                if (dot) { dot.style.background = '#94a3b8'; dot.style.animation = 'none'; }

                const gateBadge = document.getElementById('gate-state-badge');
                if (gateBadge) { gateBadge.textContent = 'NONAKTIF'; gateBadge.className = 'badge bg-secondary'; }
                document.getElementById('panel-status-title').textContent = 'Kamera Nonaktif';
                document.getElementById('panel-status-desc').textContent = 'Tekan tombol switch menjadi Standby untuk mulai scan.';
            } else {
                disabledOverlay?.classList.add('d-none');
                if (badge) { badge.textContent = 'Standby'; badge.className = 'badge bg-success'; }
                if (hint) hint.textContent = 'Kamera aktif memindai';
                if (dot) { dot.style.background = '#22c55e'; dot.style.animation = ''; }
                await startCamera();
                returnToStandby();
            }
        }

        function captureFrameBase64(maxW = 400, quality = 0.72, videoEl = null) {
            const video = videoEl || document.getElementById('kiosk-video');
            const canvas = document.getElementById('kiosk-canvas');
            if (!video || !video.videoWidth) return null;
            const scale = Math.min(1, maxW / video.videoWidth);
            canvas.width = Math.round(video.videoWidth * scale);
            canvas.height = Math.round(video.videoHeight * scale);
            canvas.getContext('2d').drawImage(video, 0, 0, canvas.width, canvas.height);
            return canvas.toDataURL('image/jpeg', quality);
        }

        function enterProcessing(title, subtitle) {
            gateState = 'processing';
            const video = document.getElementById('kiosk-video');
            if (video && !video.paused) {
                try { video.pause(); } catch (_) {}
            }
            document.getElementById('processing-title').textContent = title || 'Memproses Presensi...';
            document.getElementById('processing-subtitle').textContent = subtitle || 'Mohon tunggu sebentar';
            document.getElementById('overlay-result').classList.add('d-none');
            document.getElementById('overlay-processing').classList.remove('d-none');

            const badge = document.getElementById('gate-state-badge');
            badge.textContent = 'MEMPROSES';
            badge.className = 'badge bg-info text-dark';
            document.getElementById('panel-status-title').textContent = title || 'Memproses...';
            document.getElementById('panel-status-desc').textContent = subtitle || 'Sedang memverifikasi identitas.';
        }

        function enterResult(ok, title, subtitle, meta, durationMs = 2000) {
            gateState = 'result';
            document.getElementById('overlay-processing').classList.add('d-none');

            const overlay = document.getElementById('overlay-result');
            overlay.className = 'kiosk-overlay ' + (ok ? 'state-success' : 'state-error');
            document.getElementById('result-icon').textContent = ok ? '✓' : '✕';
            document.getElementById('result-title').textContent = title;
            document.getElementById('result-subtitle').textContent = subtitle;
            document.getElementById('result-meta').textContent = meta || '';

            const fill = document.getElementById('result-countdown-fill');
            fill.style.transition = 'none';
            fill.style.transform = 'scaleX(1)';
            requestAnimationFrame(() => {
                fill.style.transition = `transform ${durationMs}ms linear`;
                fill.style.transform = 'scaleX(0)';
            });

            const badge = document.getElementById('gate-state-badge');
            badge.textContent = ok ? 'BERHASIL' : 'GAGAL';
            badge.className = 'badge ' + (ok ? 'bg-success' : 'bg-danger');
            document.getElementById('panel-status-title').textContent = title;
            document.getElementById('panel-status-desc').textContent = subtitle + (meta ? ' — ' + meta : '');

            clearTimeout(resultResetTimer);
            resultResetTimer = setTimeout(returnToStandby, durationMs);
        }

        function returnToStandby() {
            if (!cameraStandby) return;
            clearTimeout(resultResetTimer);
            document.getElementById('overlay-processing').classList.add('d-none');
            document.getElementById('overlay-result').classList.add('d-none');

            const video = document.getElementById('kiosk-video');
            if (video && video.srcObject && video.paused) {
                video.play().catch(() => {});
            }

            gateState = 'standby';
            lastAutoAttemptAt = Date.now() - 2300;
            alignedTicks = 0;
            document.getElementById('kiosk-face-oval')?.classList.remove('is-aligned');

            const badge = document.getElementById('gate-state-badge');
            badge.textContent = 'STANDBY';
            badge.className = 'badge bg-success';
            document.getElementById('panel-status-title').textContent = 'Siap Memindai';
            document.getElementById('panel-status-desc').textContent =
                'Posisikan wajah di dalam oval tengah atau arahkan QR ke kotak panduan.';
            document.getElementById('camera-hint').textContent = pendingQrForMulti
                ? `QR Terbaca (${pendingQrForMulti}) — posisikan wajah di oval tengah`
                : 'Posisikan wajah di dalam oval atau QR di dalam kotak tengah';
        }

        // QR standby loop (supports Online Mode + Register Testing Mode)
        let lastQrTick = 0;
        function standbyLoop(ts) {
            const allowOnlineQr = currentMode === 'online' && cameraStandby && gateState === 'standby' && deviceConfig.is_qr_active && qrCamActive;
            const allowTestingQr = currentMode === 'register' && regSubMode === 'testing' && Date.now() - lastTestQrAt > 2000;

            if ((allowOnlineQr || allowTestingQr) && typeof jsQR === 'function' && ts - lastQrTick > 180) {
                lastQrTick = ts;
                const video = allowTestingQr ? document.getElementById('reg-video') : document.getElementById('kiosk-video');
                const canvas = document.getElementById('kiosk-canvas');
                if (video && video.readyState === video.HAVE_ENOUGH_DATA && video.videoWidth > 0) {
                    canvas.width = video.videoWidth;
                    canvas.height = video.videoHeight;
                    const ctx = canvas.getContext('2d', { willReadFrequently: true });
                    ctx.drawImage(video, 0, 0, canvas.width, canvas.height);
                    const imgData = ctx.getImageData(0, 0, canvas.width, canvas.height);
                    const code = jsQR(imgData.data, imgData.width, imgData.height, { inversionAttempts: 'dontInvert' });
                    if (code && code.data && code.location) {
                        const loc = code.location;
                        const cx = ((loc.topLeftCorner.x + loc.bottomRightCorner.x) / 2) / canvas.width;
                        const cy = ((loc.topLeftCorner.y + loc.bottomRightCorner.y) / 2) / canvas.height;
                        const inGuideBox = cx >= 0.25 && cx <= 0.75 && cy >= 0.18 && cy <= 0.82;
                        if (allowTestingQr) {
                            if (inGuideBox) {
                                lastTestQrAt = Date.now();
                                runTestScan('qr', code.data.trim());
                            }
                        } else if (inGuideBox) {
                            document.getElementById('kiosk-face-oval')?.classList.add('is-aligned');
                            handleQrDetected(code.data.trim());
                        } else {
                            document.getElementById('camera-hint').textContent = 'Arahkan QR ID ke dalam kotak panduan di tengah';
                        }
                    }
                }
            }
            requestAnimationFrame(standbyLoop);
        }

        // Face auto-detection tick
        async function autoFaceCheckTick() {
            if (!cameraStandby || currentMode !== 'online' || gateState !== 'standby' || !deviceConfig.is_face_active) return;
            if (Date.now() - lastAutoAttemptAt < 3500) return;

            const video = document.getElementById('kiosk-video');
            if (!video || video.readyState < 2 || !video.videoWidth) return;

            const oval = document.getElementById('kiosk-face-oval');
            const hint = document.getElementById('camera-hint');

            if (faceDetector) {
                try {
                    const faces = await faceDetector.detect(video);
                    if (!faces || faces.length === 0) {
                        alignedTicks = 0;
                        oval?.classList.remove('is-aligned');
                        return;
                    }
                    const best = faces.reduce((a, b) => (b.boundingBox.width * b.boundingBox.height > a.boundingBox.width * a.boundingBox.height ? b : a));
                    const box = best.boundingBox;
                    const cx = (box.x + box.width / 2) / video.videoWidth;
                    const cy = (box.y + box.height / 2) / video.videoHeight;
                    const wRatio = box.width / video.videoWidth;
                    const isCentered = cx >= 0.30 && cx <= 0.70 && cy >= 0.16 && cy <= 0.84 && wRatio >= 0.16;

                    if (!isCentered) {
                        alignedTicks = 0;
                        oval?.classList.remove('is-aligned');
                        hint.textContent = wRatio < 0.16
                            ? 'Dekatkan wajah ke dalam oval panduan di tengah'
                            : 'Posisikan wajah tepat di dalam oval tengah';
                        return;
                    }

                    alignedTicks++;
                    oval?.classList.add('is-aligned');
                    hint.textContent = 'Posisi wajah pas — memindai...';
                    if (alignedTicks >= 2 || pendingQrForMulti) {
                        alignedTicks = 0;
                        await processFaceScan();
                    }
                } catch (_) {
                    faceDetector = null;
                }
                return;
            }

            if (isCheckingPosition || Date.now() - lastPosCheckAt < 700) return;

            const mCanvas = document.getElementById('motion-canvas');
            const mCtx = mCanvas.getContext('2d', { willReadFrequently: true });
            mCtx.drawImage(video, 0, 0, mCanvas.width, mCanvas.height);
            const full = mCtx.getImageData(0, 0, mCanvas.width, mCanvas.height).data;

            const centerPixels = [];
            let lumaSum = 0;
            let lumaSqSum = 0;
            for (let y = 8; y < 40; y += 2) {
                for (let x = 20; x < 44; x += 2) {
                    const idx = (y * 64 + x) * 4;
                    const luma = 0.299 * full[idx] + 0.587 * full[idx + 1] + 0.114 * full[idx + 2];
                    centerPixels.push(luma);
                    lumaSum += luma;
                    lumaSqSum += luma * luma;
                }
            }

            if (!prevCenterPixels) {
                prevCenterPixels = new Float32Array(centerPixels);
                return;
            }

            let diffSum = 0;
            for (let i = 0; i < centerPixels.length; i++) {
                diffSum += Math.abs(centerPixels[i] - prevCenterPixels[i]);
            }
            prevCenterPixels.set(centerPixels);

            const avgCenterDiff = diffSum / Math.max(1, centerPixels.length);
            const meanLuma = lumaSum / Math.max(1, centerPixels.length);
            const centerStdDev = Math.sqrt(Math.max(0, (lumaSqSum / Math.max(1, centerPixels.length)) - (meanLuma * meanLuma)));
            const recentlySawFace = (Date.now() - lastFaceSeenAt) < 5000;

            // Stay completely silent when room is empty & static (only probe when someone enters/moves or recently saw a face)
            if ((centerStdDev <= 15 || (avgCenterDiff < 7 && !recentlySawFace)) && !pendingQrForMulti) {
                alignedTicks = 0;
                oval?.classList.remove('is-aligned');
                return;
            }

            const probeFrame = captureFrameBase64(240, 0.6);
            if (!probeFrame) return;

            isCheckingPosition = true;
            lastPosCheckAt = Date.now();
            try {
                const res = await fetch('/api/v1/device/check-face-position', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                    body: JSON.stringify({ image_base64: probeFrame })
                });
                if (!res.ok || gateState !== 'standby' || currentMode !== 'online') return;
                const pos = await res.json();

                if (!pos.has_face) {
                    lastFaceSeenAt = 0;
                    alignedTicks = 0;
                    oval?.classList.remove('is-aligned');
                    hint.textContent = pendingQrForMulti
                        ? `QR Terbaca (${pendingQrForMulti}) — posisikan wajah di oval tengah`
                        : 'Posisikan wajah di dalam oval atau QR di dalam kotak tengah';
                    return;
                }

                lastFaceSeenAt = Date.now();

                if (!pos.centered) {
                    alignedTicks = 0;
                    oval?.classList.remove('is-aligned');
                    hint.textContent = pos.too_far
                        ? 'Dekatkan wajah ke dalam oval panduan di tengah'
                        : 'Posisikan wajah tepat di dalam oval tengah';
                    return;
                }

                oval?.classList.add('is-aligned');
                hint.textContent = 'Posisi wajah pas — memindai...';
                await processFaceScan();
            } catch (_) {
                // Ignore transient errors
            } finally {
                isCheckingPosition = false;
            }
        }

        async function handleQrDetected(idQr) {
            if (!idQr || gateState !== 'standby') return;

            if (deviceConfig.is_face_active && deviceConfig.is_qr_active) {
                pendingQrForMulti = idQr;
                document.getElementById('camera-hint').textContent = `QR Terbaca (${idQr}) — posisikan wajah di oval tengah`;
                showModernToast('QR terbaca. Posisikan wajah di oval untuk verifikasi.', 'info');
                return;
            }

            const nowStr = new Date().toLocaleTimeString('id-ID', { hour12: false });
            enterProcessing('Memproses QR ID...', 'Sedang mencocokkan kartu presensi');
            activeScanController?.abort();
            activeScanController = new AbortController();
            try {
                const res = await fetch('/api/v1/device/scan-qr', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                    body: JSON.stringify({ id_qr: idQr }),
                    signal: activeScanController.signal
                });
                const data = await res.json();
                handleScanResult(res.ok, data, 'QR', nowStr);
            } catch (e) {
                if (e.name === 'AbortError') return;
                handleScanResult(false, { message: 'Koneksi ke server gagal.' }, 'QR', nowStr);
            } finally {
                activeScanController = null;
            }
        }

        async function handleEmoneyDetected(uidCard) {
            const cardUid = normalizeNfcUid(uidCard);
            if (!cardUid || gateState !== 'standby') return;

            const nowStr = new Date().toLocaleTimeString('id-ID', { hour12: false });
            enterProcessing('Memproses E-Money / NFC...', 'Sedang mencocokkan kartu NFC');
            activeScanController?.abort();
            activeScanController = new AbortController();
            try {
                const res = await fetch('/api/v1/device/scan-emoney', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                    body: JSON.stringify({ id_emoney: cardUid }),
                    signal: activeScanController.signal
                });
                const data = await res.json();
                handleScanResult(res.ok, data, 'E-Money', nowStr);
            } catch (e) {
                if (e.name === 'AbortError') return;
                handleScanResult(false, { message: 'Koneksi ke server gagal.' }, 'E-Money', nowStr);
            } finally {
                activeScanController = null;
            }
        }

        async function startWebNfc() {
            if (!('NDEFReader' in window)) {
                showModernToast('Browser ini tidak mendukung Web NFC. Gunakan Chrome Android (HTTPS) atau NFC Reader USB.', 'warning');
                return;
            }
            if (nfcActive) {
                showModernToast('Pemindai NFC sudah aktif. Silakan tempelkan kartu E-Money ke belakang HP.', 'info');
                return;
            }
            try {
                nfcReader = new NDEFReader();
                await nfcReader.scan();
                nfcActive = true;
                const statusEl = document.getElementById('nfc-status-text');
                if (statusEl) {
                    statusEl.textContent = 'NFC Aktif: Tempelkan kartu E-Money ke sensor NFC perangkat.';
                    statusEl.classList.remove('d-none');
                }
                const btnAct = document.getElementById('btn-activate-nfc');
                if (btnAct) {
                    btnAct.textContent = 'NFC Aktif';
                    btnAct.classList.replace('btn-outline-info', 'btn-info');
                    btnAct.classList.add('text-dark');
                }
                showModernToast('NFC HP aktif! Tempelkan kartu E-Money untuk memindai.', 'success');

                nfcReader.addEventListener('reading', ({ serialNumber }) => {
                    const uid = normalizeNfcUid(serialNumber);
                    if (!uid) {
                        showModernToast('Kartu terbaca tanpa Serial Number (UID).', 'warning');
                        return;
                    }
                    if (currentMode === 'online') {
                        if (deviceConfig.is_emoney_active) {
                            handleEmoneyDetected(uid);
                        } else {
                            showModernToast('Metode E-Money sedang dinonaktifkan di Kiosk ini.', 'warning');
                        }
                    } else if (currentMode === 'register' && regSubMode === 'testing') {
                        const testInput = document.getElementById('test-emoney-input');
                        if (testInput) testInput.value = uid;
                        runTestScan('emoney', uid);
                    } else if (currentMode === 'register' && regSubMode === 'register') {
                        const regInput = document.getElementById('reg-emoney-uid');
                        if (regInput) regInput.value = uid;
                        showModernToast(`UID Kartu terbaca: ${uid}`, 'info');
                        if (selectedUserUid) {
                            submitRegisterEmoney(uid);
                        } else {
                            showModernToast('Pilih user terlebih dahulu lalu klik Simpan Kartu E-Money.', 'warning');
                        }
                    }
                });

                nfcReader.addEventListener('readingerror', () => {
                    showModernToast('Gagal membaca kartu NFC. Coba tempelkan ulang lebih mantap.', 'error');
                });
            } catch (err) {
                showModernToast('Izin NFC ditolak atau perangkat tidak mendukung NFC: ' + (err?.message || ''), 'error');
            }
        }

        async function captureBlinkBurst(videoEl, hintEl, ovalEl, requireChallengeState = false) {
            const frames = [];
            ovalEl?.classList.add('is-aligned');
            if (hintEl) {
                hintEl.textContent = 'KEDIPKAN MATA ANDA SEKARANG!';
                hintEl.style.background = 'rgba(234, 179, 8, 0.92)';
                hintEl.style.color = '#0f172a';
                hintEl.style.fontWeight = '700';
            }
            for (let i = 0; i < 8; i++) {
                await new Promise(r => setTimeout(r, 180));
                if (requireChallengeState && gateState !== 'challenge') break;
                const f = captureFrameBase64(400, 0.72, videoEl);
                if (f) frames.push(f);
            }
            if (hintEl) {
                hintEl.style.background = '';
                hintEl.style.color = '';
                hintEl.style.fontWeight = '';
            }
            return frames;
        }

        async function processFaceScan(isManual = false) {
            if (gateState !== 'standby') return;
            const frame = captureFrameBase64();
            if (!frame) return;

            lastAutoAttemptAt = Date.now();
            const nowStr = new Date().toLocaleTimeString('id-ID', { hour12: false });
            const usedQr = pendingQrForMulti;
            let challengeFrames = null;

            if (livenessEnabled) {
                gateState = 'challenge';
                challengeFrames = await captureBlinkBurst(
                    document.getElementById('kiosk-video'),
                    document.getElementById('camera-hint'),
                    document.getElementById('kiosk-face-oval'),
                    true
                );
                if (gateState !== 'challenge' || currentMode !== 'online') return;
            }

            enterProcessing('Memproses Verifikasi Wajah...', 'Mencocokkan biometrik' + (livenessEnabled ? ' & kedipan mata' : ''));

            activeScanController?.abort();
            activeScanController = new AbortController();

            try {
                const res = await fetch('/api/v1/device/scan-face', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                    body: JSON.stringify({
                        image_base64: frame,
                        challenge_frames_base64: challengeFrames,
                        id_qr: usedQr,
                        liveness_enabled: livenessEnabled
                    }),
                    signal: activeScanController.signal
                });
                const data = await res.json();
                const msg = String(data.message || '');

                if (!res.ok && !isManual && msg.toLowerCase().includes('wajah tidak terdeteksi')) {
                    returnToStandby();
                    return;
                }

                pendingQrForMulti = null;
                handleScanResult(res.ok, data, usedQr ? 'Wajah + QR' : 'Wajah', nowStr);
            } catch (e) {
                if (e.name === 'AbortError') return;
                pendingQrForMulti = null;
                handleScanResult(false, { message: 'Koneksi ke server gagal.' }, usedQr ? 'Wajah + QR' : 'Wajah', nowStr);
            } finally {
                activeScanController = null;
            }
        }

        async function handleEmoneyDetected(uidCard) {
            const cardUid = normalizeNfcUid(uidCard);
            if (!cardUid || gateState !== 'standby') return;

            const nowStr = new Date().toLocaleTimeString('id-ID', { hour12: false });
            enterProcessing('Memproses ID Card...', 'Sedang mencocokkan ID Card');
            activeScanController?.abort();
            activeScanController = new AbortController();
            try {
                const res = await fetch('/api/v1/device/scan-emoney', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                    body: JSON.stringify({ id_emoney: cardUid }),
                    signal: activeScanController.signal
                });
                const data = await res.json();
                handleScanResult(res.ok, data, 'ID Card', nowStr);
            } catch (e) {
                if (e.name === 'AbortError') return;
                handleScanResult(false, { message: 'Koneksi ke server gagal.' }, 'ID Card', nowStr);
            } finally {
                activeScanController = null;
            }
        }

        async function startWebNfc() {
            if (!('NDEFReader' in window)) {
                showModernToast('Browser ini tidak mendukung Web NFC. Gunakan Chrome Android (HTTPS) atau NFC Reader USB.', 'warning');
                return;
            }
            if (nfcActive) {
                showModernToast('Pemindai NFC sudah aktif. Silakan tempelkan ID Card ke belakang HP.', 'info');
                return;
            }
            try {
                nfcReader = new NDEFReader();
                await nfcReader.scan();
                nfcActive = true;
                const statusEl = document.getElementById('nfc-status-text');
                if (statusEl) {
                    statusEl.textContent = 'NFC Aktif: Tempelkan ID Card ke sensor NFC perangkat.';
                    statusEl.classList.remove('d-none');
                }
                const btnAct = document.getElementById('btn-activate-nfc');
                if (btnAct) {
                    btnAct.textContent = 'NFC Aktif';
                    btnAct.classList.replace('btn-outline-info', 'btn-info');
                    btnAct.classList.add('text-dark');
                }
                showModernToast('NFC HP aktif! Tempelkan ID Card untuk memindai.', 'success');

                nfcReader.addEventListener('reading', ({ serialNumber }) => {
                    const uid = normalizeNfcUid(serialNumber);
                    if (!uid) {
                        showModernToast('Kartu terbaca tanpa Serial Number (UID).', 'warning');
                        return;
                    }
                    if (currentMode === 'online') {
                        if (deviceConfig.is_emoney_active) {
                            handleEmoneyDetected(uid);
                        } else {
                            showModernToast('Metode ID Card sedang dinonaktifkan di perangkat ini.', 'warning');
                        }
                    } else if (currentMode === 'register' && regSubMode === 'testing') {
                        const testInput = document.getElementById('test-emoney-input');
                        if (testInput) testInput.value = uid;
                        runTestScan('emoney', uid);
                    } else if (currentMode === 'register' && regSubMode === 'register') {
                        const regInput = document.getElementById('reg-emoney-uid');
                        if (regInput) regInput.value = uid;
                        showModernToast('ID Card terbaca, sedang menyimpan...', 'info');
                        if (selectedUserUid) {
                            submitRegisterEmoney(uid);
                        } else {
                            showModernToast('Pilih user terlebih dahulu lalu klik Simpan ID Card.', 'warning');
                        }
                    }
                });

                nfcReader.addEventListener('readingerror', () => {
                    showModernToast('Gagal membaca kartu NFC. Coba tempelkan ulang lebih mantap.', 'error');
                });
            } catch (err) {
                showModernToast('Izin NFC ditolak atau perangkat tidak mendukung NFC: ' + (err?.message || ''), 'error');
            }
        }

        function handleScanResult(ok, data, metode, timeStr) {
            if (gateState === 'paused') return;
            if (ok) {
                const nama = data.user?.nama_lengkap || 'Siswa/Karyawan';
                const eventText = data.event || 'Absen';
                const greeting = eventText.toLowerCase().includes('pulang')
                    ? `Sampai Jumpa, ${nama}`
                    : `Selamat Datang, ${nama}`;
                const meta = `${data.user?.nomer_induk || '-'} • ${data.user?.kelas || '-'} • ${data.absensi?.status || 'Hadir'} (${data.absensi?.waktu || timeStr})`;

                enterResult(true, 'Absen Berhasil!', greeting, meta, 1500);
                pushHistory({
                    time: data.absensi?.waktu || timeStr,
                    ok: true,
                    nama,
                    nomer_induk: data.user?.nomer_induk || '-',
                    metode,
                    keterangan: `${eventText} • ${data.absensi?.status || 'Hadir'}`
                });
            } else {
                const errMsg = data.message || 'Wajah tidak dikenali.';
                const nama = data.user?.nama_lengkap || 'Tidak Dikenali';
                const induk = data.user?.nomer_induk || '-';

                enterResult(false, 'Absensi Gagal', errMsg, 'Silakan coba lagi atau periksa pencahayaan', 2000);
                pushHistory({
                    time: timeStr,
                    ok: false,
                    nama,
                    nomer_induk: induk,
                    metode,
                    keterangan: errMsg
                });
            }
        }

        function stopCameraTracks() {
            if (cameraStream) {
                cameraStream.getTracks().forEach(t => t.stop());
                cameraStream = null;
            }
            const video = document.getElementById('kiosk-video');
            const regVideo = document.getElementById('reg-video');
            if (video) video.srcObject = null;
            if (regVideo) regVideo.srcObject = null;
        }

        function requestPinAction(action, forcePrompt = false) {
            if (drawerPinVerified && !forcePrompt) {
                if (action === 'register') {
                    switchMode('register');
                    return;
                }
                if (action === 'logout') {
                    stopCameraTracks();
                    document.getElementById('kiosk-logout-form').submit();
                    return;
                }
            }
            pendingPinAction = action;
            pinSubmitting = false;
            gateState = 'paused';
            clearTimeout(resultResetTimer);
            activeScanController?.abort();
            closeKioskDrawer();
            document.getElementById('overlay-processing').classList.add('d-none');
            document.getElementById('overlay-result').classList.add('d-none');
            document.getElementById('pin-input').value = '';
            document.getElementById('pin-error').classList.add('d-none');
            document.getElementById('dialog-pin').showModal();
        }

        function switchMode(mode) {
            currentMode = mode;
            const online = document.getElementById('panel-online');
            const reg = document.getElementById('panel-register');
            const onlineVideo = document.getElementById('kiosk-video');
            const regVideo = document.getElementById('reg-video');

            closeKioskDrawer();

            if (mode === 'register') {
                gateState = 'paused';
                online.classList.add('d-none');
                reg.classList.remove('d-none');
                if (!cameraStream) {
                    startCamera();
                } else if (regVideo) {
                    regVideo.srcObject = cameraStream;
                    regVideo.play().catch(() => {});
                }
                selectedUserUid = null;
                document.getElementById('reg-search').value = '';
                document.getElementById('reg-table-wrap').classList.add('d-none');
                document.getElementById('reg-user-tbody').innerHTML = '';
                document.getElementById('reg-search-hint').textContent = 'Ketik nama lengkap atau nomor induk lalu klik Cari.';
                document.getElementById('reg-search-hint').classList.remove('d-none');
                document.getElementById('reg-user-name').textContent = 'Belum ada user dipilih';
                document.getElementById('reg-user-meta').textContent = 'Pilih user dari tabel pencarian di atas terlebih dahulu.';
                document.getElementById('reg-face-badge').textContent = '-';
                document.getElementById('reg-face-badge').className = 'badge bg-secondary';
                document.getElementById('reg-emoney-badge').textContent = '-';
                document.getElementById('reg-emoney-badge').className = 'badge bg-secondary';
                document.getElementById('reg-actions-wrap').classList.add('d-none');
                document.getElementById('reg-feedback-box').classList.add('d-none');
                switchRegSubMode('register');
            } else {
                reg.classList.add('d-none');
                online.classList.remove('d-none');
                if (cameraStandby) {
                    if (cameraStream && onlineVideo) {
                        onlineVideo.srcObject = cameraStream;
                    } else {
                        startCamera();
                    }
                    returnToStandby();
                } else {
                    setCameraStandby(false);
                }
            }
        }

        async function searchRegisterUsers() {
            const q = document.getElementById('reg-search').value.trim();
            const hint = document.getElementById('reg-search-hint');
            const tableWrap = document.getElementById('reg-table-wrap');
            const tbody = document.getElementById('reg-user-tbody');

            if (!q) {
                tableWrap.classList.add('d-none');
                tbody.innerHTML = '';
                hint.textContent = 'Masukkan nama atau nomor induk terlebih dahulu.';
                hint.className = 'small text-warning';
                return;
            }

            const res = await fetch('/api/v1/device/users/search?q=' + encodeURIComponent(q));
            const data = await res.json();
            const users = (data.users || []).slice(0, 10);
            tbody.innerHTML = '';

            if (users.length === 0) {
                tableWrap.classList.add('d-none');
                hint.textContent = 'User tidak ditemukan.';
                hint.className = 'small text-light opacity-75';
                return;
            }

            hint.classList.add('d-none');
            tableWrap.classList.remove('d-none');

            users.forEach(u => {
                const tr = document.createElement('tr');
                const faceBadge = u.id_face
                    ? '<span class="badge bg-success">Terdaftar</span>'
                    : '<span class="badge bg-secondary">Belum</span>';

                tr.innerHTML = `
                    <td><button type="button" class="btn btn-sm btn-primary fw-semibold btn-pick-user">Pilih</button></td>
                    <td>${faceBadge}</td>
                    <td class="font-monospace">${escapeHtml(u.nomer_induk)}</td>
                    <td class="fw-semibold">${escapeHtml(u.nama_lengkap)}</td>
                    <td class="text-light opacity-75">${escapeHtml(u.group)} (${escapeHtml(u.kelas)})</td>
                `;
                tr.querySelector('.btn-pick-user')?.addEventListener('click', () => selectRegisterUser(u));
                tbody.appendChild(tr);
            });
        }

        function selectRegisterUser(u) {
            selectedUserUid = u.uid;
            document.getElementById('reg-table-wrap').classList.add('d-none');
            document.getElementById('reg-user-tbody').innerHTML = '';
            document.getElementById('reg-search-hint').textContent = `User dipilih: ${u.nama_lengkap} (${u.nomer_induk}).`;
            document.getElementById('reg-search-hint').className = 'small text-info';
            document.getElementById('reg-user-name').textContent = u.nama_lengkap;
            document.getElementById('reg-user-meta').textContent = `${u.nomer_induk} • QR: ${u.id_qr} • ID Card: ${u.has_emoney ? 'Terdaftar' : 'Belum terdaftar'}`;
            const regEmoneyInput = document.getElementById('reg-emoney-uid');
            if (regEmoneyInput) regEmoneyInput.value = '';
            const badge = document.getElementById('reg-face-badge');
            badge.textContent = u.id_face ? 'Wajah Terdaftar' : 'Wajah Belum Terdaftar';
            badge.className = 'badge ' + (u.id_face ? 'bg-success' : 'bg-secondary');
            const emoneyBadge = document.getElementById('reg-emoney-badge');
            if (emoneyBadge) {
                emoneyBadge.textContent = u.has_emoney ? 'ID Card Terdaftar' : 'ID Card Belum Terdaftar';
                emoneyBadge.className = 'badge ' + (u.has_emoney ? 'bg-success' : 'bg-secondary');
            }
            document.getElementById('reg-actions-wrap').classList.remove('d-none');
            document.getElementById('reg-feedback-box').classList.add('d-none');
        }

        function switchRegSubMode(sub) {
            regSubMode = sub;
            const btnReg = document.getElementById('btn-cam-mode-register');
            const btnTest = document.getElementById('btn-cam-mode-testing');
            const searchSection = document.getElementById('reg-search-section');
            const regCard = document.getElementById('reg-selected-card');
            const testCard = document.getElementById('reg-testing-card');
            const qrBox = document.getElementById('reg-qr-box');
            const camLabel = document.getElementById('reg-cam-status-label');
            const camHint = document.getElementById('reg-cam-hint');

            if (sub === 'testing') {
                btnReg.className = 'btn btn-outline-light fw-semibold';
                btnTest.className = 'btn btn-warning text-dark fw-semibold';
                searchSection.classList.add('d-none');
                regCard.classList.add('d-none');
                regCard.classList.remove('d-flex');
                testCard.classList.remove('d-none');
                testCard.classList.add('d-flex');
                qrBox.classList.remove('d-none');
                camLabel.textContent = 'Kamera Testing';
                camHint.textContent = 'Arahkan QR ke kotak tengah atau klik Test Scan Wajah';
            } else {
                btnReg.className = 'btn btn-primary fw-semibold';
                btnTest.className = 'btn btn-outline-light fw-semibold';
                searchSection.classList.remove('d-none');
                testCard.classList.add('d-none');
                testCard.classList.remove('d-flex');
                regCard.classList.remove('d-none');
                regCard.classList.add('d-flex');
                qrBox.classList.add('d-none');
                camLabel.textContent = 'Kamera Registrasi';
                camHint.textContent = 'Posisikan wajah calon pendaftar tepat di dalam oval tengah';
            }
        }

        async function runTestScan(type, value = null) {
            const box = document.getElementById('test-result-box');
            const payload = { type, liveness_enabled: livenessEnabled };

            if (type === 'emoney') {
                if (!value) return;
                payload.id_emoney = normalizeNfcUid(value);
                box.className = 'alert alert-info small mb-3';
                box.textContent = 'Menguji ID Card...';
            } else if (type === 'qr') {
                if (!value) return;
                payload.id_qr = value;
                box.className = 'alert alert-info small mb-3';
                box.textContent = `Menguji QR (${value})...`;
            } else {
                const regVideo = document.getElementById('reg-video');
                const frame = captureFrameBase64(400, 0.72, regVideo);
                if (!frame) return showModernToast('Kamera belum siap.', 'error');
                payload.image_base64 = frame;

                if (livenessEnabled) {
                    box.className = 'alert alert-info small mb-3';
                    box.textContent = 'Liveness Aktif: Silakan kedipkan mata Anda...';
                    payload.challenge_frames_base64 = await captureBlinkBurst(
                        regVideo,
                        document.getElementById('reg-cam-hint'),
                        document.getElementById('reg-face-oval')
                    );
                }

                box.className = 'alert alert-info small mb-3';
                box.textContent = 'Menguji pengenalan wajah' + (livenessEnabled ? ' & kedipan mata...' : '...');
            }

            try {
                const res = await fetch('/api/v1/device/test-scan', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                    body: JSON.stringify(payload)
                });
                const data = await res.json();
                if (res.ok && data.matched) {
                    const extra = type === 'face'
                        ? `<br>Kemiripan: <strong>${data.similarity ?? '-'}</strong> | Liveness: <strong>${data.liveness_score ?? '-'}</strong>`
                        : '';
                    box.className = 'alert alert-success small mb-3';
                    box.innerHTML = `<strong>TERBACA (${type.toUpperCase()})</strong> — ${escapeHtml(data.user.nama_lengkap)} (${escapeHtml(data.user.nomer_induk)})<br>Kelas: ${escapeHtml(data.user.kelas)}${extra}`;
                } else {
                    box.className = 'alert alert-danger small mb-3';
                    box.textContent = data.message || 'Tidak terbaca / tidak cocok.';
                }
            } catch (_) {
                box.className = 'alert alert-danger small mb-3';
                box.textContent = 'Gagal menghubungi server.';
            }
        }

        function setRegFeedback(msg, ok) {
            const box = document.getElementById('reg-feedback-box');
            box.textContent = msg;
            box.className = 'alert small mb-3 ' + (ok ? 'alert-success' : 'alert-danger');
        }

        // Bind all event listeners (CSP-safe)
        document.getElementById('btn-online-mode')?.addEventListener('click', () => switchMode('online'));
        document.getElementById('btn-back-online')?.addEventListener('click', () => switchMode('online'));
        document.getElementById('btn-cam-mode-register')?.addEventListener('click', () => switchRegSubMode('register'));
        document.getElementById('btn-cam-mode-testing')?.addEventListener('click', () => switchRegSubMode('testing'));
        document.getElementById('btn-test-face')?.addEventListener('click', () => runTestScan('face'));
        document.getElementById('btn-test-qr')?.addEventListener('click', () => {
            const val = document.getElementById('test-qr-input').value.trim();
            if (!val) return;
            document.getElementById('test-qr-input').value = '';
            runTestScan('qr', val);
        });
        document.getElementById('btn-test-emoney')?.addEventListener('click', () => {
            const val = document.getElementById('test-emoney-input').value.trim();
            if (!val) return;
            document.getElementById('test-emoney-input').value = '';
            runTestScan('emoney', val);
        });
        document.getElementById('btn-activate-nfc')?.addEventListener('click', startWebNfc);
        document.getElementById('btn-tap-nfc-reg')?.addEventListener('click', startWebNfc);
        document.getElementById('btn-register-mode')?.addEventListener('click', () => requestPinAction('register'));
        document.getElementById('btn-kiosk-logout')?.addEventListener('click', () => requestPinAction('logout'));
        document.getElementById('btn-scan-face')?.addEventListener('click', () => processFaceScan(true));
        document.getElementById('kiosk-stage')?.addEventListener('click', () => {
            if (cameraStandby && gateState === 'standby' && deviceConfig.is_face_active) processFaceScan(true);
        });
        document.getElementById('toggle-camera-standby')?.addEventListener('change', (e) => {
            setCameraStandby(e.target.checked);
        });
        document.getElementById('btn-toggle-qr-cam')?.addEventListener('click', () => {
            qrCamActive = !qrCamActive;
            document.getElementById('btn-toggle-qr-cam').textContent = 'QR Cam: ' + (qrCamActive ? 'ON' : 'OFF');
        });
        document.getElementById('btn-apply-drawer-settings')?.addEventListener('click', () => {
            const face = document.getElementById('opt-method-face')?.checked ?? false;
            const qr = document.getElementById('opt-method-qr')?.checked ?? false;
            const emoney = document.getElementById('opt-method-emoney')?.checked ?? false;
            if (!face && !qr && !emoney) {
                showModernToast('Pilih minimal satu metode pemindaian.', 'warning');
                return;
            }
            pendingSettingsDraft = {
                methods: { face, qr, emoney },
                liveness: document.getElementById('toggle-liveness')?.checked ?? true,
                qrManual: document.getElementById('toggle-qr-manual')?.checked ?? false,
            };
            requestPinAction('apply-settings', true);
        });
        document.getElementById('form-qr-manual')?.addEventListener('submit', async (e) => {
            e.preventDefault();
            const val = document.getElementById('qr-input').value.trim();
            if (!val) return;
            document.getElementById('qr-input').value = '';
            await handleQrDetected(val);
        });
        document.getElementById('form-emoney-manual')?.addEventListener('submit', async (e) => {
            e.preventDefault();
            const val = document.getElementById('emoney-input').value.trim();
            if (!val) return;
            document.getElementById('emoney-input').value = '';
            await handleEmoneyDetected(val);
        });
        document.getElementById('btn-reg-search')?.addEventListener('click', searchRegisterUsers);
        document.getElementById('reg-search')?.addEventListener('keydown', (e) => {
            if (e.key === 'Enter') {
                e.preventDefault();
                searchRegisterUsers();
            }
        });
        document.getElementById('btn-reg-face')?.addEventListener('click', async () => {
            if (!selectedUserUid) return;
            const regVideo = document.getElementById('reg-video');
            const frame = captureFrameBase64(480, 0.8, regVideo);
            if (!frame) return showModernToast('Kamera registrasi belum siap.', 'error');

            const btn = document.getElementById('btn-reg-face');
            btn.disabled = true;
            btn.textContent = 'Memproses Wajah...';
            try {
                const res = await fetch('/api/v1/device/register-face', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                    body: JSON.stringify({ user_uid: selectedUserUid, image_base64: frame })
                });
                const data = await res.json();
                setRegFeedback(data.message || 'Selesai', res.ok);
                showModernToast(data.message || 'Selesai', res.ok ? 'success' : 'error');
                if (res.ok) {
                    const badge = document.getElementById('reg-face-badge');
                    badge.textContent = 'Wajah Terdaftar';
                    badge.className = 'badge bg-success';
                }
            } finally {
                btn.disabled = false;
                btn.textContent = 'Ambil Sampel Wajah dari Kamera';
            }
        });
        async function submitRegisterEmoney(uidOverride = null) {
            if (!selectedUserUid) return;
            const input = document.getElementById('reg-emoney-uid');
            const cardUid = normalizeNfcUid(uidOverride ?? input?.value ?? '');
            if (!cardUid) return showModernToast('Masukkan atau tap UID ID Card terlebih dahulu.', 'warning');

            const btn = document.getElementById('btn-reg-emoney');
            if (btn) {
                btn.disabled = true;
                btn.textContent = 'Menyimpan Kartu...';
            }
            try {
                const res = await fetch('/api/v1/device/register-emoney', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                    body: JSON.stringify({ user_uid: selectedUserUid, id_emoney: cardUid })
                });
                const data = await res.json();
                setRegFeedback(data.message || 'Selesai', res.ok);
                showModernToast(data.message || 'Selesai', res.ok ? 'success' : 'error');
                if (res.ok && data.has_emoney) {
                    if (input) input.value = '';
                    const emoneyBadge = document.getElementById('reg-emoney-badge');
                    if (emoneyBadge) {
                        emoneyBadge.textContent = 'ID Card Terdaftar';
                        emoneyBadge.className = 'badge bg-success';
                    }
                    const meta = document.getElementById('reg-user-meta');
                    if (meta) {
                        meta.textContent = meta.textContent.replace(/ID Card: .*$/, 'ID Card: Terdaftar');
                    }
                }
            } finally {
                if (btn) {
                    btn.disabled = false;
                    btn.textContent = 'Simpan ID Card';
                }
            }
        }

        document.getElementById('btn-reg-emoney')?.addEventListener('click', () => submitRegisterEmoney());
        document.getElementById('btn-reg-qr')?.addEventListener('click', async () => {
            if (!selectedUserUid) return;
            const res = await fetch('/api/v1/device/regenerate-qr', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                body: JSON.stringify({ user_uid: selectedUserUid })
            });
            const data = await res.json();
            setRegFeedback((data.message || '') + ' (' + (data.id_qr || '') + ')', res.ok);
            showModernToast((data.message || '') + ' (' + (data.id_qr || '') + ')', res.ok ? 'success' : 'error');
        });
        document.getElementById('form-pin')?.addEventListener('submit', async (e) => {
            e.preventDefault();
            const pin = document.getElementById('pin-input').value;
            const res = await fetch('/api/v1/device/verify-pin', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                body: JSON.stringify({ pin })
            });
            const data = await res.json();
            if (!res.ok || !data.valid) {
                const err = document.getElementById('pin-error');
                err.textContent = data.message || 'PIN salah.';
                err.classList.remove('d-none');
                return;
            }
            pinSubmitting = true;
            document.getElementById('dialog-pin').close();
            if (pendingPinAction === 'open-drawer') {
                drawerPinVerified = true;
                if (currentMode === 'online') {
                    returnToStandby();
                }
                openKioskDrawer();
            } else if (pendingPinAction === 'apply-settings' && pendingSettingsDraft) {
                selectedMethods = { ...pendingSettingsDraft.methods };
                livenessEnabled = pendingSettingsDraft.liveness;
                qrManualEnabled = pendingSettingsDraft.qrManual;
                pendingSettingsDraft = null;
                localStorage.setItem('kiosk_scan_methods', JSON.stringify(selectedMethods));
                localStorage.setItem('kiosk_liveness_enabled', livenessEnabled ? 'true' : 'false');
                localStorage.setItem('kiosk_qr_manual_enabled', qrManualEnabled ? 'true' : 'false');
                pendingQrForMulti = null;
                applyScanPreferences();
                if (currentMode === 'online') {
                    returnToStandby();
                }
                showModernToast('Pengaturan berhasil diterapkan.', 'success');
            } else if (pendingPinAction === 'register') {
                switchMode('register');
            } else if (pendingPinAction === 'logout') {
                stopCameraTracks();
                document.getElementById('kiosk-logout-form').submit();
            }
        });

        document.getElementById('dialog-pin')?.addEventListener('close', () => {
            if (!pinSubmitting && currentMode === 'online') {
                returnToStandby();
            }
        });

        // Progressive-enhancement fallback for command="close"
        if (!('commandForElement' in HTMLButtonElement.prototype)) {
            document.querySelectorAll('[command="close"][commandfor="dialog-pin"]').forEach(btn => {
                btn.addEventListener('click', () => document.getElementById('dialog-pin').close());
            });
        }

        renderHistory();
        loadConfig();
        if (initialMode === 'register') {
            switchMode('register');
        }
        startCamera();
    </script>
</body>
</html>
