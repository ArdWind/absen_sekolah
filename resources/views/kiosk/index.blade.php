<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="manifest" href="{{ asset('manifest.json') }}">
    <title>Kiosk Absensi — SMK AL-MANAR</title>
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/modern-ui.css') }}">
    <style>
        body { background: #131c2e; color: #f8fafc; min-height: 100vh; }
        .kiosk-header { background: #1d2940; border-bottom: 1px solid rgba(255,255,255,.12); }
        .kiosk-card { background: #1d2940; border: 1px solid rgba(255,255,255,.12); border-radius: 16px; }
    </style>
</head>
<body class="d-flex flex-column">

    <header class="kiosk-header px-4 py-3 d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div class="d-flex align-items-center gap-3">
            <img src="{{ asset('assets/logo.png') }}" alt="Logo SMK AL-MANAR" style="width:42px;">
            <div>
                <h1 class="h6 fw-bold text-white mb-0">SMK AL-MANAR — Kiosk Absensi</h1>
                <p class="small text-light opacity-75 mb-0">
                    Perangkat: {{ auth()->user()->nama_lengkap }} | <span id="live-clock" class="font-monospace text-info"></span>
                </p>
            </div>
        </div>
        <div class="d-flex gap-2">
            <button type="button" id="btn-online-mode" class="btn btn-sm btn-primary fw-semibold">Online Mode</button>
            <button type="button" id="btn-register-mode" class="btn btn-sm btn-outline-light fw-semibold">Register Mode (PIN)</button>
            <button type="button" id="btn-kiosk-logout" class="btn btn-sm btn-outline-danger fw-semibold">Keluar (PIN)</button>
        </div>
    </header>

    <main class="container py-4 flex-grow-1">
        <!-- ONLINE MODE -->
        <section id="panel-online" class="row g-4">
            <div class="col-lg-7">
                <div class="kiosk-card p-3">
                    <div class="position-relative ratio ratio-16x9 bg-black rounded-3 overflow-hidden mb-3">
                        <video id="kiosk-video" autoplay playsinline muted class="w-100 h-100 object-fit-cover"></video>
                        <canvas id="kiosk-canvas" class="d-none"></canvas>
                        <div id="camera-status" class="position-absolute bottom-0 start-0 m-2 px-3 py-1 rounded-pill bg-dark bg-opacity-75 text-white small" style="width:auto;height:auto;">
                            Mengaktifkan kamera...
                        </div>
                    </div>

                    <div id="online-controls" class="d-flex flex-wrap gap-2 mb-3">
                        <button type="button" id="btn-scan-face" class="d-none btn btn-primary flex-grow-1 fw-semibold py-2">
                            Scan Wajah Sekarang
                        </button>
                        <button type="button" id="btn-toggle-qr-cam" class="d-none btn btn-success fw-semibold py-2">
                            Scan QR Kamera: ON
                        </button>
                    </div>

                    <div id="qr-manual-box" class="d-none">
                        <label for="qr-input" class="form-label small text-light opacity-75">Scanner Barcode/QR USB atau Input Kode QR</label>
                        <form id="form-qr-manual" class="d-flex gap-2">
                            <input id="qr-input" type="text" class="form-control bg-dark text-white border-secondary" placeholder="Tempel atau scan kode QR...">
                            <button type="submit" class="btn btn-success fw-semibold">Kirim QR</button>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="kiosk-card p-4">
                    <h2 class="h6 fw-bold text-white mb-3">Status Pemindaian</h2>
                    <div id="scan-result-box" class="alert alert-secondary small mb-3">
                        Siap menerima presensi. Arahkan wajah atau QR ID Card ke kamera.
                    </div>
                    <div id="active-methods-badges" class="d-flex flex-wrap gap-2 small"></div>
                </div>
            </div>
        </section>

        <!-- REGISTER MODE -->
        <section id="panel-register" class="d-none">
            <div class="kiosk-card p-4 mb-4">
                <h2 class="h5 fw-bold text-white mb-3">Register Mode — Pendaftaran Biometrik &amp; QR</h2>
                <div class="d-flex gap-2 mb-3">
                    <input id="reg-search" type="text" class="form-control bg-dark text-white border-secondary" placeholder="Cari Nomor Induk atau Nama Lengkap...">
                    <button id="btn-reg-search" type="button" class="btn btn-primary fw-semibold">Cari</button>
                </div>
                <div id="reg-user-list" class="row g-2"></div>
            </div>

            <div id="reg-selected-card" class="d-none kiosk-card p-4 border-primary">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                        <h3 id="reg-user-name" class="h5 fw-bold text-white mb-0"></h3>
                        <p id="reg-user-meta" class="small text-light opacity-75 mb-0"></p>
                    </div>
                    <span id="reg-face-badge" class="badge"></span>
                </div>

                <div class="d-flex flex-wrap gap-2 align-items-center">
                    <button type="button" id="btn-reg-face" class="d-none btn btn-primary fw-semibold">
                        Ambil Sampel Wajah dari Kamera
                    </button>
                    <button type="button" id="btn-reg-qr" class="d-none btn btn-success fw-semibold">
                        Regenerate QR ID Baru
                    </button>
                    <span id="badge-finger-soon" class="d-none badge bg-secondary py-2 px-3">
                        Fingerprint: Coming Soon
                    </span>
                </div>
            </div>
        </section>
    </main>

    <!-- PIN Dialog -->
    <dialog id="dialog-pin" aria-labelledby="pin-dialog-title">
        <h1 id="pin-dialog-title" class="h5 fw-bold text-dark mb-1">Verifikasi PIN Administrator</h1>
        <p class="small text-muted mb-3">Masukkan PIN 6 digit untuk melanjutkan.</p>
        <form id="form-pin">
            <input id="pin-input" type="password" inputmode="numeric" required autofocus class="form-control text-center fs-5 mb-2" style="letter-spacing:0.3em;">
            <p id="pin-error" class="small text-danger d-none mb-2"></p>
            <div class="d-flex justify-content-end gap-2 mt-3">
                <button type="button" command="close" commandfor="dialog-pin" class="btn btn-outline-secondary">Batal</button>
                <button type="submit" class="btn btn-primary fw-semibold">Verifikasi</button>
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
        let deviceConfig = { is_face_active: true, is_qr_active: true, is_finger_active: false };
        let pendingPinAction = null;
        let selectedUserUid = null;
        let qrCamActive = true;
        let qrCooldown = false;
        let pendingQrForMulti = null;

        setInterval(() => {
            document.getElementById('live-clock').textContent = new Date().toLocaleTimeString('id-ID');
        }, 1000);

        async function loadConfig() {
            const res = await fetch('/api/v1/device/config');
            if (res.ok) deviceConfig = await res.json();

            const badges = document.getElementById('active-methods-badges');
            badges.innerHTML = '';
            if (deviceConfig.is_face_active) {
                badges.innerHTML += '<span class="badge bg-primary">Face Recognition: ON</span>';
                document.getElementById('btn-scan-face').classList.remove('d-none');
                document.getElementById('btn-reg-face').classList.remove('d-none');
            }
            if (deviceConfig.is_qr_active) {
                badges.innerHTML += '<span class="badge bg-success">QR ID Card: ON</span>';
                document.getElementById('btn-toggle-qr-cam').classList.remove('d-none');
                document.getElementById('qr-manual-box').classList.remove('d-none');
                document.getElementById('btn-reg-qr').classList.remove('d-none');
            }
            badges.innerHTML += '<span class="badge bg-secondary">Fingerprint: Coming Soon</span>';
            document.getElementById('badge-finger-soon').classList.remove('d-none');
        }

        async function startCamera() {
            const video = document.getElementById('kiosk-video');
            const status = document.getElementById('camera-status');
            try {
                const stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'user', width: { ideal: 640 }, height: { ideal: 480 } } });
                video.srcObject = stream;
                status.textContent = 'Kamera Aktif';
                requestAnimationFrame(scanQrLoop);
            } catch (e) {
                status.textContent = 'Kamera tidak tersedia (' + e.message + ')';
            }
        }

        function captureFrameBase64() {
            const video = document.getElementById('kiosk-video');
            const canvas = document.getElementById('kiosk-canvas');
            if (!video.videoWidth) return null;
            canvas.width = video.videoWidth;
            canvas.height = video.videoHeight;
            canvas.getContext('2d').drawImage(video, 0, 0);
            return canvas.toDataURL('image/jpeg', 0.85);
        }

        function scanQrLoop() {
            if (deviceConfig.is_qr_active && qrCamActive && !qrCooldown && typeof jsQR === 'function') {
                const video = document.getElementById('kiosk-video');
                const canvas = document.getElementById('kiosk-canvas');
                if (video.readyState === video.HAVE_ENOUGH_DATA) {
                    canvas.width = video.videoWidth;
                    canvas.height = video.videoHeight;
                    const ctx = canvas.getContext('2d', { willReadFrequently: true });
                    ctx.drawImage(video, 0, 0, canvas.width, canvas.height);
                    const imgData = ctx.getImageData(0, 0, canvas.width, canvas.height);
                    const code = jsQR(imgData.data, imgData.width, imgData.height, { inversionAttempts: 'dontInvert' });
                    if (code && code.data) {
                        qrCooldown = true;
                        handleQrDetected(code.data);
                        setTimeout(() => { qrCooldown = false; }, 3000);
                    }
                }
            }
            requestAnimationFrame(scanQrLoop);
        }

        async function handleQrDetected(idQr) {
            if (deviceConfig.is_face_active && deviceConfig.is_qr_active) {
                pendingQrForMulti = idQr;
                setScanBox(`QR terbaca (${idQr}). Silakan tekan "Scan Wajah Sekarang" untuk verifikasi 2-faktor.`, 'info');
                return;
            }
            await sendQr(idQr);
        }

        async function sendQr(idQr) {
            const res = await fetch('/api/v1/device/scan-qr', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                body: JSON.stringify({ id_qr: idQr })
            });
            const data = await res.json();
            renderScanResponse(res.ok, data);
        }

        async function scanFace() {
            const frame = captureFrameBase64();
            if (!frame) return showModernToast('Kamera belum siap.', 'error');
            setScanBox('Memproses pengenalan wajah & liveness...', 'info');
            const res = await fetch('/api/v1/device/scan-face', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                body: JSON.stringify({ image_base64: frame, id_qr: pendingQrForMulti })
            });
            pendingQrForMulti = null;
            const data = await res.json();
            renderScanResponse(res.ok, data);
        }

        function renderScanResponse(ok, data) {
            if (ok) {
                setScanBox(`<strong>${data.event}</strong> — ${data.user.nama_lengkap} (${data.user.nomer_induk})<br>Kelas: ${data.user.kelas} | Status: <strong>${data.absensi.status}</strong> (${data.absensi.waktu})`, 'success');
                showModernToast(data.message, 'success');
            } else {
                setScanBox(data.message || 'Gagal memproses presensi.', 'error');
                showModernToast(data.message || 'Gagal', 'error');
            }
        }

        function setScanBox(html, type) {
            const box = document.getElementById('scan-result-box');
            box.innerHTML = html;
            box.className = 'alert small mb-3 ' + (
                type === 'success' ? 'alert-success' :
                type === 'error' ? 'alert-danger' : 'alert-info'
            );
        }

        function requestPinAction(action) {
            pendingPinAction = action;
            document.getElementById('pin-input').value = '';
            document.getElementById('pin-error').classList.add('d-none');
            document.getElementById('dialog-pin').showModal();
        }

        function switchMode(mode) {
            const online = document.getElementById('panel-online');
            const reg = document.getElementById('panel-register');
            if (mode === 'register') {
                online.classList.add('d-none');
                reg.classList.remove('d-none');
                searchRegisterUsers();
            } else {
                reg.classList.add('d-none');
                online.classList.remove('d-none');
            }
        }

        async function searchRegisterUsers() {
            const q = document.getElementById('reg-search').value;
            const res = await fetch('/api/v1/device/users/search?q=' + encodeURIComponent(q));
            const data = await res.json();
            const list = document.getElementById('reg-user-list');
            list.innerHTML = '';
            (data.users || []).forEach(u => {
                const col = document.createElement('div');
                col.className = 'col-md-6';
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'btn btn-outline-light text-start w-100 p-3';
                btn.innerHTML = `<div class="fw-bold small">${u.nama_lengkap}</div><div class="small opacity-75">${u.nomer_induk} | ${u.group} (${u.kelas})</div>`;
                btn.addEventListener('click', () => selectRegisterUser(u));
                col.appendChild(btn);
                list.appendChild(col);
            });
        }

        function selectRegisterUser(u) {
            selectedUserUid = u.uid;
            document.getElementById('reg-selected-card').classList.remove('d-none');
            document.getElementById('reg-user-name').textContent = u.nama_lengkap;
            document.getElementById('reg-user-meta').textContent = `${u.nomer_induk} • QR: ${u.id_qr}`;
            const badge = document.getElementById('reg-face-badge');
            badge.textContent = u.id_face ? 'Wajah Terdaftar' : 'Wajah Belum Terdaftar';
            badge.className = 'badge ' + (u.id_face ? 'bg-success' : 'bg-secondary');
        }

        // Bind all event listeners (CSP-safe)
        document.getElementById('btn-online-mode')?.addEventListener('click', () => switchMode('online'));
        document.getElementById('btn-register-mode')?.addEventListener('click', () => requestPinAction('register'));
        document.getElementById('btn-kiosk-logout')?.addEventListener('click', () => requestPinAction('logout'));
        document.getElementById('btn-scan-face')?.addEventListener('click', scanFace);
        document.getElementById('btn-toggle-qr-cam')?.addEventListener('click', () => {
            qrCamActive = !qrCamActive;
            document.getElementById('btn-toggle-qr-cam').textContent = 'Scan QR Kamera: ' + (qrCamActive ? 'ON' : 'OFF');
        });
        document.getElementById('form-qr-manual')?.addEventListener('submit', async (e) => {
            e.preventDefault();
            const val = document.getElementById('qr-input').value.trim();
            if (!val) return;
            document.getElementById('qr-input').value = '';
            await handleQrDetected(val);
        });
        document.getElementById('btn-reg-search')?.addEventListener('click', searchRegisterUsers);
        document.getElementById('btn-reg-face')?.addEventListener('click', async () => {
            if (!selectedUserUid) return;
            const frame = captureFrameBase64();
            if (!frame) return showModernToast('Kamera belum siap.', 'error');
            const res = await fetch('/api/v1/device/register-face', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                body: JSON.stringify({ user_uid: selectedUserUid, image_base64: frame })
            });
            const data = await res.json();
            showModernToast(data.message || 'Selesai', res.ok ? 'success' : 'error');
        });
        document.getElementById('btn-reg-qr')?.addEventListener('click', async () => {
            if (!selectedUserUid) return;
            const res = await fetch('/api/v1/device/regenerate-qr', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                body: JSON.stringify({ user_uid: selectedUserUid })
            });
            const data = await res.json();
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
            document.getElementById('dialog-pin').close();
            if (pendingPinAction === 'register') switchMode('register');
            else if (pendingPinAction === 'logout') document.getElementById('kiosk-logout-form').submit();
        });

        loadConfig();
        startCamera();
    </script>
</body>
</html>
