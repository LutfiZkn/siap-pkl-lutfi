<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Peserta - SIAP PKL</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    
    <div class="container min-vh-100 d-flex align-items-center justify-content-center">
        <div class="card border -0 shadow-sm rounded-4 p-4" style="max-width: 440px; width: 100%;">
            <div class="card-body text-center">

                <h2 class="fw-bold" style="color: #991b1b;">SIAP PKL</h2>
                <p class="text-secondary">Portal Peserta Praktik Kerja Lapangan</p>

                <hr class="my-4">

                <h4 class="fw-semibold">Selamat Datang</h4>
                <p class="text-secondary mb-4">Silahkan masuk menggunakan akun Google anda</p>

                @if (session('error'))
                    <div class="alert alert-danger">
                        {{ session('error') }}
                    </div>
                @endif

                <a href="{{ route('google.redirect') }}" class="btn btn-outline-dark w-100 py-2">
                    <strong>G</strong> masuk dengan Google
                </a>

                <div class="mt-4">
                    <a href="{{ route('home') }}" class="text-decoration-none text-secondary">
                        &larr; Kembali ke Beranda
                    </a>
                </div>
            </div>
        </div>
    </div>
</body>
</html>