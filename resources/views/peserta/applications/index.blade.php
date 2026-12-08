@extends('layouts.peserta')
@section('title', 'Pengajuan Saya - SIAP PKL')
@section('content')

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2>Pengajuan Saya</h2>
            <p class="text-secondary mb-0">Daftar pengajuan PKL Anda.</p>
        </div>

        <a href="{{ route('peserta.applications.create') }}"
           class="btn btn-danger">
            + Pengajuan Baru
        </a>
    </div>

    @if ($applications->isEmpty())
        <div class="card shadow-sm">
            <div class="card-body text-center py-5">
                <h5>Belum Ada Pengajuan</h5>
                <p class="text-secondary">
                    Anda belum memiliki pengajuan PKL.
                </p>
                <a href="{{ route('peserta.applications.create') }}"
                   class="btn btn-danger">
                    Buat Pengajuan
                </a>
            </div>
        </div>
    @else
        <div class="card shadow-sm">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>No.</th>
                            <th>Bidang</th>
                            <th>Tanggal PKL</th>
                            <th>Anggota</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($applications as $application)
                            <tr>
                                <td>
                                    {{ $applications->firstItem() + $loop->index }}
                                </td>
                                <td>{{ $application->field->name }}</td>
                                <td>
                                    {{ $application->start_date->format('d/m/Y') }}
                                    -
                                    {{ $application->end_date->format('d/m/Y') }}
                                </td>
                                <td>{{ $application->members_count ?? $application->members()->count() }} orang</td>
                                <td>
                                    @if ($application->status === 'pending')
                                        <span class="badge bg-warning text-dark">Menunggu</span>
                                    @elseif ($application->status === 'accepted')
                                        <span class="badge bg-success">Diterima</span>
                                    @elseif ($application->status === 'rejected')
                                        <span class="badge bg-danger">Ditolak</span>
                                    @else
                                        <span class="badge bg-secondary">
                                            {{ ucfirst($application->status) }}
                                        </span>
                                    @endif
                                </td>
                                <td>
                                    <a href="{{ route('peserta.applications.show', $application) }}"
                                       class="btn btn-sm btn-outline-primary">
                                        Detail
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="mt-3">
            {{ $applications->links() }}
        </div>
    @endif
@endsection
