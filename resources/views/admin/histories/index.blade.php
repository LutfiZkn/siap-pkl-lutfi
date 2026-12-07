@extends('admin.layout')
@section('title', 'Riwayat Akun Admin')
@section('content')

<div class="mb-4">
    <h3 class="fw-bold mb-1">Riwayat Akun Admin</h3>
    <p class="text-muted mb-0">
        Catatan aktivitas pengelolaan akun Admin Instansi.
    </p>
</div>

@if (session('success'))
    <div class="alert alert-success">
        {{ session('success') }}
    </div>
@endif

<div class="card border-0 shadow-sm">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Pelaku</th>
                        <th>Akun Target</th>
                        <th>Aktivitas</th>
                        <th>Keterangan</th>
                        <th>Waktu</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse ($histories as $history)
                        <tr>
                            <td>
                                {{ $histories->firstItem() + $loop->index }}
                            </td>

                            <td>
                                {{ $history->admin?->name ?? 'Akun dihapus' }}
                            </td>

                            <td>
                                {{ $history->targetUser?->username
                                    ?? 'Akun sudah dihapus' }}
                            </td>

                            <td>
                                @php
                                    $labels = [
                                        'create' => 'Membuat akun',
                                        'updated' => 'Mengubah akun',
                                        'activated' => 'Mengaktifkan akun',
                                        'deactivated' => 'Menonaktifkan akun',
                                        'deleted' => 'Menghapus akun',
                                    ];
                                @endphp

                                <span class="badge bg-primary">
                                    {{ $labels[$history->action] ?? $history->action }}
                                </span>
                            </td>

                            <td>{{ $history->description ?? '-' }}</td>

                            <td>
                                {{ $history->created_at->format('d-m-Y H:i') }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-muted py-4">
                                Belum ada riwayat aktivitas admin.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $histories->links() }}
    </div>
</div>
@endsection
