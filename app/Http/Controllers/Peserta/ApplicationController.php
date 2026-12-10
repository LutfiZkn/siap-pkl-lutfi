<?php

namespace App\Http\Controllers\Peserta;

use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\ApplicationMember;
use App\Models\ApplicationDocument;
use App\Models\ApplicationStatusHistory;
use App\Models\Field;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Auth;

class ApplicationController extends Controller
{
    //daftar pengajuan peserta
    public function index()
    {
        $applications = Application::with('field')
            ->withCount('members')
            ->where('user_id', Auth::id())
            ->latest()
            ->paginate(10);

        return view('peserta.applications.index', compact('applications'));
    }

    //form pengajuan
    public function create()
    {
        $hasActiveApplication = Application::where('user_id', Auth::id())
            ->whereIn('status', ['pending', 'accepted'])
            ->exists();

        if ($hasActiveApplication) {
            return redirect()
                ->route('peserta.applications.index')
                ->with('error', 'Kamu masih memiliki pengajuan PKL yang sedang diproses atau sudah diterima. Kamu belum bisa membuat pengajuan baru.');
        }

        $fields = Field::where('is_active', true)
            ->orderBy('name')
            ->get();

        $quotaUsage = DB::table('application_members')
        ->join('applications', 'application_members.application_id', '=', 'applications.id')
        ->whereIn('applications.status', ['pending', 'accepted'])
        ->selectRaw('COALESCE(application_members.field_id, applications.field_id) as field_id')
        ->selectRaw('COUNT(application_members.id) as used_quota')
        ->groupByRaw('COALESCE(application_members.field_id, applications.field_id)')
        ->pluck('used_quota', 'field_id');

        return view('peserta.applications.create', compact('fields', 'quotaUsage'));
    }

    //simpan pengajuan
    public function store(Request $request)
    {
        $validated = $request->validate([
            'field_id' => ['required', 'exists:fields,id'],
            'start_date' => ['required', 'date', 'after_or_equal:today'],
            'end_date' => ['required', 'date', 'after:start_date'],

            'members' => ['required', 'array', 'min:1'],
            'members.*.name' => ['required', 'string', 'max:255'],
            'members.*.email' => ['required', 'email', 'max:255'],
            'members.*.school' => ['required', 'string', 'max:255'],
            'members.*.major' => ['required', 'string', 'max:255'],

            'documents' => ['required', 'array', 'min:1'],
            'documents.*.type' => ['required', 'string', 'max:255'],
            'documents.*.file' => ['required', 'file', 'max:10240'],
        ], 
        [
            'members.*.major.required' => 'Jurusan wajib diisi untuk setiap anggota kelompok.',
            'members.*.email.email' => 'Format email tidak valid.',
            'members.*.email.required' => 'Email wajib diisi untuk setiap anggota kelompok.',]
        );

        // Pemeriksaan dokumen wajib
        $hasRequiredDocument = collect($validated['documents'])
            ->contains(function ($document) {
                $type = strtolower(trim($document['type']));

                return str_contains($type, 'surat pengantar')
                    || str_contains($type, 'surat permohonan pkl')
                    || str_contains($type, 'surat pengajuan pkl');
            });

        if (!$hasRequiredDocument) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'documents' => 'Wajib mengunggah Surat Pengantar atau Surat Permohonan PKL.',
            ]);
        }

        DB::transaction(function () use ($validated, $request) {
            //Kunci akun peserta agar tidak bisa membuat
            //pengajuan aktif secara bersamaan.
            $user = \App\Models\User::whereKey(Auth::id())
                ->lockForUpdate()
                ->firstOrFail();

            //Periksa apakah peserta masih memiliki
            //pengajuan pending atau sudah diterima.
            $hasActiveApplication = Application::where('user_id', $user->id)
                ->whereIn('status', ['pending', 'accepted'])
                ->exists();

            if ($hasActiveApplication) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'application' => 'Kamu masih memiliki pengajuan PKL yang sedang diproses atau sudah diterima. Kamu belum bisa membuat pengajuan baru.',
                ]);
            }


            //Kunci data bidang agar pengecekan kuota tidak bentrok
            //jika beberapa kelompok mendaftar secara bersamaan.
            $field = Field::where('is_active', true)
                ->lockForUpdate()
                ->findOrFail($validated['field_id']);

            $usedQuota = DB::table('application_members')
                ->join('applications', 'application_members.application_id', '=', 'applications.id')
                ->whereIn('applications.status', ['pending', 'accepted'])
                ->whereRaw('COALESCE(application_members.field_id, applications.field_id) = ?',
                           [$field->id]
                )
                ->count();

            $requestedQuota = count($validated['members']);

            if ($usedQuota + $requestedQuota > $field->quota) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'field_id' => 'Kuota bidang tidak mencukupi. Sisa kuota saat ini: '
                        . max(0, $field->quota - $usedQuota) . ' orang.',
                ]);
            }

            $application = Application::create([
                'user_id' => Auth::id(),
                'field_id' => $field->id,
                'start_date' => $validated['start_date'],
                'end_date' => $validated['end_date'],
                'status' => 'pending',
            ]);

            //Simpan pemohon utama dan anggota kelompok.
            foreach ($validated['members'] as $member) {
                $application->members()->create($member);
            }

            //Simpan dokumen
            foreach ($request->input('documents', []) as $index => $document) {
                $file = $request->file("documents.$index.file");

                if (!$file) {
                    continue;
                }

                $path = $file->store(
                    'application-documents/' . $application->id,
                    'public'
                );

                $application->documents()->create([
                    'document_type' => $document['type'],
                    'file_name' => $file->getClientOriginalName(),
                    'file_path' => $path,
                    'mime_type' => $file->getMimeType(),
                    'file_size' => $file->getSize(),
                ]);
            }

            //Catat status awal
            $application->statusHistories()->create([
                'changed_by' => Auth::id(),
                'old_status' => null,
                'new_status' => 'pending',
                'notes' => 'Pengajuan PKL dibuat oleh peserta.',
            ]);

            AuditLog::record(
                'submit_application',
                'Mengajukan PKL pada bidang ' . $field->name
            );
        });

        return redirect()
            ->route('peserta.applications.index')
            ->with('success', 'Pengajuan PKL berhasil dikirim.');
    }

    //Form edit pengajuan
    public function edit(Application $application)
    {
        abort_unless($application->user_id === Auth::id(), 403);
        abort_unless($application->status === 'pending', 403);

        if ($application->members()->whereNotNull('field_id')->exists()) {
            return redirect()
                ->route('peserta.applications.show', $application)
                ->with('error', 'Pengajuan tidak bisa diedit karena ada anggota yang sudah dipindahkan bidangnya. Hubungi admin jika ingin melakukan perubahan.');
        }

        $application->load(['field', 'members', 'documents']);

        $fields = Field::where('is_active', true)
            ->orderBy('name')
            ->get();

        $quotaUsage = DB::table('application_members')
            ->join('applications', 'application_members.application_id', '=', 'applications.id')
            ->whereIn('applications.status', ['pending', 'accepted'])
            ->where('applications.id', '!=', $application->id)
            ->selectRaw('COALESCE(application_members.field_id, applications.field_id) as field_id')
            ->selectRaw('COUNT(application_members.id) as used_quota')
            ->groupByRaw('COALESCE(application_members.field_id, applications.field_id)')
            ->pluck('used_quota', 'field_id');

        return view('peserta.applications.edit', compact(
            'application',
            'fields',
            'quotaUsage'
        ));
    }

    //Simpan perubahan pengajuan
    public function update(Request $request, Application $application)
    {
        abort_unless($application->user_id === Auth::id(), 403);
        abort_unless($application->status === 'pending', 403);

        if ($application->members()->whereNotNull('field_id')->exists()) {
            return redirect()
                ->route('peserta.applications.show', $application)
                ->with('error', 'Pengajuan tidak bisa diedit karena ada anggota yang sudah dipindahkan bidangnya. Hubungi admin jika ingin melakukan perubahan.');
        }

        $validated = $request->validate([
            'field_id' => ['required', 'exists:fields,id'],
            'start_date' => ['required', 'date', 'after_or_equal:today'],
            'end_date' => ['required', 'date', 'after:start_date'],

            'members' => ['required', 'array', 'min:1'],
            'members.*.name' => ['required', 'string', 'max:255'],
            'members.*.email' => ['required', 'email', 'max:255'],
            'members.*.school' => ['required', 'string', 'max:255'],
            'members.*.major' => ['required', 'string', 'max:255'],

            'documents' => ['nullable', 'array'],
            'documents.*.type' => ['required_with:documents.*.file', 'nullable', 'string', 'max:255'],
            'documents.*.file' => ['nullable', 'file', 'max:10240'],
            'delete_documents' => ['nullable', 'array'],
            'delete_documents.*' => ['integer', 'exists:application_documents,id'],
        ], [
            'members.*.major.required' => 'Jurusan wajib diisi untuk setiap anggota kelompok.',
            'members.*.email.email' => 'Format email tidak valid.',
            'members.*.email.required' => 'Email wajib diisi untuk setiap anggota kelompok.',
        ]);

        DB::transaction(function () use ($validated, $request, $application) {
            //Kunci pengajuan & pastikan status pending.
            $lockedApplication = Application::whereKey($application->id)
                ->where('user_id', Auth::id())
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedApplication->status !== 'pending') {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'application' => 'Pengajuan ini sudah tidak bisa diedit.',
                ]);
            }

            //Kunci bidang tujuan.
            $field = Field::where('is_active', true)
                ->lockForUpdate()
                ->findOrFail($validated['field_id']);

            //Hitung kuota yang dipakai pengajuan lain.
            //Pengajuan yang sedang diedit tidak ikut dihitung.
            $usedQuota = DB::table('application_members')
                ->join('applications', 'application_members.application_id', '=', 'applications.id')
                ->whereIn('applications.status', ['pending', 'accepted'])
                ->where('applications.id', '!=', $lockedApplication->id)
                ->whereRaw('COALESCE(application_members.field_id, applications.field_id) = ?',
                           [$field->id]
                )
                ->count();

            $requestedQuota = count($validated['members']);
            $remainingQuota = max(0, $field->quota - $usedQuota);

            if ($requestedQuota > $remainingQuota) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'field_id' => 'Kuota bidang tidak mencukupi. Sisa kuota saat ini: '
                        . $remainingQuota . ' orang.',
                ]);
            }

            //Perbarui data utama pengajuan.
            $lockedApplication->update([
                'field_id' => $field->id,
                'start_date' => $validated['start_date'],
                'end_date' => $validated['end_date'],
            ]);

            $lockedApplication->members()->delete();

            foreach ($validated['members'] as $member) {
                $lockedApplication->members()->create($member);
            }

            //Ambil dokumen yang dihapus.
            $deleteDocumentIds = $validated['delete_documents'] ?? [];

            //Pastikan dokumen yang dihapus benar-benar milik pemohon.
            $documentsToDelete = $lockedApplication->documents()
                ->whereIn('id', $deleteDocumentIds)
                ->get();

            //Periksa dokumen wajib yang masih tersimpan.
            $remainingRequiredDocument = $lockedApplication->documents()
                ->whereNotIn('id', $documentsToDelete->pluck('id'))
                ->where(function ($query) {
                    $query->whereRaw('LOWER(document_type) LIKE ?', ['%surat pengantar%'])
                        ->orWhereRaw('LOWER(document_type) LIKE ?', ['%surat permohonan pkl%'])
                        ->orWhereRaw('LOWER(document_type) LIKE ?', ['%surat pengajuan pkl%']);
                })
                ->exists();

            //Periksa apakah ada dokumen wajib baru.
            $newRequiredDocument = collect($request->input('documents', []))
                ->contains(function ($document, $index) use ($request) {
                    if (!$request->hasFile("documents.$index.file")) {
                        return false;
                    }

                    $type = strtolower(trim($document['type'] ?? ''));

                    return str_contains($type, 'surat pengantar')
                        || str_contains($type, 'surat permohonan pkl')
                        || str_contains($type, 'surat pengajuan pkl');
            });

            //Tolak jika setelah penghapusan dan penambahan tidak ada dokumen wajib.
            if (!$remainingRequiredDocument && !$newRequiredDocument) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'documents' => 'Pengajuan wajib memiliki Surat Pengantar atau Surat Permohonan PKL. Unggah penggantinya sebelum menghapus dokumen wajib.',
                ]);
            }

            //Hapus file dan catatan dokumen lama.
            foreach ($documentsToDelete as $document) {
                Storage::disk('public')->delete($document->file_path);
                $document->delete();
            }

            //Tambahkan dokumen baru.
            foreach ($request->input('documents', []) as $index => $document) {
                $file = $request->file("documents.$index.file");

                if (!$file) {
                    continue;
                }

                $path = $file->store(
                    'application-documents/' . $lockedApplication->id,
                    'public'
                );

                $lockedApplication->documents()->create([
                    'document_type' => $document['type'],
                    'file_name' => $file->getClientOriginalName(),
                    'file_path' => $path,
                    'mime_type' => $file->getMimeType(),
                    'file_size' => $file->getSize(),
                ]);
            }

            AuditLog::record(
                'update_application',
                'Mengubah pengajuan PKL #' . $lockedApplication->id
                    . ' pada bidang ' . $field->name
            );
        });

        return redirect()
            ->route('peserta.applications.show', $application)
            ->with('success', 'Pengajuan PKL berhasil diperbarui.');
    }

    //detail pengajuan
    public function show(Application $application)
    {
        abort_unless($application->user_id === Auth::id(), 403);

        $application->load([
            'field',
            'members.field',
            'documents',
            'statusHistories.changedBy',
        ]);

        return view('peserta.applications.show', compact('application'));
    }
}
