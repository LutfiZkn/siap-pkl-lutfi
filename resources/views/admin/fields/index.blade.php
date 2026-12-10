@extends('admin.layout')
@section('title', 'Kelola Bidang')
@section('content')

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h3>Kelola Bidang PKL</h3>

        @if(auth()->user()->role === 'super_admin')
            <a href="{{ route('admin.fields.create') }}" class="btn btn-primary">
                + Tambah Bidang
            </a>
        @endif
    </div>

    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger">{{ session('error') }}</div>
    @endif

    @if($errors->has('quota'))
        <div class="alert alert-danger">{{ $errors->first('quota') }}</div>
    @endif

    <div class="card">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-striped align-middle">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Nama Bidang</th>
                            <th>Deskripsi</th>
                            <th>Kuota</th>
                            <th>Total Peserta Terdaftar (Semua Status)</th>
                            <th>Status</th>
                            <th width="300">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($fields as $field)
                            <tr>
                                <td>{{ $fields->firstItem() + $loop->index }}</td>
                                <td>{{ $field->name }}</td>
                                <td>{{ $field->description ?? '-' }}</td>

                                <td>
                                    @if(auth()->user()->role === 'admin_instansi')
                                        <form action="{{ route('admin.fields.update-quota', $field) }}"
                                              method="POST" class="d-flex gap-2">
                                            @csrf
                                            @method('PATCH')

                                            <input type="number"
                                                   name="quota"
                                                   min="0"
                                                   value="{{ $field->quota }}"
                                                   class="form-control form-control-sm"
                                                   style="width: 90px"
                                                   required>

                                            <button type="submit" class="btn btn-primary btn-sm">
                                                Simpan
                                            </button>
                                        </form>
                                    @else
                                        {{ $field->quota }}
                                    @endif
                                </td>

                                <td>{{ $field->applicants_count }}</td>

                                <td>
                                    @if($field->is_active)
                                        <span class="badge bg-success">Aktif</span>
                                    @else
                                        <span class="badge bg-secondary">Nonaktif</span>
                                    @endif
                                </td>

                                <td>
                                    @if(auth()->user()->role === 'super_admin')
                                        <a href="{{ route('admin.fields.edit', $field) }}"
                                           class="btn btn-warning btn-sm">
                                            Edit
                                        </a>

                                        <form action="{{ route('admin.fields.toggle-status', $field) }}"
                                              method="POST" class="d-inline">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="btn btn-secondary btn-sm">
                                                {{ $field->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                            </button>
                                        </form>

                                        <form action="{{ route('admin.fields.destroy', $field) }}"
                                              method="POST" class="d-inline"
                                              onsubmit="return confirm('Yakin ingin menghapus bidang ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-danger btn-sm">
                                                Hapus
                                            </button>
                                        </form>
                                    @else
                                        <span class="text-muted">Ubah kuota melalui kolom Kuota.</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center">
                                    Belum ada bidang PKL.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $fields->links() }}
        </div>
    </div>
</div>
@endsection
