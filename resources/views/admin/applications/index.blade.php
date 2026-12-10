@extends('admin.layout')
@section('content')

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3>Pengajuan PKL</h3>
            <p class="text-secondary mb-0">
                Daftar pengajuan PKL dari seluruh peserta.
            </p>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    <div class="card shadow-sm mb-4">
        <div class="card-body">
            <form action="{{ route('admin.applications.index') }}"
                  method="GET"
                  class="row g-2">

                <div class="col-md-5">
                    <input type="text"
                           name="search"
                           class="form-control"
                           placeholder="Cari nama atau email pemohon..."
                           value="{{ request('search') }}">
                </div>

                <div class="col-md-3">
                    <select name="status" class="form-select">
                        <option value="">Semua Status</option>
                        <option value="pending" @selected(request('status') === 'pending')>
                            Menunggu
                        </option>
                        <option value="accepted" @selected(request('status') === 'accepted')>
                            Diterima
                        </option>
                        <option value="rejected" @selected(request('status') === 'rejected')>
                            Ditolak
                        </option>
                    </select>
                </div>

                <div class="col-md-4 d-flex gap-2">
                    <button type="submit" class="btn btn-danger">
                        Cari
                    </button>

                    <a href="{{ route('admin.applications.index') }}"
                       class="btn btn-outline-secondary">
                        Reset
                    </a>
                </div>
            </form>
        </div>
    </div>

    <div class="card shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>No.</th>
                        <th>Pemohon</th>
                        <th>Bidang</th>
                        <th>Periode PKL</th>
                        <th>Jumlah Orang</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse($applications as $application)
                        <tr>
                            <td>
                                {{ $applications->firstItem() + $loop->index }}
                            </td>

                            <td>
                                <div class="fw-semibold">
                                    {{ $application->user->name }}
                                </div>
                                <small class="text-secondary">
                                    {{ $application->user->email }}
                                </small>
                            </td>

                            <td>
                                @foreach ($application->members->map(function ($member) use ($application) {
                                    return $member->field?->name ?? $application->field?->name;
                                })->unique()->filter() as $fieldName)
                                    <span class="badge bg-info text-dark mb-1">
                                        {{ $fieldName }}
                                    </span>
                                @endforeach
                            </td>

                            <td>
                                {{ $application->start_date->format('d/m/Y') }}
                                -
                                {{ $application->end_date->format('d/m/Y') }}
                            </td>

                            <td>{{ $application->members_count }} orang</td>

                            <td>
                                @if($application->status === 'pending')
                                    <span class="badge bg-warning text-dark">Menunggu</span>
                                @elseif($application->status === 'accepted')
                                    <span class="badge bg-success">Diterima</span>
                                @elseif($application->status === 'rejected')
                                    <span class="badge bg-danger">Ditolak</span>
                                @else
                                    <span class="badge bg-secondary">
                                        {{ ucfirst($application->status) }}
                                    </span>
                                @endif
                            </td>

                            <td>
                                <a href="{{ route('admin.applications.show', $application) }}"
                                   class="btn btn-sm btn-outline-primary">
                                    Detail
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-4 text-secondary">
                                Belum ada pengajuan PKL.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-3">
        {{ $applications->links() }}
    </div>
</div>
@endsection
