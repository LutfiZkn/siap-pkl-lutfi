@extends('admin.layout')
@section('title', 'Manajemen Admin Instansi')
@section('content')

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold mb-1">Manajemen Admin Instansi</h3>
        <p class="text-muted mb-0">Kelola akun Admin Instansi SIAP PKL.</p>
    </div>

    <a href="{{ route('admin.admins.create') }}" class="btn btn-primary">
        + Tambah Admin
    </a>
</div>

@if (session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
@endif

@if (session('error'))
    <div class="alert alert-danger">{{ session('error') }}</div>
@endif

<div class="card border-0 shadow-sm">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Nama</th>
                        <th>Username</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Status</th>
                        <th width="210">Aksi</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse ($admins as $admin)
                        <tr>
                            <td>{{ $admins->firstItem() + $loop->index }}</td>
                            <td>{{ $admin->name }}</td>
                            <td>{{ $admin->username }}</td>
                            <td>{{ $admin->email }}</td>
                            <td>
                                @if ($admin->role === 'super_admin')
                                    <span class="badge bg-primary">Super Admin</span>
                                @else
                                    <span class="badge bg-info text-dark">Admin Instansi</span>
                                @endif
                            </td>
                            <td>
                                @if ($admin->is_active)
                                    <span class="badge bg-success">Aktif</span>
                                @else
                                    <span class="badge bg-secondary">Nonaktif</span>
                                @endif
                            </td>
                            <td>
                                <div class="d-flex gap-2">

                                    <a href="{{ route('admin.admins.edit', $admin) }}" class="btn btn-warning btn-sm">
                                        Edit
                                    </a>

                                    @if ($admin->id !== auth()->id())

                                    <form action="{{ route('admin.admins.toggle-status', $admin) }}"
                                        method="POST">
                                        @csrf
                                        @method('PATCH')

                                        <button type="submit" class="btn btn-sm {{ $admin->is_active ? 'btn-danger' : 'btn-success' }}"
                                            onclick="return confirm('Yakin ingin mengubah status akun ini?')"> 
                                            {{ $admin->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                        </button>
                                    </form>

                                    <form action="{{ route('admin.admins.destroy', $admin) }}"
                                        method="POST"
                                        onsubmit="return confirm('Yakin ingin menghapus akun ini secara permanen?')">
                                        @csrf
                                        @method('DELETE')

                                        <button type="submit" class="btn btn-danger btn-sm">
                                            Hapus
                                        </button>
                                    </form>

                                @else
                                    <span class="badge bg-primary align-self-center">
                                        Akun Anda
                                    </span>
                                @endif
                            </div>
                        </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">
                                Belum ada Admin Instansi.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $admins->links() }}
    </div>
</div>
@endsection