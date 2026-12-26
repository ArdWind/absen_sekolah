<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — SMK AL-MANAR ISLAMIC SCHOOL</title>
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap.min.css') }}">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        html, body { height: 100%; }
        body {
            font-family: 'Segoe UI', sans-serif;
            background: linear-gradient(120deg, #1d2940 0%, #1d2940 50%, #e9ecef 50%, #e9ecef 100%);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            overflow-x: hidden;
        }
        .login-header {
            height: 84px;
            padding: 0 40px;
            display: flex;
            align-items: center;
            border-bottom: 1px solid rgba(255, 255, 255, .15);
        }
        .login-header img { width: 45px; }
        .login-header h4 { color: #ffffff; font-weight: 700; margin-left: 14px; margin-bottom: 0; font-size: 1.1rem; }
        .hero {
            flex: 1;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }
        .card-login {
            width: 460px;
            max-width: 100%;
            background: #ffffff;
            padding: 36px;
            border-radius: 30px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, .15);
        }
        .logo-center { width: 92px; margin-bottom: 10px; }
        #toggle-password {
            border-color: var(--bs-border-color, #dee2e6);
            color: #6c757d;
            background-color: #ffffff;
        }
        #toggle-password:hover {
            background-color: #f8f9fa;
            color: #1d2940;
            border-color: var(--bs-border-color, #dee2e6);
        }
    </style>
</head>
<body>
    <header class="login-header">
        <img src="{{ asset('assets/logo.png') }}" alt="Logo SMK AL-MANAR">
        <h4>SMK AL-MANAR ISLAMIC SCHOOL</h4>
    </header>

    <main class="hero">
        <div class="card-login">
            <div class="text-center mb-4">
                <img src="{{ asset('assets/logo.png') }}" alt="Logo" class="logo-center">
                <h5 class="fw-bold text-dark mb-1">Sistem Presensi Kiosk</h5>
                <p class="text-muted small mb-0">Masuk dengan Nomor Induk, Email, atau Kode Device</p>
            </div>

            @if($errors->any())
                <div class="alert alert-danger small py-2">{{ $errors->first() }}</div>
            @endif

            <form method="POST" action="{{ route('login.submit') }}">
                @csrf
                <div class="mb-3">
                    <label for="identity" class="form-label fw-semibold small">Nomor Induk / Email / Kode Device</label>
                    <input id="identity" name="identity" type="text" class="form-control" value="{{ old('identity') }}" required autofocus placeholder="Contoh: admin, kiosk01, 252610002">
                </div>

                <div class="mb-3">
                    <label for="password" class="form-label fw-semibold small">Password</label>
                    <div class="input-group">
                        <input id="password" name="password" type="password" class="form-control" required>
                        <button id="toggle-password" type="button" class="btn d-flex align-items-center" aria-label="Tampilkan password" aria-pressed="false">
                            <svg id="icon-eye-open" xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                            </svg>
                            <svg id="icon-eye-closed" class="d-none" xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21" />
                            </svg>
                        </button>
                    </div>
                </div>

                <div class="form-check mb-3">
                    <input class="form-check-input" type="checkbox" name="remember" id="remember">
                    <label class="form-check-label small" for="remember">Ingat sesi saya</label>
                </div>

                <button type="submit" class="btn btn-primary w-100 fw-semibold py-2" style="background:#1d2940;border-color:#1d2940;">
                    Masuk
                </button>
            </form>
        </div>
    </main>

    <script nonce="{{ $cspNonce ?? '' }}">
        document.getElementById('toggle-password')?.addEventListener('click', function () {
            const input = document.getElementById('password');
            const eyeOpen = document.getElementById('icon-eye-open');
            const eyeClosed = document.getElementById('icon-eye-closed');
            if (!input) return;

            const isHidden = input.type === 'password';
            input.type = isHidden ? 'text' : 'password';
            eyeOpen?.classList.toggle('d-none', isHidden);
            eyeClosed?.classList.toggle('d-none', !isHidden);
            this.setAttribute('aria-pressed', isHidden ? 'true' : 'false');
            this.setAttribute('aria-label', isHidden ? 'Sembunyikan password' : 'Tampilkan password');
        });
    </script>
</body>
</html>
