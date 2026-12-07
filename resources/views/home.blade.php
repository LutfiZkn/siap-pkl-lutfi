<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SIAP PKL - Disperkim Samarinda</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    
    <nav class="navbar navbar-expand-lg navbar-dark" style="background-color: #7f1d1d;">
        <div class="container">
            <a class="navbar-brand fw-bold" href="/">SIAP PKL</a>

            <div class="ms-auto d-flex gap-2">
                <a href="{{ route('login') }}" class="btn btn-outline-light">Login Peserta</a>
                <a href="{{ route('admin.login') }}" class="btn btn-outline-light">Login Admin</a>
            </div>
        </div>
    </nav>

    <main class="container py-5">
        <div class="row align-items-center min-vh-75">
            <div class="col-lg-7 py-5">
                <span class="badge rounded-pill mb-3" style="background-color: #fee2e2; color: #991b1b;">
                    Disperkim Kota Samarinda
                </span>

                <h1 class="display-4 fw-bold">
                    Sistem Informasi Administrasi dan Pendaftaran Praktik Kerja Lapangan
                </h1>

                <p class="lead text-secondary mt-3">
                    Platform pendaftaran dan pengelolaan Praktik Kerja Lapangan di lingkungan <strong>Dinas Perumahan dan Kawasan Permukiman Kota Samarinda.</strong>
                </p>

                <div class="mt-4 d-flex flex-wrap gap-2">
                    <a href="{{ route('login') }}" class="btn btn-lg text-white" style="background-color: #991b1b;">Daftar Sekarang</a>

                    <a href="{{ route('admin.login') }}" class="btn btn-lg btn-outline-secondary">Portal Admin</a>
                </div>
            </div>

            <div class="col-lg-5 text-center py-5">
                <div class="bg-white shadow-sm rounded-4 p-5">
                    <h2 class="fw-bold" style="color: #991b1b;">SIAP PKL</h2>
                    <p class="text-secondary mb-0">Mudah, Cepat, Terintegrasi</p2>
                </div>
            </div>
        </div>
    </main>

    <footer class="text-center text-secondary py-4 border-top bg-white">
        &copy; {{ date('Y') }} SIAP PKL - Disperkim Kota Samarinda
    </footer>
</body>
</html>