@extends('admin.layout')
@section('content')

<div class="container-fluid">
    <h3 class="mb-4">Audit Log</h3>

    <div class="card">
        <div class="card-body">

            <form action="{{ route('admin.audit-logs.index') }}"
                  method="GET" class="mb-3">
                <div class="input-group">
                    <input type="text"
                           name="search"
                           class="form-control"
                           placeholder="Cari pengguna, aktivitas, atau IP address..."
                           value="{{ request('search') }}">

                    <button type="submit" class="btn btn-primary">
                        Cari
                    </button>

                    <a href="{{ route('admin.audit-logs.index') }}"
                       class="btn btn-secondary">
                        Reset
                    </a>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-bordered table-striped">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Pengguna</th>
                            <th>Aktivitas</th>
                            <th>Keterangan</th>
                            <th>IP Address</th>
                            <th>Browser / Perangkat</th>
                            <th>Waktu</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse($logs as $log)
                            <tr>
                                <td>{{ $logs->firstItem() + $loop->index }}</td>
                                <td>
                                    {{ $log->user?->name ?? 'Akun dihapus' }}
                                </td>
                                <td>{{ $log->action }}</td>
                                <td>{{ $log->description ?? '-' }}</td>
                                <td>{{ $log->ip_address ?? '-' }}</td>
                                <td>
                                    <small>{{ $log->user_agent ?? '-' }}</small>
                                </td>
                                <td>
                                    {{ $log->created_at->format('d-m-Y H:i:s') }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center">
                                    Belum ada aktivitas tercatat.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $logs->links() }}

        </div>
    </div>
</div>
@endsection
