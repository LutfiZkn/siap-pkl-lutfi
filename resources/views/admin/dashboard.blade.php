@extends('admin.layout')
@section('content')

<div class="container-fluid">

    {{-- Judul --}}
    <div class="mb-4">
        <h3 class="fw-bold">
            Dashboard {{ auth()->user()->role === 'super_admin' ? 'Super Admin' : 'Admin Instansi' }}
        </h3>

        <p class="text-secondary">
            Selamat datang, {{ auth()->user()->name }}.
            Berikut ringkasan data peserta PKL DISPERKIM SAMARINDA.
        </p>
    </div>

    {{-- Statistik --}}
    <h5 class="fw-bold mb-3">Statistik Peserta PKL</h5>

    <div class="row g-3 mb-4">

        <div class="col-md-4">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-body">
                    <p class="text-secondary mb-2">Peserta Diterima</p>
                    <h2 class="fw-bold text-success">{{ $stats['diterima'] }}</h2>
                    <small class="text-secondary">Orang</small>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-body">
                    <p class="text-secondary mb-2">Menunggu Persetujuan</p>
                    <h2 class="fw-bold text-warning">{{ $stats['menunggu'] }}</h2>
                    <small class="text-secondary">Orang</small>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-body">
                    <p class="text-secondary mb-2">Peserta Ditolak</p>
                    <h2 class="fw-bold text-danger">{{ $stats['ditolak'] }}</h2>
                    <small class="text-secondary">Orang</small>
                </div>
            </div>
        </div>

    </div>

    @if(auth()->user()->role === 'admin_instansi')
        <div class="col-md-6 col-lg-4">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-body">
                    <h5>Atur Kuota Bidang</h5>
                    <p class="text-secondary">
                        Lihat daftar bidang dan ubah kuota peserta PKL.
                    </p>
                    <a href="{{ route('admin.fields.quota-index') }}" class="btn btn-danger">
                        Atur Kuota
                    </a>
                </div>
            </div>
        </div>
    @endif

    {{-- Statistik Sistem (Super Admin) --}}
    @if(auth()->user()->role === 'super_admin')
        <h5 class="fw-bold mb-3">Statistik Sistem</h5>

        <div class="row g-3 mb-4">

            <div class="col-md-3">
                <div class="card shadow-sm border-0 h-100">
                    <div class="card-body">
                        <p class="text-secondary mb-2">Total Akun Peserta</p>
                        <h3 class="fw-bold">{{ $stats['peserta'] }}</h3>
                    </div>
                </div>
            </div>

            <div class="col-md-3">
                <div class="card shadow-sm border-0 h-100">
                    <div class="card-body">
                        <p class="text-secondary mb-2">Admin Instansi</p>
                        <h3 class="fw-bold">{{ $stats['admin_instansi'] }}</h3>
                    </div>
                </div>
            </div>

            <div class="col-md-3">
                <div class="card shadow-sm border-0 h-100">
                    <div class="card-body">
                        <p class="text-secondary mb-2">Super Admin</p>
                        <h3 class="fw-bold">{{ $stats['super_admin'] }}</h3>
                    </div>
                </div>
            </div>

            <div class="col-md-3">
                <div class="card shadow-sm border-0 h-100">
                    <div class="card-body">
                        <p class="text-secondary mb-2">Bidang Aktif</p>
                        <h3 class="fw-bold">{{ $stats['bidang_aktif'] }}</h3>
                    </div>
                </div>
            </div>

        </div>
    @endif

    {{-- Peserta per Bidang --}}
    <div class="card shadow-sm border-0 mb-4">

        <div class="card-header bg-white py-3">
            <h5 class="fw-bold mb-0">Jumlah Peserta per Bidang</h5>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">

                <thead class="table-light">
                    <tr>
                        <th>Nama Bidang</th>
                        <th>Kuota</th>
                        <th>Diterima</th>
                        <th>Menunggu</th>
                        <th>Ditolak</th>
                        <th>Kuota Terpakai</th>
                        <th>Sisa Kuota</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse($fields as $field)
                        @php
                            $used = $field->diterima + $field->menunggu;
                            $remaining = max(0, $field->quota - $used);
                        @endphp

                        <tr>
                            <td>
                                <strong>{{ $field->name }}</strong>

                                @if(!$field->is_active)
                                    <span class="badge bg-secondary">Nonaktif</span>
                                @endif
                            </td>

                            <td>{{ $field->quota }}</td>
                            <td class="text-success fw-semibold">{{ $field->diterima }}</td>
                            <td class="text-warning fw-semibold">{{ $field->menunggu }}</td>
                            <td class="text-danger fw-semibold">{{ $field->ditolak }}</td>
                            <td>{{ $used }}</td>
                            <td>
                                <span class="badge {{ $remaining > 0 ? 'bg-success' : 'bg-danger' }}">
                                    {{ $remaining }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-secondary py-4">
                                Belum ada bidang yang tersedia.
                            </td>
                        </tr>
                    @endforelse

                </tbody>
            </table>
        </div>
    </div>

    {{-- Menu Pengelolaan --}}
    <h5 class="fw-bold mb-3">Menu Pengelolaan</h5>

    <div class="row g-3 mb-4">

        <div class="col-md-6 col-lg-4">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-body">
                    <h5>Pengajuan PKL</h5>
                    <p class="text-secondary">
                        Lihat, periksa, terima, dan tolak pengajuan peserta.
                    </p>
                    <a href="{{ route('admin.applications.index') }}"
                       class="btn btn-danger">
                        Kelola Pengajuan
                    </a>
                </div>
            </div>
        </div>

        @if(auth()->user()->role === 'super_admin')
            <div class="col-md-6 col-lg-4">
                <div class="card shadow-sm border-0 h-100">
                    <div class="card-body">
                        <h5>Kelola Bidang</h5>
                        <p class="text-secondary">
                            Tambah, ubah, dan atur bidang PKL.
                        </p>
                        <a href="{{ route('admin.fields.index') }}"
                           class="btn btn-danger">
                            Kelola Bidang
                        </a>
                    </div>
                </div>
            </div>

            <div class="col-md-6 col-lg-4">
                <div class="card shadow-sm border-0 h-100">
                    <div class="card-body">
                        <h5>Manajemen Admin</h5>
                        <p class="text-secondary">
                            Kelola akun Admin Instansi dan Super Admin.
                        </p>
                        <a href="{{ route('admin.admins.index') }}"
                           class="btn btn-danger">
                            Kelola Admin
                        </a>
                    </div>
                </div>
            </div>

            <div class="col-md-6 col-lg-4">
                <div class="card shadow-sm border-0 h-100">
                    <div class="card-body">
                        <h5>Riwayat Akun Admin</h5>
                        <p class="text-secondary">
                            Lihat riwayat perubahan akun administrator.
                        </p>
                        <a href="{{ route('admin.histories.index') }}"
                           class="btn btn-danger">
                            Lihat Riwayat
                        </a>
                    </div>
                </div>
            </div>

            <div class="col-md-6 col-lg-4">
                <div class="card shadow-sm border-0 h-100">
                    <div class="card-body">
                        <h5>Audit Log</h5>
                        <p class="text-secondary">
                            Periksa catatan aktivitas sistem.
                        </p>
                        <a href="{{ route('admin.audit-logs.index') }}"
                           class="btn btn-danger">
                            Lihat Audit Log
                        </a>
                    </div>
                </div>
            </div>
        @endif

    </div>

    {{-- Aktivitas Terbaru (Super Admin) --}}
    @if(auth()->user()->role === 'super_admin')
        <div class="card shadow-sm border-0 mb-4">

            <div class="card-header bg-white py-3">
                <h5 class="fw-bold mb-0">Aktivitas Terbaru Pengguna dan Admin</h5>
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">

                    <thead class="table-light">
                        <tr>
                            <th>Waktu</th>
                            <th>Pengguna</th>
                            <th>Peran</th>
                            <th>Aktivitas</th>
                            <th>Deskripsi</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse($activities as $activity)
                            <tr>
                                <td>
                                    {{ \Carbon\Carbon::parse($activity->created_at)->format('d/m/Y H:i') }}
                                </td>

                                <td>{{ $activity->user_name ?? 'Pengguna dihapus' }}</td>

                                <td>{{ $activity->user_role ?? '-' }}</td>

                                <td>{{ $activity->action }}</td>

                                <td>{{ $activity->description }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center text-secondary py-4">
                                    Belum ada aktivitas.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>

                </table>
            </div>

        </div>
    @endif

</div>

@endsection