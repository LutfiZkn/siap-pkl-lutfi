@extends('layouts.peserta')
@section('title', 'Edit Pengajuan PKL - SIAP PKL')
@section('content')

    <div class="mb-4">
        <a href="{{ route('peserta.applications.show', $application) }}" class="text-decoration-none">
            &larr; Kembali ke Detail Pengajuan
        </a>
        <h2 class="mt-2">Edit Pengajuan PKL</h2>
        <p class="text-secondary">
            Perbaiki data pengajuan PKL Anda. Status pengajuan tetap Menunggu.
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

    <form action="{{ route('peserta.applications.update', $application) }}"
          method="POST"
          enctype="multipart/form-data">
        @csrf
        @method('PUT')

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
                                {{ old('field_id', $application->field_id) == $field->id ? 'selected' : '' }}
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
                               value="{{ old('start_date', $application->start_date->format('Y-m-d')) }}"
                               required>
                    </div>

                    <div class="col-md-6 mb-3">
                        <label class="form-label">Tanggal Selesai PKL</label>
                        <input type="date"
                               name="end_date"
                               class="form-control"
                               min="{{ now()->toDateString() }}"
                               value="{{ old('end_date', $application->end_date->format('Y-m-d')) }}"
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
                        Maksimal jumlah orang mengikuti sisa kuota bidang yang dipilih.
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
                        $oldMembers = old('members', $application->members->map(function ($member) {
                            return [
                                'name' => $member->name,
                                'email' => $member->email,
                                'school' => $member->school,
                                'major' => $member->major,
                            ];
                        })->toArray());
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
                    Pemohon utama adalah akun yang sedang login. Data teman dapat ditambahkan atau dihapus.
                </div>
            </div>
        </div>

        <div class="card shadow-sm mb-4">
            <div class="card-header bg-white fw-bold">
                Dokumen Pengajuan (Wajib)
            </div>

            <div class="card-body">
                <p class="small text-secondary">
                    Kamu bisa menghapus dokumen lama atau menambahkan dokumen baru.
                    Pastikan minimal satu Surat Pengantar atau Surat Permohonan PKL tetap tersedia.
                </p>

                @if ($application->documents->isNotEmpty())
                    <div class="mb-3">
                        <strong>Dokumen yang sudah diunggah:</strong>

                            @foreach ($application->documents as $document)
                                <div class="border rounded p-3 mb-2 d-flex justify-content-between align-items-center">
                                    <div>
                                        <strong>{{ $document->document_type }}</strong>
                                        <div class="small text-secondary"> 
                                            {{ $document->file_name }}
                                        </div>
                                    </div>

                                    <div>
                                        <input type="checkbox"
                                               name="delete_documents[]"
                                               value="{{ $document->id }}"
                                               id="delete-document-{{ $document->id }}"
                                               class="form-check-input">

                                        <label for="delete-document-{{ $document->id }}" class="form-check-label text-danger">
                                            Hapus
                                        </label>
                                    </div>
                                </div>
                            @endforeach
                    </div>
                @else
                    <p class="text-secondary small">Belum ada dokumen yang diunggah.</p>
                @endif

                <div id="documents-container"></div>

                <button type="button" id="add-document"
                        class="btn btn-outline-secondary btn-sm">
                    + Tambah Dokumen Baru
                </button>
            </div>
        </div>

        <div class="d-flex justify-content-end gap-2">
            <a href="{{ route('peserta.applications.show', $application) }}"
               class="btn btn-secondary">
                Batal
            </a>

            <button type="submit" class="btn btn-danger">
                Simpan Perubahan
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
            maxMembers = 0;
            quotaInfo.textContent = 'Pilih bidang untuk melihat sisa kuota.';
        } else {
            const remaining = Number(selectedOption.dataset.remaining);
            maxMembers = remaining;

            quotaInfo.textContent = remaining > 0
                ? `Maksimal ${remaining} orang dapat diajukan pada bidang ini.`
                : 'Kuota bidang ini sudah penuh. Silakan pilih bidang lain.';
        }

        const currentMembers = membersContainer.querySelectorAll('.member-item').length;

        submitButton.disabled = maxMembers < 1 || currentMembers > maxMembers;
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
                        <label class="form-label">Email <span class="text-danger">*</span></label>
                        <input type="email" name="members[${index}][email]" class="form-control" required>
                    </div>

                    <div class="col-md-6 mb-3">
                        <label class="form-label">Asal Sekolah / Kampus</label>
                        <input type="text" name="members[${index}][school]" class="form-control" required>
                    </div>

                    <div class="col-md-6 mb-3">
                        <label class="form-label">Jurusan <span class="text-danger">*</span></label>
                        <input type="text" name="members[${index}][major]" class="form-control" required>
                    </div>
                </div>
            </div>
        `;

        membersContainer.insertAdjacentHTML('beforeend', html);
        updateQuota();
    });

    membersContainer.addEventListener('click', event => {
        if (event.target.classList.contains('remove-member')) {
            event.target.closest('.member-item').remove();
            updateQuota();
        }
    });

    fieldSelect.addEventListener('change', updateQuota);

    //Dokumen baru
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

    addDocumentButton.addEventListener('click', addDocument);

    documentsContainer.addEventListener('click', event => {
        if (event.target.classList.contains('remove-document')) {
            event.target.closest('.document-item').remove();
            reindexDocuments();
        }
    });

    updateQuota();
</script>
@endpush
