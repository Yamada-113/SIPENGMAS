<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>403 Akses Ditolak - SIPENGMAS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light d-flex align-items-center min-vh-100">
    <div class="container">
        <div class="card border-0 shadow-sm mx-auto text-center" style="max-width: 480px;">
            <div class="card-body p-4">
                <h1 class="display-5 fw-bold text-danger">403</h1>
                <h5 class="fw-bold">Akses Ditolak</h5>

                @auth
                    @if (session('role_terakhir') !== null && session('role_terakhir') !== auth()->user()->role)
                        <p class="text-muted">
                            Hak akses Anda telah diperbarui. Role Anda sekarang
                            <strong>{{ auth()->user()->role ?? '-' }}</strong>.
                        </p>
                    @else
                        <p class="text-muted">
                            Anda tidak memiliki akses ke halaman ini. Jika role Anda baru diubah, silakan masuk ulang.
                        </p>
                    @endif

                    <div class="d-flex justify-content-center gap-2">
                        <a href="{{ route('dashboard') }}" class="btn btn-primary">Ke Dashboard</a>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="btn btn-outline-secondary">Masuk ulang</button>
                        </form>
                    </div>
                @else
                    <p class="text-muted">Silakan masuk untuk melanjutkan.</p>
                    <a href="{{ route('login') }}" class="btn btn-primary">Masuk</a>
                @endauth
            </div>
        </div>
    </div>
</body>
</html>
