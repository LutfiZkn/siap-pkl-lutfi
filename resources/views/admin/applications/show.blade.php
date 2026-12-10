@extends('admin.layout')
@section('content')

@if (session('success'))
    <div class="alert alert-success">
        {{ session('success') }}
    </div>
@endif

@if ($errors->any())
    <div class="alert alert-danger">
        <ul class="mb-0">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="container-fluid">

    <div class="mb-4">
        <a href="{{ route('admin.applications.index') }}"
           class="text-decoration-none">
            &larr; Kembali ke Daftar Pengajuan
        </a>

        <h3 class="mt-2">Detail Pengajuan PKL</h3>
        <p class="text-secondary mb-0">
            Nomor pengajuan: #{{ $application->id }}
        </p>
    </div>

    {{-- Informasi Pengajuan --}}
    <div class="card shadow-sm mb-4">
        <div class="card-header bg-white fw-bold">
            Informasi Pengajuan
        </div>

        <div class="card-body">
            <div class="row mb-3">
                <div class="col-md-3 text-secondary">Pemohon Utama</div>
                <div class="col-md-9 fw-semibold">
                    {{ $application->user?->name ?? $application->members->first()?->name ?? '-'}}
                </div>
            </div>

            <div class="row mb-3">
                <div class="col-md-3 text-secondary">Email Akun</div>
                <div class="col-md-9">
                    {{ $application->user->email ?? $application->members->first()?->email ?? '-'}}
                </div>
            </div>

            <div class="row mb-3">
                <div class="col-md-3 text-secondary">Bidang</div>
                <div class="col-md-9">
                    {{ $application->field->name ?? '-'}}
                </div>
            </div>

            <div class="row mb-3">
                <div class="col-md-3 text-secondary">Tanggal Mulai</div>
                <div class="col-md-9">
                    {{ $application->start_date?->format('d F Y') ?? '-'}}
                </div>
            </div>

            <div class="row mb-3">
                <div class="col-md-3 text-secondary">Tanggal Selesai</div>
                <div class="col-md-9">
                    {{ $application->end_date?->format('d F Y') ?? '-'}}
                </div>
            </div>

            <div class="row">
                <div class="col-md-3 text-secondary">Status</div>
                <div class="col-md-9">
                    @if($application->status === 'pending')
                        <span class="badge bg-warning text-dark">Menunggu</span>
                    @elseif($application->status === 'accepted')
                        <span class="badge bg-success">Diterima</span>
                    @elseif($application->status === 'rejected')
                        <span class="badge bg-danger">Ditolak</span>
                    @endif
                </div>
            </div>

            @if($application->notes)
                <hr>
                <strong>Catatan Admin:</strong>
                <p class="mb-0">{{ $application->notes }}</p>
            @endif
        </div>
    </div>

    {{-- Data Anggota --}}
    <div class="card mb-4">
        <div class="card-header">
            <strong>Anggota Kelompok</strong>
        </div>

        <div class="card-body">
            @if ($application->status === 'pending')
                <form action="{{ route('admin.applications.move-members', $application) }}" method="POST">
                    @csrf
                    @method('PATCH')

                    <div class="alert alert-info">
                        Centang anggota yang ingin dipindahkan, kemudian pilih bidang tujuan.
                    </div>
            @endif

            <div class="table-responsive">
                <table class="table table-bordered table-striped">
                    <thead>
                        <tr>
                            @if ($application->status === 'pending')
                                <th>Pilih</th>
                            @endif
                            <th>No</th>
                            <th>Nama</th>
                            <th>Email</th>
                            <th>Sekolah/Kampus</th>
                            <th>Jurusan</th>
                            <th>Bidang</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse ($application->members as $member)
                            <tr>
                                @if ($application->status === 'pending')
                                    <td>
                                        <input
                                            type="checkbox"
                                            name="member_ids[]"
                                            value="{{ $member->id }}"
                                            class="form-check-input">
                                    </td>
                                @endif

                                <td>{{ $loop->iteration }}</td>
                                <td>{{ $member->name }}</td>
                                <td>{{ $member->email }}</td>
                                <td>{{ $member->school }}</td>
                                <td>{{ $member->major }}</td>
                                <td>
                                    {{ $member->field?->name ?? $application->field?->name ?? '-' }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $application->status === 'pending' ? 7 : 6 }}" class="text-center">
                                    Belum ada anggota.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($application->status === 'pending')
                <div class="row align-items-end">
                    <div class="col-md-6">
                        <label for="field_id" class="form-label">
                            Pindahkan ke Bidang
                        </label>

                        <select name="field_id" id="field_id" class="form-select" required>
                            <option value="">-- Pilih bidang tujuan --</option>
                            @foreach ($fields as $field)
                                <option value="{{ $field->id }}">
                                    {{ $field->name }} (Kuota: {{ $field->quota }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-6 mt-3 mt-md-0">
                        <button type="submit" class="btn btn-primary" onclick="return confirm('Pindahkan anggota yang dipilih ke bidang tersebut?')">
                            Pindahkan Anggota Terpilih
                        </button>
                    </div>
                </div>

                </form>
            @endif
        </div>
    </div>

    {{-- Dokumen --}}
    <div class="card shadow-sm mb-4">
        <div class="card-header bg-white fw-bold">
            Dokumen Pengajuan
        </div>

        <div class="card-body">
            @forelse($application->documents as $document)
                <div class="d-flex justify-content-between align-items-center border-bottom py-3 flex-wrap gap-2">
                    <div>
                        <div class="fw-semibold">
                            {{ $document->document_type }}
                        </div>
                        <small class="text-secondary">
                            {{ $document->file_name }}
                        </small>
                    </div>

                    <div class="d-flex gap-2">
                        <button type="button"
                                class="btn btn-sm btn-outline-primary"
                                data-bs-toggle="modal"
                                data-bs-target="#previewDocument{{ $document->id }}">
                            Lihat File
                        </button>

                        <a href="{{ route('admin.applications.documents.download', [
                            'application' => $application->id,
                            'document' => $document->id
                        ]) }}"
                            class="btn btn-sm btn-primary">
                             Unduh
                        </a>
                    </div>
                </div>

                {{-- Modal Preview --}}
                <div class="modal fade"
                     id="previewDocument{{ $document->id }}"
                     tabindex="-1"
                     aria-hidden="true">
                    <div class="modal-dialog modal-xl modal-dialog-centered">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title">
                                    {{ $document->file_name }}
                                </h5>
                                <button type="button"
                                        class="btn-close"
                                        data-bs-dismiss="modal">
                                </button>
                            </div>

                            <div class="modal-body text-center">
                                @php
                                    $extension = strtolower(pathinfo($document->file_name, PATHINFO_EXTENSION));
                                    $fileUrl = asset('storage/' . $document->file_path);
                                    $imageExtensions = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp'];
                                    $officeExtensions = ['doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx'];
                                @endphp

                                @if(in_array($extension, $imageExtensions))
                                    <img src="{{ $fileUrl }}"
                                         class="img-fluid"
                                         style="max-height: 70vh;">

                                @elseif($extension === 'pdf')
                                    <iframe src="{{ $fileUrl }}"
                                            width="100%"
                                            height="650"
                                            style="border: none;">
                                    </iframe>

                                @elseif(in_array($extension, $officeExtensions))
                                    <iframe
                                        src="https://docs.google.com/gview?url={{ urlencode($fileUrl) }}&embedded=true"
                                        width="100%"
                                        height="650"
                                        style="border: none;">
                                    </iframe>

                                @else
                                    <p>
                                        Preview langsung tidak tersedia untuk format
                                        {{ strtoupper($extension ?: 'FILE') }}.
                                    </p>
                                    <a href="{{ route('admin.applications.documents.download', [
                                        'application' => $application->id,
                                        'document' => $document->id
                                    ]) }}"
                                    class="btn btn-primary">
                                        Unduh untuk Melihat
                                    </a>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            @empty
                <p class="text-secondary mb-0">
                    Peserta tidak mengunggah dokumen.
                </p>
            @endforelse
        </div>
    </div>

    {{-- Riwayat Status --}}
    <div class="card shadow-sm">
        <div class="card-header bg-white fw-bold">
            Riwayat Status Pengajuan
        </div>

        <div class="card-body">
            @forelse($application->statusHistories->sortBy('created_at') as $history)
                <div class="border-start border-3 ps-3 pb-3 mb-3">
                    <strong>
                        {{ ucfirst($history->new_status) }}
                    </strong>

                    <div class="small text-secondary">
                        {{ $history->created_at->format('d/m/Y H:i') }}
                        ·
                        {{ $history->changedBy->name ?? 'Sistem' }}
                    </div>

                    @if($history->notes)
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
</div>

{{-- Proses Pengajuan --}}
@if($application->status === 'pending')
    <div class="card shadow-sm mt-4">
        <div class="card-header bg-white fw-bold">
            Proses Pengajuan
        </div>

        <div class="card-body">

            @if($errors->any())
                <div class="alert alert-danger">
                    <ul class="mb-0">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <p class="text-secondary">
                Periksa data peserta sebelum menerima/menolak pengajuan.
            </p>

            <div class="row g-3">

                {{-- Form Terima --}}
                <div class="col-md-6">
                    <form action="{{ route('admin.applications.update-status', $application) }}"
                          method="POST"
                          onsubmit="return confirm('Yakin ingin menerima pengajuan ini?')">
                        @csrf
                        @method('PATCH')

                        <input type="hidden" name="status" value="accepted">

                        <button type="submit" class="btn btn-success w-100">
                            Terima Pengajuan
                        </button>
                    </form>
                </div>

                {{-- Form Tolak --}}
                <div class="col-md-6">
                    <button type="button"
                            class="btn btn-danger w-100"
                            data-bs-toggle="collapse"
                            data-bs-target="#formPenolakan">
                        Tolak Pengajuan
                    </button>
                </div>

            </div>

            {{-- Form Alasan Penolakan --}}
            <div class="collapse mt-3" id="formPenolakan">
                <div class="border rounded p-3">
                    <form action="{{ route('admin.applications.update-status', $application) }}"
                          method="POST"
                          onsubmit="return confirm('Yakin ingin menolak pengajuan ini?')">
                        @csrf
                        @method('PATCH')

                        <input type="hidden" name="status" value="rejected">

                        <div class="mb-3">
                            <label class="form-label fw-semibold">
                                Alasan Penolakan
                            </label>

                            <textarea name="notes"
                                      class="form-control"
                                      rows="4"
                                      maxlength="2000"
                                      required
                                      placeholder="Tuliskan alasan penolakan pengajuan...">{{ old('notes') }}</textarea>
                        </div>

                        <button type="submit" class="btn btn-danger">
                            Konfirmasi Penolakan
                        </button>
                    </form>
                </div>
            </div>

        </div>
    </div>
@else
    <div class="alert alert-info mt-4">
        Pengajuan ini sudah diproses dan tidak dapat diubah kembali.
    </div>
@endif
@endsection
