<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Admin - SIAP PKL</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <div class="container min-vh-100 d-flex align-items-center justify-content-center">
        <div class="card border-0 shadow-sm rounded-4 p-4" style ="max-width: 440px; width: 100%;">
            <div class="card-body">

                <div class="text-center mb-4">
                    <h2 class="fw-bold" style="color: #991b1b;">SIAP PKL</h2>
                    <p class="text-secondary">Portal Administrator</p>
                </div>

                <hr>

                <h4 class="fw-semibold text-center">Login Admin</h4>
                <p class="text-secondary text-center mb-4">Masuk menggunakan akun administrator</p>

                @if ($errors->any())
                    <div class="alert alert-danger">
                        {{ $errors->first() }}
                    </div>
                @endif

                <form action="{{ route('admin.login.submit') }}" method="POST">
                    @csrf

                    <div class="mb-3">
                        <label class="form-label">Username</label>
                        <input type="text" name="username" class="form-control" value="{{ old('username') }}" placeholder="Masukkan Username" required autofocus>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Password</label>
                        <input type="password" name="password" class="form-control" placeholder="Masukkan Password" required>
                    </div>

                    <button type="submit" class="btn text-white w-100 py-2" style="background-color: #991b1b;">Masuk</button>
                </form>

                <div class="text-center mt-4">
                    <a href="{{ route('home') }}" class="text-decoration-none text-secondary">
                        &larr; Kembali ke Beranda
                    </a>
                </div>
            </div>
        </div>
    </div>
</body>
</html>