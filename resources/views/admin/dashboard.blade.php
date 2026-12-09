<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin - SIAP PKL</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <nav class="navbar navbar-dark" style="background-color: #7f1d1d">
        <div class="container">
            <span class="navbar-brand fw-bold">SIAP PKL - Admin</span>

            <form action="{{ route('admin.logout') }}" method="POST">
                @csrf
                <button class="btn btn-outline-light" type="submit">Logout</button>
            </form>
        </div>
    </nav>

    <div class="container py-5">
        <h2>Selamat Datang Kembali, {{ auth()->user()->name}}</h2>

        <p class="text-secondary">
            Selamat Datang Kembali <strong>{{ auth()->user()->role }}</strong> di SIAP PKL DISPERKIM SAMARINDA
        </p>

        <div class="card border-0 shadow-sm mt-4">
            <div class="card-body">
                Dashboard administrator SIAP PKL berhasil dibuka
            </div>
        </div>

        @if(auth()->user()->role === 'super_admin')
            <a href="{{ route('admin.admins.index') }}" class="btn btn-primary">
                Manajemen Admin
            </a>
            
            <a href="{{ route('admin.histories.index') }}" class="btn btn-primary">
                Riwayat Akun Admin
            </a>

            <a href="{{ route('admin.audit-logs.index') }}" class="btn btn-primary">
                Audit Log
            </a>

            <a href="{{ route('admin.fields.index') }}" class="btn btn-primary">Kelola Bidang</a>
        @endif


<div class="col-md-6 col-lg-4">
    <div class="card shadow-sm h-100">
        <div class="card-body">
            <h5 class="card-title">Pengajuan PKL</h5>
            <p class="text-secondary">
                Lihat dan periksa pengajuan PKL dari peserta.
            </p>

            <a href="{{ route('admin.applications.index') }}"
               class="btn btn-danger">
                Kelola Pengajuan
            </a>
        </div>
    </div>
</div>

    </div>
</body>
</html>