@extends('layouts.peserta')
@section('title', 'Buat Pengajuan PKL - SIAP PKL')
@section('content')

    <div class="mb-4">
        <a href="{{ route('dashboard') }}" class="text-decoration-none">
            &larr; Kembali ke Dashboard
        </a>
        <h2 class="mt-2">Form Pengajuan PKL</h2>
        <p class="text-secondary">
            Isi data pengajuan PKL dengan benar.
        </p>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger">
            <strong>Periksa kembali data berikut:</strong>
            <ul class="mb-0 mt-2">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('peserta.applications.store') }}"
          method="POST"
          enctype="multipart/form-data">
        @csrf

        <div class="card shadow-sm mb-4">
            <div class="card-header bg-white fw-bold">
                Informasi Pengajuan
            </div>

            <div class="card-body">
                <div class="mb-3">
                    <label class="form-label">Bidang PKL</label>  
                        <select name="field_id" id="field_id" class="form-select" required>
                            <option value="">-- Pilih Bidang --</option>

                            @foreach ($fields as $field)
                                @php
                                    $used = $quotaUsage[$field->id] ?? 0;
                                    $remaining = max(0, $field->quota - $used);
                                @endphp

                                <option
                                    value="{{ $field->id }}"
                                    data-remaining="{{ $remaining }}"
                                    {{ old('field_id') == $field->id ? 'selected' : '' }}
                                    {{ $remaining < 1 ? 'disabled' : '' }}
                                >
                                    {{ $field->name }}
                                    (Sisa kuota: {{ $remaining }} orang)
                                </option>
                            @endforeach
                        </select>

                        <div id="quota-info" class="form-text mt-2">
                            Pilih bidang untuk melihat sisa kuota.
                        </div>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Tanggal Mulai PKL</label>
                        <input type="date"
                               name="start_date"
                               class="form-control"
                               min="{{ now()->toDateString() }}"
                               value="{{ old('start_date') }}"
                               required>
                    </div>

                    <div class="col-md-6 mb-3">
                        <label class="form-label">Tanggal Selesai PKL</label>
                        <input type="date"
                               name="end_date"
                               class="form-control"
                               min="{{ now()->toDateString() }}"
                               value="{{ old('end_date') }}"
                               required>
                    </div>
                </div>
            </div>
        </div>

        <div class="card shadow-sm mb-4">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <div>
                    <strong>Data Anggota</strong>
                    <div class="small text-secondary">
                        Maksimal orang mengikuti sisa kuota di bidang yang dipilih.
                    </div>
                </div>

                <button type="button" id="add-member"
                        class="btn btn-sm btn-outline-danger">
                    + Tambah Anggota
                </button>
            </div>

            <div class="card-body">
                <div id="members-container">
                    @php
                        $oldMembers = old('members', [[
                            'name' => auth()->user()->name,
                            'email' => auth()->user()->email,
                            'school' => '',
                            'major' => '',
                        ]]);
                    @endphp

                    @foreach ($oldMembers as $index => $member)
                        <div class="member-item border rounded p-3 mb-3">
                            <div class="d-flex justify-content-between mb-3">
                                <strong class="member-title">
                                    {{ $index === 0 ? 'Pemohon Utama' : 'Anggota ' . ($index + 1) }}
                                </strong>

                                @if ($index > 0)
                                    <button type="button"
                                            class="btn btn-sm btn-outline-danger remove-member">
                                        Hapus
                                    </button>
                                @endif
                            </div>

                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Nama Lengkap</label>
                                    <input type="text"
                                           name="members[{{ $index }}][name]"
                                           class="form-control"
                                           value="{{ $member['name'] ?? '' }}"
                                           required>
                                </div>

                                <div class="col-md-6 mb-3">
                                    <label class="form-label">
                                        Email <span class="text-danger">*</span>
                                    </label>
                                    <input type="email"
                                           name="members[{{ $index }}][email]"
                                           class="form-control"
                                           value="{{ $member['email'] ?? '' }}" 
                                           required>
                                </div>

                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Asal Sekolah / Kampus</label>
                                    <input type="text"
                                           name="members[{{ $index }}][school]"
                                           class="form-control"
                                           value="{{ $member['school'] ?? '' }}"
                                           required>
                                </div>

                                <div class="col-md-6 mb-3">
                                    <label class="form-label">
                                        Jurusan <span class="text-danger">*</span>
                                    </label>
                                    <input type="text"
                                           name="members[{{ $index }}][major]"
                                           class="form-control"
                                           value="{{ $member['major'] ?? '' }}"
                                           required>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="small text-secondary">
                    Pemohon utama adalah akun yang sedang login. Data teman dapat ditambahkan menggunakan tombol Tambah Anggota.
                </div>
            </div>
        </div>

        <div class="card shadow-sm mb-4">
            <div class="card-header bg-white fw-bold">
                Dokumen Pendukung (Wajib)
            </div>

            <div class="card-body">
                <p class="small text-secondary">
                    Wajib mengunggah minimal satu Surat Pengantar atau Surat Permohonan PKL.
                    Dokumen tambahan lainnya bersifat opsional.
                </p>

                <div id="documents-container"></div>

                <button type="button" id="add-document"
                        class="btn btn-outline-secondary btn-sm">
                    + Tambah Dokumen
                </button>
            </div>
        </div>

        <div class="d-flex justify-content-end gap-2">
            <a href="{{ route('dashboard') }}"
               class="btn btn-secondary">
                Batal
            </a>

            <button type="submit" class="btn btn-danger">
                Kirim Pengajuan
            </button>
        </div>
    </form>
@endsection

@push('scripts')
<script> 
    const membersContainer = document.getElementById('members-container');
    const addMemberButton = document.getElementById('add-member');
    const fieldSelect = document.getElementById('field_id');
    const quotaInfo = document.getElementById('quota-info');
    const submitButton = document.querySelector('button[type="submit"]');

    let maxMembers = 0;

    function updateMemberTitles() {
        const items = membersContainer.querySelectorAll('.member-item');

        items.forEach((item, index) => {
            item.querySelector('.member-title').textContent =
                index === 0 ? 'Pemohon Utama' : 'Anggota ' + (index + 1);

            let removeButton = item.querySelector('.remove-member');

            if (index === 0 && removeButton) {
                removeButton.remove();
            }

            if (index > 0 && !removeButton) {
                const button = document.createElement('button');
                button.type = 'button';
                button.className = 'btn btn-sm btn-outline-danger remove-member';
                button.textContent = 'Hapus';
                item.querySelector('.d-flex').appendChild(button);
            }
        });
    }

    function reindexMembers() {
        const items = membersContainer.querySelectorAll('.member-item');

        items.forEach((item, index) => {
            item.querySelectorAll('input').forEach(input => {
                input.name = input.name.replace(
                    /members\[\d+\]/,
                    'members[' + index + ']'
                );
            });
        });

        updateMemberTitles();

        addMemberButton.disabled = items.length >= maxMembers || maxMembers < 1;
    }

    function updateQuota() {
        const selectedOption = fieldSelect.options[fieldSelect.selectedIndex];

        if (!fieldSelect.value) {
            maxMembers = 8;
            quotaInfo.textContent = 'Pilih bidang untuk melihat sisa kuota.';
        } else {
            const remaining = Number(selectedOption.dataset.remaining);

            maxMembers = remaining;

            quotaInfo.textContent = remaining > 0
                ? `Sisa kuota bidang ini ${remaining} orang. Maksimal anggota dalam pengajuan ini ${maxMembers} orang.`
                : 'Kuota bidang ini sudah penuh. Silakan pilih bidang lain.';
        }

        submitButton.disabled = maxMembers < 1;
        reindexMembers();
    }

    addMemberButton.addEventListener('click', () => {
        const items = membersContainer.querySelectorAll('.member-item');

        if (items.length >= maxMembers) {
            return;
        }

        const index = items.length;

        const html = `
            <div class="member-item border rounded p-3 mb-3">
                <div class="d-flex justify-content-between mb-3">
                    <strong class="member-title">Anggota ${index + 1}</strong>
                    <button type="button" class="btn btn-sm btn-outline-danger remove-member">
                        Hapus
                    </button>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Nama Lengkap</label>
                        <input type="text" name="members[${index}][name]" class="form-control" required>
                    </div>

                    <div class="col-md-6 mb-3">
                        <label class="form-label">
                            Email <span class="text-danger">*</span>
                        </label>
                        <input type="email" name="members[${index}][email]" class="form-control" required>
                    </div>

                    <div class="col-md-6 mb-3">
                        <label class="form-label">Asal Sekolah / Kampus</label>
                        <input type="text" name="members[${index}][school]" class="form-control" required>
                    </div>

                    <div class="col-md-6 mb-3">
                        <label class="form-label">
                            Jurusan <span class="text-danger">*</span>
                        </label>
                        <input type="text" name="members[${index}][major]" class="form-control" required>
                    </div>
                </div>
            </div>
        `;

        membersContainer.insertAdjacentHTML('beforeend', html);
        reindexMembers();
    });

    membersContainer.addEventListener('click', event => {
        if (event.target.classList.contains('remove-member')) {
            event.target.closest('.member-item').remove();
            reindexMembers();
        }
    });

    fieldSelect.addEventListener('change', updateQuota);

    updateQuota();

    //Dokumen
    const documentsContainer = document.getElementById('documents-container');
    const addDocumentButton = document.getElementById('add-document');

    function reindexDocuments() {
        documentsContainer.querySelectorAll('.document-item').forEach((item, index) => {
            item.querySelector('[data-document-type]').name = `documents[${index}][type]`;
            item.querySelector('[data-document-file]').name = `documents[${index}][file]`;
        });
    }

    function addDocument() {
        const html = `
            <div class="document-item border rounded p-3 mb-3">
                <div class="mb-2">
                    <label class="form-label">Nama / Jenis Dokumen</label>
                    <input type="text"
                           data-document-type
                           class="form-control"
                           placeholder="Contoh: Surat Pengantar atau Surat Permohonan PKL"
                           required>
                </div>

                <div class="mb-2">
                    <label class="form-label">File Dokumen</label>
                    <input type="file"
                           data-document-file
                           class="form-control"
                           required>
                </div>

                <button type="button" class="btn btn-sm btn-outline-danger remove-document">
                    Hapus Dokumen
                </button>
            </div>
        `;

        documentsContainer.insertAdjacentHTML('beforeend', html);
        reindexDocuments();
    }

    // Otomatis tampilkan satu kolom dokumen wajib
    addDocument();

    addDocumentButton.addEventListener('click', addDocument);

    documentsContainer.addEventListener('click', event => {
        if (event.target.classList.contains('remove-document')) {
            event.target.closest('.document-item').remove();
            reindexDocuments();
        }
    });

    reindexMembers();
</script>
@endpush
