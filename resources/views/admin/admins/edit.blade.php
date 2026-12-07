@extends('admin.layout')
@section('title', 'Edit Admin Instansi')
@section('content')

<div class="row justify-content-center">
    <div class="col-lg-7">
        <div class="card border-0 shadow-sm">
            <div class="card-body p-4">
                <h3 class="fw-bold mb-1">Edit Admin Instansi</h3>
                <p class="text-muted mb-4">Perbarui informasi akun admin.</p>

                @if ($errors->any())
                    <div class="alert alert-danger">
                        <ul class="mb-0">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form action="{{ route('admin.admins.update', $admin) }}" method="POST">
                    @csrf
                    @method('PUT')

                    <div class="mb-3">
                        <label class="form-label">Nama Lengkap</label>
                        <input type="text" name="name"
                               class="form-control"
                               value="{{ old('name', $admin->name) }}" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Username</label>
                        <input type="text" name="username"
                               class="form-control"
                               value="{{ old('username', $admin->username) }}" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Email</label>
                        <input type="email" name="email"
                               class="form-control"
                               value="{{ old('email', $admin->email) }}" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Role Akun</label>
                        <select name="role" class="form-select" required>
                            <option value="admin_instansi" {{ old('role', $admin->role) === 'admin_instansi' ? 'selected' : '' }}>
                                Admin Instansi
                            </option>

                            <option value="super_admin" {{ old('role', $admin->role) === 'super_admin' ? 'selected' : '' }}>
                                Super Admin
                            </option>
                        </select>
                    </div>

                    <hr>

                    <p class="fw-semibold mb-2">Ubah Password (Opsional)</p>

                    <div class="mb-3">
                        <label class="form-label">Password Baru</label>
                        <input type="password" name="password"
                               class="form-control">
                        <small class="text-muted">
                            Kosongkan jika tidak ingin mengubah password.
                        </small>
                    </div>

                    <div class="mb-4">
                        <label class="form-label">Konfirmasi Password Baru</label>
                        <input type="password" name="password_confirmation"
                               class="form-control">
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary">
                            Simpan Perubahan
                        </button>

                        <a href="{{ route('admin.admins.index') }}"
                           class="btn btn-secondary">
                            Kembali
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection