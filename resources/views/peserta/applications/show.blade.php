@extends('layouts.peserta')
@section('title', 'Detail Pengajuan - SIAP PKL')
@section('content')

    <div class="mb-4">
        <a href="{{ route('peserta.applications.index') }}"
           class="text-decoration-none">
            &larr; Kembali ke Pengajuan Saya
        </a>

        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
            <h2 class="mt-2">Detail Pengajuan PKL</h2>

            @if ($application->status === 'pending')
                <a href="{{ route('peserta.applications.edit', $application) }}"
                    class="btn btn-warning">
                    Edit Pengajuan
                </a>
            @endif
        </div>
    </div>

    <div class="card shadow-sm mb-4">
        <div class="card-header bg-white fw-bold">
            Informasi Pengajuan
        </div>

        <div class="card-body">
            <div class="row mb-3">
                <div class="col-md-4 text-secondary">Bidang</div>
                <div class="col-md-8 fw-semibold">{{ $application->field->name }}</div>
            </div>

            <div class="row mb-3">
                <div class="col-md-4 text-secondary">Tanggal Mulai</div>
                <div class="col-md-8">
                    {{ $application->start_date->format('d F Y') }}
                </div>
            </div>

            <div class="row mb-3">
                <div class="col-md-4 text-secondary">Tanggal Selesai</div>
                <div class="col-md-8">
                    {{ $application->end_date->format('d F Y') }}
                </div>
            </div>

            <div class="row mb-3">
                <div class="col-md-4 text-secondary">Jumlah Anggota</div>
                <div class="col-md-8">{{ $application->members->count() }} orang</div>
            </div>

            <div class="row">
                <div class="col-md-4 text-secondary">Status</div>
                <div class="col-md-8">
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
                </div>
            </div>

            @if ($application->notes)
                <hr>
                <div class="fw-semibold mb-1">Catatan Admin</div>
                <p class="mb-0">{{ $application->notes }}</p>
            @endif
        </div>
    </div>

    <div class="card shadow-sm mb-4">
        <div class="card-header bg-white fw-bold">
            Data Anggota Kelompok
        </div>

        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th>No.</th>
                        <th>Nama</th>
                        <th>Email</th>
                        <th>Sekolah / Kampus</th>
                        <th>Jurusan</th>
                        <th>Bidang</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($application->members as $member)
                        <tr>
                            <td>{{ $loop->iteration }}</td>
                            <td>
                                {{ $member->name }}
                                @if ($loop->first)
                                    <span class="badge bg-secondary">Pemohon</span>
                                @endif
                            </td>
                            <td>{{ $member->email ?? '-' }}</td>
                            <td>{{ $member->school }}</td>
                            <td>{{ $member->major ?? '-' }}</td>
                            <td>
                                {{ $member->field?->name ?? $application->field?->name ?? '-' }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div class="card shadow-sm mb-4">
        <div class="card-header bg-white fw-bold">
            Dokumen Pendukung
        </div>

        <div class="card-body">
            @forelse ($application->documents as $document)
                <div class="d-flex justify-content-between align-items-center border-bottom py-2">
                    <div>
                        <div class="fw-semibold">{{ $document->document_type }}</div>
                        <small class="text-secondary">{{ $document->file_name }}</small>
                    </div>

                    <a href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($document->file_path) }}"
                       target="_blank"
                       class="btn btn-sm btn-outline-primary">
                        Lihat File
                    </a>
                </div>
            @empty
                <p class="text-secondary mb-0">
                    Tidak ada dokumen yang diunggah.
                </p>
            @endforelse
        </div>
    </div>

    <div class="card shadow-sm">
        <div class="card-header bg-white fw-bold">
            Riwayat Status Pengajuan
        </div>

        <div class="card-body">
            @forelse ($application->statusHistories as $history)
                <div class="border-start border-3 ps-3 pb-3 mb-3">
                    <div class="fw-semibold">
                        @if ($history->new_status === 'pending')
                            Menunggu
                        @elseif ($history->new_status === 'accepted')
                            Diterima
                        @elseif ($history->new_status === 'rejected')
                            Ditolak
                        @else
                            {{ ucfirst($history->new_status) }}
                        @endif
                    </div>

                    <small class="text-secondary">
                        {{ $history->created_at->format('d/m/Y H:i') }}
                        ·
                        {{ $history->changedBy->name ?? 'Sistem' }}
                    </small>

                    @if ($history->notes)
                        <p class="mb-0 mt-1">{{ $history->notes }}</p>
                    @endif
                </div>
            @empty
                <p class="text-secondary mb-0">
                    Belum ada riwayat status.
                </p>
            @endforelse
        </div>
    </div>
@endsection
