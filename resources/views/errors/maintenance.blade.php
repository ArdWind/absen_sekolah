<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mode Maintenance — SMK My School</title>
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap.min.css') }}">
    <style>
        body {
            background: #e9ecef;
            font-family: 'Segoe UI', Arial, sans-serif;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .maintenance-card {
            max-width: 480px;
            width: 100%;
            background: #ffffff;
            border-radius: 24px;
            padding: 36px;
            text-align: center;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.12);
        }
    </style>
</head>
<body>
    <div class="maintenance-card">
        <img src="{{ asset('assets/logo.png') }}" alt="Logo SMK My School" style="width:84px;" class="mb-3">
        <div class="badge bg-warning text-dark mb-2 px-3 py-2">MODE MAINTENANCE</div>
        <h1 class="h4 fw-bold text-dark mb-2">Sistem Sedang Dalam Pemeliharaan</h1>
        <p class="text-muted small mb-4">{{ $message }}</p>

        @auth
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="btn btn-outline-dark btn-sm px-4 fw-semibold">Keluar / Ganti Akun</button>
        </form>
        @else
        <a href="{{ route('login') }}" class="btn btn-primary btn-sm px-4 fw-semibold">Kembali ke Login</a>
        @endauth
    </div>
</body>
</html>
