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
        $fields = Field::where('is_active', true)
            ->orderBy('name')
            ->get();

        $quotaUsage = DB::table('application_members')
            ->join('applications', 'application_members.application_id', '=', 'applications.id')
            ->whereIn('applications.status', ['pending', 'accepted'])
            ->select(
                'applications.field_id',
                DB::raw('COUNT(application_members.id) as used_quota')
            )
            ->groupBy('applications.field_id')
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

            'documents' => ['nullable', 'array'],
            'documents.*.type' => ['required_with:documents.*.file', 'nullable', 'string', 'max:255'],
            'documents.*.file' => ['nullable', 'file', 'max:10240'],
        ], 
        [
            'members.*.major.required' => 'Jurusan wajib diisi untuk setiap anggota kelompok.',
            'members.*.email.email' => 'Format email tidak valid.',
            'members.*.email.required' => 'Email wajib diisi untuk setiap anggota kelompok.',]
        );

        DB::transaction(function () use ($validated, $request) {

            //Kunci data bidang agar pengecekan kuota tidak bentrok
            //jika beberapa kelompok mendaftar secara bersamaan.
            $field = Field::where('is_active', true)
                ->lockForUpdate()
                ->findOrFail($validated['field_id']);

            $usedQuota = Application::where('field_id', $field->id)
                ->whereIn('status', ['pending', 'accepted'])
                ->withCount('members')
                ->get()
                ->sum('members_count');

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

    //detail pengajuan
    public function show(Application $application)
    {
        abort_unless($application->user_id === Auth::id(), 403);

        $application->load([
            'field',
            'members',
            'documents',
            'statusHistories.changedBy',
        ]);

        return view('peserta.applications.show', compact('application'));
    }
}
