@extends('admin.layout')
@section('title', 'Tambah Bidang')
@section('content')

<div class="container">
    <h3 class="mb-4">Tambah Bidang PKL</h3>

    <div class="card">
        <div class="card-body">
            <form action="{{ route('admin.fields.store') }}" method="POST">
                @csrf

                <div class="mb-3">
                    <label class="form-label">Nama Bidang</label>
                    <input type="text" name="name"
                           class="form-control"
                           value="{{ old('name') }}" required>
                    @error('name')
                        <div class="text-danger">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-3">
                    <label class="form-label">Deskripsi</label>
                    <textarea name="description" class="form-control"
                              rows="4">{{ old('description') }}</textarea>
                    @error('description')
                        <div class="text-danger">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-3">
                    <label class="form-label">Kuota Peserta</label>
                    <input type="number" name="quota"
                           class="form-control"
                           min="0" value="{{ old('quota', 0) }}" required>
                    @error('quota')
                        <div class="text-danger">{{ $message }}</div>
                    @enderror
                </div>

                <button type="submit" class="btn btn-primary">
                    Simpan
                </button>

                <a href="{{ route('admin.fields.index') }}"
                   class="btn btn-secondary">
                    Kembali
                </a>
            </form>
        </div>
    </div>
</div>
@endsection
