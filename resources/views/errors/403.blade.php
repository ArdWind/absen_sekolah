<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Akses Ditolak — SMK My School</title>
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap-icons/bootstrap-icons.min.css') }}">
    <style>
        body {
            background: #e9ecef;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
            font-family: 'Segoe UI', Arial, sans-serif;
        }
        .access-card {
            max-width: 480px;
            width: 100%;
            background: #ffffff;
            border-radius: 20px;
            padding: 36px 28px;
            box-shadow: 0 12px 32px rgba(15, 23, 42, 0.12);
            text-align: center;
        }
        .access-icon {
            width: 72px;
            height: 72px;
            border-radius: 50%;
            background: #fee2e2;
            color: #dc2626;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 2rem;
            margin-bottom: 18px;
        }
    </style>
</head>
<body>
    <div class="access-card">
        <div class="access-icon">
            <i class="bi bi-shield-lock-fill" aria-hidden="true"></i>
        </div>
        <h1 class="h4 fw-bold text-dark mb-2">Akses Ditolak</h1>
        <p class="text-muted mb-4">
            {{ isset($exception) && $exception->getMessage() ? $exception->getMessage() : 'Anda tidak mempunyai akses ke halaman ini.' }}
        </p>
        <div class="d-flex justify-content-center gap-2">
            @auth
                @if(auth()->user()->isDevice())
                    <a href="{{ route('v1.kiosk.index') }}" class="btn btn-primary fw-semibold px-4">Kembali ke Halaman Absensi</a>
                @else
                    <a href="{{ route('v1.dashboard') }}" class="btn btn-primary fw-semibold px-4">Kembali ke Dashboard</a>
                @endif
            @else
                <a href="{{ route('login') }}" class="btn btn-primary fw-semibold px-4">Halaman Login</a>
            @endauth
        </div>
    </div>
</body>
</html>
